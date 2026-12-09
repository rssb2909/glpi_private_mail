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

use CommonGLPI;
use Glpi\Application\View\TemplateRenderer;
use Ticket;

/**
 * Exclusive "Private email" tab added to tickets.
 */
class TicketTab extends CommonGLPI
{
    public static string $rightname = Rights::TAB;

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
        if (!$item instanceof Ticket || $withtemplate) {
            return '';
        }

        if (!Rights::canViewTab($item)) {
            return '';
        }

        return self::createTabEntry(__('E-mail privado', 'privatemail'), 0, null, 'ti ti-mail');
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0): bool
    {
        if (!$item instanceof Ticket || $withtemplate || !Rights::canViewTab($item)) {
            return false;
        }

        global $CFG_GLPI;

        $can_send  = Rights::canSend($item);
        $can_audit = Rights::canViewAudit($item);

        TemplateRenderer::getInstance()->display('@privatemail/ticket_tab.html.twig', [
            'ticket'             => $item,
            'ticket_id'          => (int) $item->getID(),
            'can_send'           => $can_send,
            'can_audit'          => $can_audit,
            'form_action'        => $CFG_GLPI['root_doc'] . '/plugins/privatemail/front/send.php',
            'audits'             => $can_audit ? Audit::getForTicket((int) $item->getID()) : [],
            'max_recipients'     => MailService::MAX_RECIPIENTS_PER_FIELD,
            'max_subject_suffix' => MailService::MAX_SUBJECT_SUFFIX_LENGTH,
        ]);

        return true;
    }
}
