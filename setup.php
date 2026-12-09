<?php

/**
 * -------------------------------------------------------------------------
 * GLPI Private Mail plugin
 * -------------------------------------------------------------------------
 *
 * Adds an exclusive "Private email" tab to tickets, sending messages
 * directly through the GLPI SMTP configuration and keeping an audit trail
 * of metadata only.
 *
 * LICENSE
 *
 * This file is part of GLPI Private Mail.
 *
 * GLPI Private Mail is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * GLPI Private Mail is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with GLPI Private Mail. If not, see <https://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 Rennan Brito
 * @license   GPLv3+ https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/rennanbrito/glpi-privatemail
 * -------------------------------------------------------------------------
 */

declare(strict_types=1);

use Glpi\Plugin\Hooks;
use GlpiPlugin\Privatemail\Profile as PrivatemailProfile;
use GlpiPlugin\Privatemail\TicketTab;

if (!defined('PLUGIN_PRIVATEMAIL_VERSION')) {
    define('PLUGIN_PRIVATEMAIL_VERSION', '1.0.0');
}

/**
 * Plugin metadata.
 */
function plugin_version_privatemail(): array
{
    return [
        'name'           => 'GLPI Private Mail',
        'version'        => PLUGIN_PRIVATEMAIL_VERSION,
        'author'         => 'Rennan Brito',
        'license'        => 'GPL-3.0-or-later',
        'homepage'       => 'https://github.com/rennanbrito/glpi-private-mail',
        'requirements'   => [
            'glpi' => [
                'min' => '12.0.0',
                'max' => '12.0.99',
            ],
            'php' => [
                'min' => '8.3.0',
            ],
        ],
    ];
}

/**
 * Return the schema file used by the GLPI schema integrity checker.
 */
function plugin_privatemail_getSchemaPath(?string $version = null): ?string
{
    return __DIR__ . '/install/schema.sql';
}

/**
 * Register the plugin components.
 */
function plugin_init_privatemail(): void
{
    global $PLUGIN_HOOKS;

    Plugin::registerClass(TicketTab::class, [
        'addtabon' => [\Ticket::class],
    ]);

    Plugin::registerClass(PrivatemailProfile::class, [
        'addtabon' => [\Profile::class],
    ]);

    $PLUGIN_HOOKS[Hooks::CONFIG_PAGE]['privatemail'] = 'front/config.php';

    $PLUGIN_HOOKS[Hooks::ADD_CSS]['privatemail'][]          = 'css/privatemail.css';
    $PLUGIN_HOOKS[Hooks::ADD_JAVASCRIPT]['privatemail'][]   = 'js/privatemail.js';

    $PLUGIN_HOOKS[Hooks::ITEM_PURGE]['privatemail'] = [
        \Ticket::class => 'plugin_privatemail_item_purge',
    ];
}
