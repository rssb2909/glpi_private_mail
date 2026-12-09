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

/**
 * Check the plugin prerequisites.
 */
function plugin_privatemail_check_prerequisites(): bool
{
    if (!defined('GLPI_VERSION') || version_compare(GLPI_VERSION, '12.0.0', '<')) {
        echo __('Este plugin requer o GLPI 12.0.0 ou superior.', 'privatemail');
        return false;
    }

    if (version_compare(PHP_VERSION, '8.3.0', '<')) {
        echo __('Este plugin requer o PHP 8.3 ou superior.', 'privatemail');
        return false;
    }

    if (!class_exists(\GLPIMailer::class)) {
        echo __('A classe de envio de e-mail do GLPI não está disponível.', 'privatemail');
        return false;
    }

    return true;
}

/**
 * Install (or update) the plugin database schema and rights.
 */
function plugin_privatemail_install(): bool
{
    global $DB;

    $schema = __DIR__ . '/install/schema.sql';

    if (!is_readable($schema) || !$DB->runFile($schema)) {
        return false;
    }

    return \GlpiPlugin\Privatemail\Rights::install();
}

/**
 * Remove the plugin database schema and rights.
 */
function plugin_privatemail_uninstall(): bool
{
    global $DB;

    $table = \GlpiPlugin\Privatemail\Audit::getTable();

    if ($DB->tableExists($table)) {
        $DB->dropTable($table, true);
    }

    return \GlpiPlugin\Privatemail\Rights::uninstall();
}

/**
 * Remove the audit history when a ticket is permanently deleted.
 */
function plugin_privatemail_item_purge(\CommonDBTM $item): void
{
    if ($item instanceof \Ticket) {
        \GlpiPlugin\Privatemail\Audit::deleteForTicket((int) $item->getID());
    }
}
