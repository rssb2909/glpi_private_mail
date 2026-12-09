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
 * Read-only diagnostics for the plugin configuration page.
 */
final class Config
{
    public static function canView(): bool
    {
        return Rights::canConfigure();
    }

    /**
     * Build the diagnostics data.
     *
     * No secret (SMTP password, OAuth token, etc.) is ever read or exposed.
     *
     * @return array<string, mixed>
     */
    public static function getDiagnostics(): array
    {
        global $CFG_GLPI;

        // Mirror the resolution order of `Config::getEmailSender()` without
        // triggering the core warning when no address is configured.
        $sender = \Config::getFromEmailSender();
        if (($sender['email'] ?? null) === null) {
            $sender = \Config::getAdminEmailSender();
        }
        $smtp_mode = (int) ($CFG_GLPI['smtp_mode'] ?? MAIL_MAIL);

        $smtp_modes = [
            MAIL_MAIL      => __('PHP mail nativo', 'privatemail'),
            MAIL_SMTP      => __('SMTP', 'privatemail'),
            MAIL_SMTPSSL   => __('SMTP + SSL', 'privatemail'),
            MAIL_SMTPTLS   => __('SMTP + TLS', 'privatemail'),
            MAIL_SMTPOAUTH => __('SMTP + OAuth', 'privatemail'),
        ];

        $sender_email = $sender['email'] ?? null;
        $sender_valid = is_string($sender_email)
            && $sender_email !== ''
            && \GLPIMailer::validateAddress($sender_email);

        return [
            'plugin_version'      => defined('PLUGIN_PRIVATEMAIL_VERSION') ? PLUGIN_PRIVATEMAIL_VERSION : '',
            'glpi_version'        => GLPI_VERSION,
            'php_version'         => PHP_VERSION,
            'smtp_mode'           => $smtp_mode,
            'smtp_mode_label'     => $smtp_modes[$smtp_mode] ?? __('Desconhecido', 'privatemail'),
            'smtp_host'           => (string) ($CFG_GLPI['smtp_host'] ?? ''),
            'smtp_port'           => (int) ($CFG_GLPI['smtp_port'] ?? 0),
            'sender_email'        => $sender_email,
            'sender_name'         => (string) ($sender['name'] ?? ''),
            'sender_configured'   => is_string($sender_email) && $sender_email !== '',
            'sender_valid'        => $sender_valid,
            'notification_enabled' => (bool) ($CFG_GLPI['use_notifications'] ?? false),
            'links'               => [
                'mail_settings' => $CFG_GLPI['root_doc'] . '/front/notificationmailingsetting.form.php',
                'profiles'      => $CFG_GLPI['root_doc'] . '/front/profile.php',
                'plugins'       => $CFG_GLPI['root_doc'] . '/front/plugin.php',
            ],
            'rights'              => self::getCurrentRights(),
        ];
    }

    /**
     * Current user rights regarding the plugin.
     *
     * @return array<int, array{key: string, label: string, granted: bool}>
     */
    private static function getCurrentRights(): array
    {
        $rows = [];

        foreach (Rights::labels() as $field => $label) {
            $rows[] = [
                'key'     => $field,
                'label'   => $label,
                'granted' => \Session::haveRight($field, READ),
            ];
        }

        return $rows;
    }
}
