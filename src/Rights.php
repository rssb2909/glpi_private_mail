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
 * Plugin rights and permission helpers.
 */
final class Rights
{
    public const TAB    = 'plugin_privatemail_tab';
    public const SEND   = 'plugin_privatemail_send';
    public const AUDIT  = 'plugin_privatemail_audit';
    public const CONFIG = 'plugin_privatemail_config';

    /**
     * Return all plugin right keys.
     *
     * @return string[]
     */
    public static function all(): array
    {
        return [
            self::TAB,
            self::SEND,
            self::AUDIT,
            self::CONFIG,
        ];
    }

    /**
     * Return localized labels for all plugin rights.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::TAB    => __('Visualizar a aba "E-mail privado"', 'privatemail'),
            self::SEND   => __('Enviar e-mail privado', 'privatemail'),
            self::AUDIT  => __('Visualizar a auditoria de e-mails privados', 'privatemail'),
            self::CONFIG => __('Administrar o plugin E-mail privado', 'privatemail'),
        ];
    }

    /**
     * Register the plugin rights for every existing profile with a default
     * value of zero (no access granted automatically).
     */
    public static function install(): bool
    {
        $existing = \ProfileRight::getAllPossibleRights();
        $missing  = array_values(array_diff(self::all(), array_keys($existing)));

        if ($missing === []) {
            return true;
        }

        return \ProfileRight::addProfileRights($missing);
    }

    /**
     * Remove the plugin rights from all profiles.
     */
    public static function uninstall(): bool
    {
        return \ProfileRight::deleteProfileRights(self::all());
    }

    /**
     * Can the current user see the private email tab for the given ticket?
     */
    public static function canViewTab(\Ticket $ticket): bool
    {
        return \Session::haveRight(self::TAB, READ)
            && $ticket->canViewItem();
    }

    /**
     * Can the current user send a private email from the given ticket?
     *
     * Sending requires the plugin right, access to the ticket and the
     * ability to update it. This prevents users with read-only access from
     * using the ticket as a relay.
     */
    public static function canSend(\Ticket $ticket): bool
    {
        return self::canViewTab($ticket)
            && \Session::haveRight(self::SEND, READ)
            && $ticket->canUpdateItem();
    }

    /**
     * Can the current user see the audit history of the given ticket?
     */
    public static function canViewAudit(\Ticket $ticket): bool
    {
        return \Session::haveRight(self::AUDIT, READ)
            && $ticket->canViewItem();
    }

    /**
     * Can the current user access the plugin configuration page?
     *
     * Super administrators with the core `config` UPDATE right are always
     * allowed, so the diagnostics page cannot become unreachable when the
     * plugin right was not granted yet.
     */
    public static function canConfigure(): bool
    {
        return \Session::haveRight(self::CONFIG, READ)
            || \Session::haveRight('config', UPDATE);
    }
}
