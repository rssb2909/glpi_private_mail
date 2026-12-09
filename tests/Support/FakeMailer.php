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

namespace GlpiPlugin\Privatemail\Tests\Support;

use Symfony\Component\Mime\Email;

/**
 * Mailer used by tests to capture the message without opening an SMTP
 * connection.
 */
final class FakeMailer extends \GLPIMailer
{
    private Email $captured_email;
    public bool $send_result = true;
    public int $send_calls = 0;

    public function __construct()
    {
        $this->captured_email = new Email();
    }

    public function getEmail(): Email
    {
        return $this->captured_email;
    }

    public function send(): bool
    {
        $this->send_calls++;

        return $this->send_result;
    }
}
