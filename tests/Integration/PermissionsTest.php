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

namespace GlpiPlugin\Privatemail\Tests\Integration;

use Glpi\Tests\DbTestCase;
use GlpiPlugin\Privatemail\Rights;
use GlpiPlugin\Privatemail\TicketTab;
use ProfileRight;
use Ticket;

final class PermissionsTest extends DbTestCase
{
    private function currentProfileId(): int
    {
        return (int) $_SESSION['glpiactiveprofile']['id'];
    }

    private function createTicket(): Ticket
    {
        return $this->createItem(Ticket::class, [
            'name'                => 'Ticket de teste do e-mail privado',
            'content'             => 'Conteúdo do ticket',
            'entities_id'         => 0,
            'users_id_recipient'  => 0,
            '_skip_auto_assign'   => true,
        ]);
    }

    public function test_tab_requires_plugin_right(): void
    {
        $this->login();
        $ticket = $this->createTicket();

        ProfileRight::updateProfileRights($this->currentProfileId(), [
            Rights::TAB => 0,
            'ticket'    => Ticket::READALL,
        ]);
        $this->login();

        $tab = new TicketTab();
        $this->assertSame('', $tab->getTabNameForItem($ticket));

        ProfileRight::updateProfileRights($this->currentProfileId(), [
            Rights::TAB => READ,
        ]);
        $this->login();

        $this->assertNotSame('', $tab->getTabNameForItem($ticket));
    }

    public function test_send_requires_plugin_right_and_ticket_update(): void
    {
        $this->login();
        $ticket = $this->createTicket();

        ProfileRight::updateProfileRights($this->currentProfileId(), [
            Rights::TAB  => READ,
            Rights::SEND => 0,
            'ticket'     => Ticket::READALL,
        ]);
        $this->login();

        $this->assertTrue(Rights::canViewTab($ticket));
        $this->assertFalse(Rights::canSend($ticket));

        ProfileRight::updateProfileRights($this->currentProfileId(), [
            Rights::SEND => READ,
        ]);
        $this->login();

        // Has the plugin right, but still cannot update the ticket.
        $this->assertFalse(Rights::canSend($ticket));

        ProfileRight::updateProfileRights($this->currentProfileId(), [
            'ticket' => Ticket::READALL | UPDATE,
        ]);
        $this->login();

        $this->assertTrue(Rights::canSend($ticket));
    }

    public function test_audit_requires_its_own_right(): void
    {
        $this->login();
        $ticket = $this->createTicket();

        ProfileRight::updateProfileRights($this->currentProfileId(), [
            Rights::AUDIT => 0,
            'ticket'      => Ticket::READALL,
        ]);
        $this->login();

        $this->assertFalse(Rights::canViewAudit($ticket));

        ProfileRight::updateProfileRights($this->currentProfileId(), [
            Rights::AUDIT => READ,
        ]);
        $this->login();

        $this->assertTrue(Rights::canViewAudit($ticket));
    }

    public function test_config_right_has_admin_fallback(): void
    {
        $this->login();

        ProfileRight::updateProfileRights($this->currentProfileId(), [
            Rights::CONFIG => 0,
            'config'       => 0,
        ]);
        $this->login();

        $this->assertFalse(Rights::canConfigure());

        ProfileRight::updateProfileRights($this->currentProfileId(), [
            Rights::CONFIG => READ,
        ]);
        $this->login();

        $this->assertTrue(Rights::canConfigure());

        ProfileRight::updateProfileRights($this->currentProfileId(), [
            Rights::CONFIG => 0,
            'config'       => UPDATE,
        ]);
        $this->login();

        $this->assertTrue(Rights::canConfigure());
    }
}
