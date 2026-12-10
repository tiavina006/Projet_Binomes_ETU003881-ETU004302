<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Minimal transactional mailer.
 *
 * The "log" transport writes messages to app/log/mail.log so the password
 * reset and e-mail verification flows can be exercised locally without an
 * SMTP server. The "mail" transport delegates to PHP's configured mail()
 * transport for real deployments.
 */
class Mailer implements MailerInterface
{
    private Config $config;

    private string $logFile;

    public function __construct(Config $config, ?string $logFile = null)
    {
        $this->config = $config;
        $this->logFile = $logFile ?? dirname(__DIR__, 2) . '/app/log/mail.log';
    }

    public function send(string $to, string $subject, string $body): bool
    {
        $transport = strtolower((string) $this->config->get('mail.transport', 'log'));
        $safeSubject = str_replace(["\r", "\n"], ' ', $subject);

        if ($transport === 'mail') {
            $fromAddress = $this->cleanHeader((string) $this->config->get('mail.from_address', 'no-reply@localhost'));
            $fromName = $this->cleanHeader((string) $this->config->get('mail.from_name', "RideM'lamina"));

            $headers = [
                'From: ' . $fromName . ' <' . $fromAddress . '>',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
            ];

            return @mail($to, $safeSubject, $body, implode("\r\n", $headers));
        }

        return $this->writeToLog($to, $safeSubject, $body);
    }

    private function writeToLog(string $to, string $subject, string $body): bool
    {
        $entry = '[' . date('Y-m-d H:i:s') . ']' . PHP_EOL
            . 'To: ' . $to . PHP_EOL
            . 'Subject: ' . $subject . PHP_EOL
            . PHP_EOL
            . $body . PHP_EOL
            . str_repeat('-', 72) . PHP_EOL;

        $directory = dirname($this->logFile);
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $written = @file_put_contents($this->logFile, $entry, FILE_APPEND);
        return $written !== false;
    }

    private function cleanHeader(string $value): string
    {
        return str_replace(["\r", "\n"], '', $value);
    }
}
