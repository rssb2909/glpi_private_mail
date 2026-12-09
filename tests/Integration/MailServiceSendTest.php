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
use GlpiPlugin\Privatemail\Audit;
use GlpiPlugin\Privatemail\MailService;
use GlpiPlugin\Privatemail\Rights;
use GlpiPlugin\Privatemail\SendResult;
use GlpiPlugin\Privatemail\Tests\Support\FakeMailer;
use ProfileRight;
use Ticket;

final class MailServiceSendTest extends DbTestCase
{
    private function prepareUser(): void
    {
        $this->login();

        ProfileRight::updateProfileRights((int) $_SESSION['glpiactiveprofile']['id'], [
            Rights::TAB  => READ,
            Rights::SEND => READ,
            'ticket'     => Ticket::READALL | UPDATE,
        ]);

        $this->login();
    }

    private function createTicket(): Ticket
    {
        return $this->createItem(Ticket::class, [
            'name'        => 'Ticket de envio privado',
            'content'     => 'Conteúdo do ticket',
            'entities_id' => 0,
        ]);
    }

    private function input(): array
    {
        return [
            'recipients_to'  => 'destinatario@example.com, segundo@example.com',
            'recipients_cc'  => 'copia@example.com',
            'recipients_bcc' => 'oculto@example.com',
            'subject_suffix' => 'Falha no acesso',
            'body'           => '<p>Linha 1</p><p>Linha 2</p>',
        ];
    }

    public function test_send_uses_glpi_mailer_without_queueing_notification(): void
    {
        global $CFG_GLPI;

        $CFG_GLPI['from_email']      = 'glpi@example.com';
        $CFG_GLPI['from_email_name'] = 'GLPI Teste';

        $this->login();
        $ticket = $this->createTicket();
        $this->prepareUser();

        $before = countElementsInTable('glpi_queuednotifications');

        $mailer = new FakeMailer();
        $result = MailService::send($ticket, $this->input(), $mailer);

        $this->assertTrue($result->success);
        $this->assertSame(1, $mailer->send_calls);

        $email = $mailer->getEmail();

        $this->assertSame('[GLPI #' . $ticket->getID() . '] Falha no acesso', $email->getSubject());
        $this->assertSame('glpi@example.com', $email->getFrom()[0]->getAddress());
        $this->assertSame('destinatario@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame('segundo@example.com', $email->getTo()[1]->getAddress());
        $this->assertSame('copia@example.com', $email->getCc()[0]->getAddress());
        $this->assertSame('oculto@example.com', $email->getBcc()[0]->getAddress());
        $this->assertStringContainsString('Linha 1', (string) $email->getHtmlBody());
        $this->assertStringContainsString('Linha 1', (string) $email->getTextBody());

        $this->assertSame($before, countElementsInTable('glpi_queuednotifications'));

        $audits = Audit::getForTicket((int) $ticket->getID());
        $this->assertCount(1, $audits);
        $this->assertSame('success', $audits[0]['result']);
    }

    public function test_header_injection_is_rejected_before_audit(): void
    {
        $this->login();
        $ticket = $this->createTicket();
        $this->prepareUser();

        $before = countElementsInTable(Audit::getTable(), ['tickets_id' => $ticket->getID()]);

        $mailer = new FakeMailer();
        $result = MailService::send($ticket, array_merge($this->input(), [
            'recipients_to' => "victim@example.com\r\nBcc: evil@example.com",
        ]), $mailer);

        $this->assertFalse($result->success);
        $this->assertSame(SendResult::ERROR_VALIDATION, $result->errorCategory);
        $this->assertSame(0, $mailer->send_calls);
        $this->assertSame(
            $before,
            countElementsInTable(Audit::getTable(), ['tickets_id' => $ticket->getID()])
        );
    }

    public function test_send_failure_is_recorded_with_generic_category(): void
    {        global $CFG_GLPI;

        $CFG_GLPI['from_email']      = 'glpi@example.com';
        $CFG_GLPI['from_email_name'] = 'GLPI Teste';

        $this->login();
        $ticket = $this->createTicket();
        $this->prepareUser();

        $mailer = new FakeMailer();
        $mailer->send_result = false;

        $result = MailService::send($ticket, $this->input(), $mailer);

        $this->assertFalse($result->success);
        $this->assertSame(SendResult::ERROR_SMTP, $result->errorCategory);

        $audits = Audit::getForTicket((int) $ticket->getID());
        $this->assertCount(1, $audits);
        $this->assertSame('failure', $audits[0]['result']);
        $this->assertSame(SendResult::ERROR_SMTP, $audits[0]['error_category']);
    }
}
