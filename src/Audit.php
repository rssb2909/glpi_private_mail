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

/**
 * Audit history of private emails.
 *
 * Only metadata is stored: ticket, entity, sender, recipients, date and
 * result. Message subject and body are never persisted.
 */
class Audit extends \CommonDBTM
{
    public static string $rightname = Rights::AUDIT;

    /**
     * Error categories that are safe to persist.
     *
     * @var string[]
     */
    private const ALLOWED_ERRORS = [
        SendResult::ERROR_VALIDATION,
        SendResult::ERROR_INVALID_SENDER,
        SendResult::ERROR_MAILER_INIT,
        SendResult::ERROR_SMTP,
        SendResult::ERROR_AUDIT,
    ];

    public static function getTypeName($nb = 0)
    {
        return _n(
            'Histórico de e-mail privado',
            'Históricos de e-mail privado',
            $nb,
            'privatemail'
        );
    }

    /**
     * Create a pending audit row before the message is sent.
     *
     * @param array{to: string[], cc: string[], bcc: string[]} $recipients
     *
     * @return int Audit row ID, or 0 on failure.
     */
    public static function recordAttempt(\Ticket $ticket, array $recipients): int
    {
        global $DB;

        $inserted = $DB->insert(self::getTable(), [
            'tickets_id'     => (int) $ticket->getID(),
            'entities_id'    => (int) $ticket->getEntityID(),
            'users_id'       => (int) \Session::getLoginUserID(),
            'date_sent'      => \Session::getCurrentTime() ?? date('Y-m-d H:i:s'),
            'recipients'     => json_encode(self::normalizeRecipients($recipients), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'result'         => 'pending',
            'error_category' => null,
        ]);

        if (!$inserted) {
            return 0;
        }

        return (int) $DB->insertId();
    }

    /**
     * Mark an audit row as successfully sent.
     */
    public static function markSuccess(int $id): void
    {
        global $DB;

        $DB->update(self::getTable(), [
            'result'         => 'success',
            'error_category' => null,
        ], [
            'id' => $id,
        ]);
    }

    /**
     * Mark an audit row as failed, storing only a sanitized category.
     */
    public static function markFailure(int $id, string $category): void
    {
        global $DB;

        if (!in_array($category, self::ALLOWED_ERRORS, true)) {
            $category = SendResult::ERROR_SMTP;
        }

        $DB->update(self::getTable(), [
            'result'         => 'failure',
            'error_category' => $category,
        ], [
            'id' => $id,
        ]);
    }

    /**
     * Return the audit history for a ticket, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getForTicket(int $tickets_id, int $limit = 100): array
    {
        global $DB;

        if ($tickets_id <= 0) {
            return [];
        }

        $limit = max(1, min($limit, 1000));

        $rows = [];
        $iterator = $DB->request([
            'FROM'  => self::getTable(),
            'WHERE' => [
                'tickets_id' => $tickets_id,
            ],
            'ORDER' => [
                'date_sent DESC',
                'id DESC',
            ],
            'LIMIT' => $limit,
        ]);

        foreach ($iterator as $row) {
            $recipients = self::decodeRecipients((string) ($row['recipients'] ?? ''));

            $rows[] = [
                'id'             => (int) $row['id'],
                'users_id'       => (int) $row['users_id'],
                'user_name'      => self::getUserName((int) $row['users_id']),
                'date_sent'      => (string) ($row['date_sent'] ?? ''),
                'recipients'     => $recipients,
                'result'         => (string) ($row['result'] ?? 'pending'),
                'result_label'   => self::getResultLabel((string) ($row['result'] ?? 'pending')),
                'error_category' => $row['error_category'] ?? null,
                'error_label'    => self::getErrorLabel($row['error_category'] ?? null),
            ];
        }

        return $rows;
    }

    /**
     * Delete all audit rows associated with a ticket.
     */
    public static function deleteForTicket(int $tickets_id): void
    {
        global $DB;

        if ($tickets_id <= 0) {
            return;
        }

        $DB->delete(self::getTable(), [
            'tickets_id' => $tickets_id,
        ]);
    }

    /**
     * Normalize a recipient structure.
     *
     * @param array<string, mixed> $recipients
     *
     * @return array{to: string[], cc: string[], bcc: string[]}
     */
    public static function normalizeRecipients(array $recipients): array
    {
        $normalized = [
            'to'  => [],
            'cc'  => [],
            'bcc' => [],
        ];

        foreach (array_keys($normalized) as $type) {
            $values = $recipients[$type] ?? [];
            if (!is_array($values)) {
                $values = [$values];
            }

            foreach ($values as $value) {
                if (is_string($value) && $value !== '') {
                    $normalized[$type][] = $value;
                }
            }
        }

        return $normalized;
    }

    /**
     * Decode the JSON recipient column.
     *
     * @return array{to: string[], cc: string[], bcc: string[]}
     */
    public static function decodeRecipients(string $json): array
    {
        if ($json === '') {
            return self::normalizeRecipients([]);
        }

        $decoded = json_decode($json, true);

        if (!is_array($decoded)) {
            return self::normalizeRecipients([]);
        }

        return self::normalizeRecipients($decoded);
    }

    /**
     * Human-readable label for an audit result.
     */
    public static function getResultLabel(string $result): string
    {
        return match ($result) {
            'success' => __('Sucesso', 'privatemail'),
            'failure' => __('Falha', 'privatemail'),
            'pending' => __('Pendente', 'privatemail'),
            default   => __('Desconhecido', 'privatemail'),
        };
    }

    /**
     * Human-readable label for a stored error category.
     */
    public static function getErrorLabel(?string $category): string
    {
        if ($category === null || $category === '') {
            return '';
        }

        return (SendResult::failure($category))->errorLabel();
    }

    private static function getUserName(int $users_id): string
    {
        if ($users_id <= 0) {
            return __('Usuário desconhecido', 'privatemail');
        }

        if (!function_exists('getUserName')) {
            return (string) $users_id;
        }

        $name = getUserName($users_id, 0, true);

        return $name !== '' ? $name : __('Usuário removido', 'privatemail');
    }
}
