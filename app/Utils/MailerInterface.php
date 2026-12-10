<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Small abstraction over transactional e-mail delivery.
 *
 * Controllers depend on this interface so tests can swap in an in-memory
 * implementation without contacting a real SMTP server.
 */
interface MailerInterface
{
    public function send(string $to, string $subject, string $body): bool;
}
