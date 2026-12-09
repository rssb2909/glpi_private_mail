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

use Glpi\Plugin\Hooks;
use Glpi\Tests\DbTestCase;
use GlpiPlugin\Privatemail\Audit;
use GlpiPlugin\Privatemail\SendResult;
use Ticket;

final class AuditPersistenceTest extends DbTestCase
{
    private function createTicket(): Ticket
    {
        return $this->createItem(Ticket::class, [
            'name'        => 'Ticket de auditoria',
            'content'     => 'Conteúdo do ticket',
            'entities_id' => 0,
        ]);
    }

    private function recipients(): array
    {
        return [
            'to'  => ['a@example.com'],
            'cc'  => ['b@example.com'],
            'bcc' => [],
        ];
    }

    public function test_record_pending_then_success(): void
    {
        $this->login();
        $ticket = $this->createTicket();

        $id = Audit::recordAttempt($ticket, $this->recipients());
        $this->assertGreaterThan(0, $id);

        $rows = Audit::getForTicket((int) $ticket->getID());
        $this->assertCount(1, $rows);
        $this->assertSame('pending', $rows[0]['result']);
        $this->assertSame(['a@example.com'], $rows[0]['recipients']['to']);

        Audit::markSuccess($id);

        $rows = Audit::getForTicket((int) $ticket->getID());
        $this->assertSame('success', $rows[0]['result']);
        $this->assertNull($rows[0]['error_category']);
    }

    public function test_record_failure_with_generic_category(): void
    {
        $this->login();
        $ticket = $this->createTicket();

        $id = Audit::recordAttempt($ticket, $this->recipients());
        Audit::markFailure($id, SendResult::ERROR_SMTP);

        $rows = Audit::getForTicket((int) $ticket->getID());
        $this->assertSame('failure', $rows[0]['result']);
        $this->assertSame(SendResult::ERROR_SMTP, $rows[0]['error_category']);
    }

    public function test_unknown_error_category_is_replaced(): void
    {
        $this->login();
        $ticket = $this->createTicket();

        $id = Audit::recordAttempt($ticket, $this->recipients());
        Audit::markFailure($id, 'raw smtp message with credentials');

        $rows = Audit::getForTicket((int) $ticket->getID());
        $this->assertSame(SendResult::ERROR_SMTP, $rows[0]['error_category']);
    }

    public function test_schema_does_not_contain_message_content_columns(): void
    {
        global $DB;

        $fields = array_keys($DB->listFields(Audit::getTable()));

        $this->assertContains('recipients', $fields);
        $this->assertContains('result', $fields);
        $this->assertNotContains('subject', $fields);
        $this->assertNotContains('body', $fields);
        $this->assertNotContains('content', $fields);
    }

    public function test_purge_hook_removes_ticket_audits(): void
    {
        global $PLUGIN_HOOKS;

        $this->login();
        $ticket = $this->createTicket();

        Audit::recordAttempt($ticket, $this->recipients());

        $this->assertArrayHasKey(Ticket::class, $PLUGIN_HOOKS[Hooks::ITEM_PURGE]['privatemail']);
        $this->assertSame(
            'plugin_privatemail_item_purge',
            $PLUGIN_HOOKS[Hooks::ITEM_PURGE]['privatemail'][Ticket::class]
        );

        \Plugin::doHook(Hooks::ITEM_PURGE, $ticket);

        $this->assertSame([], Audit::getForTicket((int) $ticket->getID()));
    }
}
