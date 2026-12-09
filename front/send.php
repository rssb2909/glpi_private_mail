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

use GlpiPlugin\Privatemail\MailService;
use GlpiPlugin\Privatemail\Rights;
use GlpiPlugin\Privatemail\TicketTab;

\Session::checkLoginUser();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    \Html::back();
}

$ticket_id = isset($_POST['tickets_id']) && is_numeric($_POST['tickets_id'])
    ? (int) $_POST['tickets_id']
    : 0;
$ticket    = new \Ticket();

if ($ticket_id <= 0 || !$ticket->getFromDB($ticket_id)) {
    \Session::addMessageAfterRedirect(
        __('Ticket inválido.', 'privatemail'),
        false,
        ERROR
    );
    \Html::back();
}

if (!Rights::canSend($ticket)) {
    \Session::addMessageAfterRedirect(
        __('Você não tem permissão para enviar e-mails privados neste ticket.', 'privatemail'),
        false,
        ERROR
    );
    \Html::back();
}

$result = MailService::send($ticket, $_POST);

if ($result->success) {
    \Session::addMessageAfterRedirect(
        __('E-mail privado enviado com sucesso.', 'privatemail'),
        false,
        INFO
    );
} else {
    $message = $result->detail !== '' ? $result->detail : $result->errorLabel();
    \Session::addMessageAfterRedirect(htmlescape($message), false, ERROR);
}

$redirect = $ticket->getLinkURL() . '&forcetab=' . rawurlencode(TicketTab::class . '$1');

\Html::redirect($redirect);
