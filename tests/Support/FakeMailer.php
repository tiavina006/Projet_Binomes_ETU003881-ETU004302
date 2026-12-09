<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Utils\MailerInterface;

/**
 * In-memory mailer used by controller tests: nothing leaves the process.
 */
final class FakeMailer implements MailerInterface
{
    /** @var array<int,array{to:string,subject:string,body:string}> */
    public array $messages = [];

    public function send(string $to, string $subject, string $body): bool
    {
        $this->messages[] = [
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
        ];

        return true;
    }
}
