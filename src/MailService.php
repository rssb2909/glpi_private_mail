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

namespace GlpiPlugin\Privatemail;

use Glpi\RichText\RichText;
use Symfony\Component\Mime\Address;

/**
 * Builds and sends private emails directly through the GLPI mailer.
 *
 * The message is never queued in `glpi_queuednotifications`, and its
 * subject/body are never persisted or logged by the plugin.
 */
final class MailService
{
    public const MAX_RECIPIENTS_PER_FIELD  = 50;
    public const MAX_SUBJECT_SUFFIX_LENGTH = 200;

    /**
     * Send a private email from a ticket.
     *
     * @param array<string, mixed> $input Raw form input.
     * @param \GLPIMailer|null      $mailer Optional mailer, used by tests.
     */
    public static function send(
        \Ticket $ticket,
        array $input,
        ?\GLPIMailer $mailer = null
    ): SendResult {
        if (!Rights::canSend($ticket)) {
            return SendResult::failure(
                SendResult::ERROR_VALIDATION,
                __('Você não tem permissão para enviar e-mails privados neste ticket.', 'privatemail')
            );
        }

        $to  = self::parseRecipients(self::inputString($input, 'recipients_to'));
        $cc  = self::parseRecipients(self::inputString($input, 'recipients_cc'));
        $bcc = self::parseRecipients(self::inputString($input, 'recipients_bcc'));

        if ($to['error'] !== '') {
            return SendResult::failure(
                SendResult::ERROR_VALIDATION,
                sprintf(__('%s: %s', 'privatemail'), 'Para', $to['error'])
            );
        }

        if ($to['addresses'] === []) {
            return SendResult::failure(
                SendResult::ERROR_VALIDATION,
                __('Informe ao menos um destinatário no campo "Para".', 'privatemail')
            );
        }

        foreach (['Cc' => $cc, 'Bcc' => $bcc] as $label => $parsed) {
            if ($parsed['error'] !== '') {
                return SendResult::failure(
                    SendResult::ERROR_VALIDATION,
                    sprintf(__('%s: %s', 'privatemail'), $label, $parsed['error'])
                );
            }
        }

        $subject = self::buildSubject((int) $ticket->getID(), self::inputString($input, 'subject_suffix'));
        $body    = self::prepareBody(self::inputString($input, 'body'));

        if ($body['html'] === '' || $body['text'] === '') {
            return SendResult::failure(
                SendResult::ERROR_VALIDATION,
                __('A mensagem não pode estar vazia.', 'privatemail')
            );
        }

        $recipients = [
            'to'  => $to['addresses'],
            'cc'  => $cc['addresses'],
            'bcc' => $bcc['addresses'],
        ];

        try {
            $audit_id = Audit::recordAttempt($ticket, $recipients);
        } catch (\Throwable $e) {
            $audit_id = 0;
        }

        if ($audit_id === 0) {
            return SendResult::failure(
                SendResult::ERROR_AUDIT,
                __('Não foi possível registrar a auditoria; o e-mail não foi enviado.', 'privatemail')
            );
        }

        $sender = \Config::getEmailSender((int) $ticket->getEntityID());
        $sender_email = $sender['email'] ?? null;

        if (!is_string($sender_email) || $sender_email === '' || !\GLPIMailer::validateAddress($sender_email)) {
            Audit::markFailure($audit_id, SendResult::ERROR_INVALID_SENDER);
            return SendResult::failure(
                SendResult::ERROR_INVALID_SENDER,
                __('O remetente configurado no GLPI é inválido ou não foi definido.', 'privatemail')
            );
        }

        try {
            $mailer ??= new \GLPIMailer();
        } catch (\Throwable $e) {
            Audit::markFailure($audit_id, SendResult::ERROR_MAILER_INIT);
            return SendResult::failure(
                SendResult::ERROR_MAILER_INIT,
                __('Não foi possível inicializar o envio de e-mail. Verifique a configuração de SMTP do GLPI.', 'privatemail')
            );
        }

        try {
            $email = $mailer->getEmail();

            $email->from(new Address($sender_email, (string) ($sender['name'] ?? '')));

            foreach ($recipients['to'] as $address) {
                $email->addTo(new Address($address));
            }
            foreach ($recipients['cc'] as $address) {
                $email->addCc(new Address($address));
            }
            foreach ($recipients['bcc'] as $address) {
                $email->addBcc(new Address($address));
            }

            $email->subject($subject);
            $email->html($body['html']);
            $email->text($body['text']);

            $sent = $mailer->send();
        } catch (\Throwable $e) {
            Audit::markFailure($audit_id, SendResult::ERROR_SMTP);
            return SendResult::failure(
                SendResult::ERROR_SMTP,
                __('Falha ao enviar o e-mail. Verifique a configuração de SMTP do GLPI.', 'privatemail')
            );
        }

        if (!$sent) {
            Audit::markFailure($audit_id, SendResult::ERROR_SMTP);
            return SendResult::failure(
                SendResult::ERROR_SMTP,
                __('Falha ao enviar o e-mail. Verifique a configuração de SMTP do GLPI.', 'privatemail')
            );
        }

        Audit::markSuccess($audit_id);

        return SendResult::success();
    }

    /**
     * Return a scalar input value as a string.
     *
     * @param array<string, mixed> $input
     */
    private static function inputString(array $input, string $key): string
    {
        $value = $input[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    /**
     * Parse a raw recipient field.
     *
     * Accepts multiple bare email addresses separated by comma or semicolon.
     * Names, angle brackets, quotes and control characters are rejected to
     * avoid SMTP header injection.
     *
     * @return array{addresses: string[], error: string}
     */
    public static function parseRecipients(string $raw): array
    {
        $raw = trim($raw);

        if ($raw === '') {
            return ['addresses' => [], 'error' => ''];
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $raw) === 1) {
            return [
                'addresses' => [],
                'error'     => __('os endereços contêm caracteres inválidos.', 'privatemail'),
            ];
        }

        if (str_contains($raw, '<') || str_contains($raw, '>') || str_contains($raw, '"')) {
            return [
                'addresses' => [],
                'error'     => __('informe apenas endereços de e-mail, sem nomes ou sinais de menor/maior.', 'privatemail'),
            ];
        }

        $parts     = preg_split('/[,;]+/', $raw) ?: [];
        $addresses = [];
        $seen      = [];

        foreach ($parts as $part) {
            $address = trim($part);

            if ($address === '') {
                continue;
            }

            if (!\GLPIMailer::validateAddress($address)) {
                return [
                    'addresses' => [],
                    'error'     => sprintf(__('endereço inválido: %s.', 'privatemail'), $address),
                ];
            }

            $key = mb_strtolower($address);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $addresses[] = $address;
        }

        if (count($addresses) > self::MAX_RECIPIENTS_PER_FIELD) {
            return [
                'addresses' => [],
                'error'     => sprintf(
                    __('informe no máximo %d destinatários por campo.', 'privatemail'),
                    self::MAX_RECIPIENTS_PER_FIELD
                ),
            ];
        }

        return ['addresses' => $addresses, 'error' => ''];
    }

    /**
     * Build the mandatory subject prefix plus an optional free suffix.
     */
    public static function buildSubject(int $ticket_id, string $suffix): string
    {
        $prefix = sprintf('[GLPI #%d]', $ticket_id);
        $suffix = self::sanitizeHeaderText($suffix, self::MAX_SUBJECT_SUFFIX_LENGTH);

        return $suffix === '' ? $prefix : $prefix . ' ' . $suffix;
    }

    /**
     * Remove control characters and collapse whitespace in header values.
     */
    public static function sanitizeHeaderText(string $value, int $max_length): string
    {
        $value = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value) ?? '';
        $value = trim(preg_replace('/\s+/', ' ', $value) ?? '');

        if (mb_strlen($value) > $max_length) {
            $value = mb_substr($value, 0, $max_length);
        }

        return $value;
    }

    /**
     * Prepare the HTML and plain-text versions of the message body.
     *
     * @return array{html: string, text: string}
     */
    public static function prepareBody(string $raw): array
    {
        $raw = trim($raw);

        if ($raw === '' || self::isBlank($raw)) {
            return ['html' => '', 'text' => ''];
        }

        // No markup: preserve line breaks and treat the content as plain text.
        if (strip_tags($raw) === $raw) {
            $text = $raw;
            $html = nl2br(htmlescape($text), false);

            return ['html' => $html, 'text' => $text];
        }

        $html = RichText::getSafeHtml($raw);
        // The private mail form does not support embedded files or images.
        $html = preg_replace('/<img\b[^>]*>/i', '', $html) ?? $html;
        $text = self::htmlToText($html);

        if (self::isBlank($text)) {
            return ['html' => '', 'text' => ''];
        }

        return ['html' => $html, 'text' => $text];
    }

    /**
     * Convert sanitized HTML into clean plain text, preserving paragraph and
     * line breaks without HTML-to-text presentation markers.
     */
    private static function htmlToText(string $html): string
    {
        $html = preg_replace(
            ['/<br\s*\/?>/i', '/<\/(p|div|li|tr|h[1-6])>/i'],
            ["\n", "\n"],
            $html
        ) ?? $html;

        return RichText::getTextFromHtml($html, false, false, false, false, true);
    }

    /**
     * Detect strings that contain only whitespace, including non-breaking
     * spaces commonly produced by rich text editors.
     */
    private static function isBlank(string $value): bool
    {
        $cleaned = preg_replace('/[\s\p{Zs}]+/u', '', $value);

        return $cleaned === '';
    }
}
