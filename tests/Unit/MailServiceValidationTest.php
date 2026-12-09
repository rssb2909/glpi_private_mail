<?php

/**
 * -------------------------------------------------------------------------
 * GLPI Private Mail plugin
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 Rennan Brito
 * @license   GPLv3+ https://www.gnu.org/licenses/gpl-3.0.html
 * -------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace GlpiPlugin\Privatemail\Tests\Unit;

use GlpiPlugin\Privatemail\MailService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MailServiceValidationTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string[]}>
     */
    public static function validRecipientsProvider(): array
    {
        return [
            'empty' => ['', []],
            'single' => ['tecnico@example.com', ['tecnico@example.com']],
            'comma separated' => [
                'a@example.com, b@example.com',
                ['a@example.com', 'b@example.com'],
            ],
            'semicolon separated' => [
                'a@example.com;b@example.com; c@example.com',
                ['a@example.com', 'b@example.com', 'c@example.com'],
            ],
            'duplicates are removed' => [
                'A@example.com, a@example.com',
                ['A@example.com'],
            ],
        ];
    }

    /**
     * @param string[] $expected
     */
    #[DataProvider('validRecipientsProvider')]
    public function test_parse_recipients_accepts_valid_lists(string $raw, array $expected): void
    {
        $parsed = MailService::parseRecipients($raw);

        $this->assertSame('', $parsed['error']);
        $this->assertSame($expected, $parsed['addresses']);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidRecipientsProvider(): array
    {
        return [
            'invalid address' => ['nao-e-um-email'],
            'header injection with CRLF' => ["a@example.com\r\nBcc: evil@example.com"],
            'header injection with LF' => ["a@example.com\nBcc: evil@example.com"],
            'angle brackets' => ['Tecnico <tecnico@example.com>'],
            'quotes' => ['"tecnico"@example.com'],
            'control character' => ["a@example.com\x00"],
        ];
    }

    #[DataProvider('invalidRecipientsProvider')]
    public function test_parse_recipients_rejects_invalid_values(string $raw): void
    {
        $parsed = MailService::parseRecipients($raw);

        $this->assertNotSame('', $parsed['error']);
        $this->assertSame([], $parsed['addresses']);
    }

    public function test_parse_recipients_enforces_maximum_per_field(): void
    {
        $addresses = [];
        for ($i = 0; $i < MailService::MAX_RECIPIENTS_PER_FIELD + 1; $i++) {
            $addresses[] = sprintf('user%d@example.com', $i);
        }

        $parsed = MailService::parseRecipients(implode(',', $addresses));

        $this->assertNotSame('', $parsed['error']);
        $this->assertSame([], $parsed['addresses']);
    }

    public function test_build_subject_adds_mandatory_prefix(): void
    {
        $this->assertSame('[GLPI #15482]', MailService::buildSubject(15482, ''));
        $this->assertSame('[GLPI #15482] Erro no sistema', MailService::buildSubject(15482, 'Erro no sistema'));
    }

    public function test_build_subject_sanitizes_control_characters_and_length(): void
    {
        $subject = MailService::buildSubject(7, "  Erro\r\nBcc: evil@example.com   ");

        $this->assertStringStartsWith('[GLPI #7] ', $subject);
        $this->assertStringNotContainsString("\r", $subject);
        $this->assertStringNotContainsString("\n", $subject);

        $long = MailService::buildSubject(7, str_repeat('a', MailService::MAX_SUBJECT_SUFFIX_LENGTH + 50));
        $this->assertSame(
            MailService::MAX_SUBJECT_SUFFIX_LENGTH + strlen('[GLPI #7] '),
            strlen($long)
        );
    }

    public function test_prepare_body_rejects_empty_content(): void
    {
        $this->assertSame(['html' => '', 'text' => ''], MailService::prepareBody(''));
        $this->assertSame(['html' => '', 'text' => ''], MailService::prepareBody('<p></p>'));
        $this->assertSame(['html' => '', 'text' => ''], MailService::prepareBody('<p>&nbsp;</p>'));
    }

    public function test_prepare_body_converts_plain_text_and_preserves_lines(): void
    {
        $body = MailService::prepareBody("Ola\nmundo");

        $this->assertSame("Ola\nmundo", $body['text']);
        $this->assertStringContainsString('Ola', $body['html']);
        $this->assertStringContainsString('<br>', $body['html']);
    }

    public function test_prepare_body_sanitizes_html(): void
    {
        $body = MailService::prepareBody('<p>Ola</p><script>alert(1)</script><img src="x" onerror="alert(1)">');

        $this->assertStringNotContainsString('<script', $body['html']);
        $this->assertStringNotContainsString('<img', $body['html']);
        $this->assertStringContainsString('Ola', $body['html']);
        $this->assertNotSame('', $body['text']);
    }

    public function test_prepare_body_generates_clean_plain_text(): void
    {
        $body = MailService::prepareBody('<p>Corpo <em>final</em></p><p>Segundo paragrafo</p>');

        $this->assertStringContainsString('Corpo final', $body['text']);
        $this->assertStringContainsString('Segundo paragrafo', $body['text']);
        $this->assertStringNotContainsString('_final_', $body['text']);
        $this->assertStringNotContainsString('<em>', $body['text']);
    }
}
