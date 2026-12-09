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

use GlpiPlugin\Privatemail\Audit;
use GlpiPlugin\Privatemail\SendResult;
use PHPUnit\Framework\TestCase;

final class AuditMappingTest extends TestCase
{
    public function test_normalize_recipients_handles_missing_and_scalar_values(): void
    {
        $normalized = Audit::normalizeRecipients([
            'to'  => 'a@example.com',
            'cc'  => ['b@example.com'],
            'bcc' => null,
        ]);

        $this->assertSame([
            'to'  => ['a@example.com'],
            'cc'  => ['b@example.com'],
            'bcc' => [],
        ], $normalized);
    }

    public function test_decode_recipients_handles_invalid_json(): void
    {
        $this->assertSame([
            'to'  => [],
            'cc'  => [],
            'bcc' => [],
        ], Audit::decodeRecipients('{invalid'));
    }

    public function test_decode_recipients_handles_valid_json(): void
    {
        $json = json_encode([
            'to'  => ['a@example.com'],
            'cc'  => [],
            'bcc' => ['c@example.com'],
        ], JSON_THROW_ON_ERROR);

        $this->assertSame([
            'to'  => ['a@example.com'],
            'cc'  => [],
            'bcc' => ['c@example.com'],
        ], Audit::decodeRecipients($json));
    }

    public function test_result_labels(): void
    {
        $this->assertSame(__('Sucesso', 'privatemail'), Audit::getResultLabel('success'));
        $this->assertSame(__('Falha', 'privatemail'), Audit::getResultLabel('failure'));
        $this->assertSame(__('Pendente', 'privatemail'), Audit::getResultLabel('pending'));
        $this->assertSame(__('Desconhecido', 'privatemail'), Audit::getResultLabel('anything-else'));
    }

    public function test_error_labels_are_generic(): void
    {
        $this->assertSame('', Audit::getErrorLabel(null));
        $this->assertSame(__('Falha de SMTP', 'privatemail'), Audit::getErrorLabel(SendResult::ERROR_SMTP));
        $this->assertSame(__('Dados inválidos', 'privatemail'), Audit::getErrorLabel(SendResult::ERROR_VALIDATION));
    }
}
