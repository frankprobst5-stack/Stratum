<?php

declare(strict_types=1);

namespace Stratum\Core;

/**
 * Thin wrapper over PHP's built-in mail() — no SMTP library, matching
 * this app's "no framework" posture (see docs/architecture.md). Fine
 * for the low-volume transactional mail this app sends (password
 * resets today); a club running its own DreamHost-style shared host
 * already has a working local MTA, which is the actual deployment
 * target. Swapping to real SMTP later only means replacing this one
 * class — nothing that calls send() needs to change.
 */
final class Mailer
{
    public function __construct(private readonly Config $config)
    {
    }

    public function send(string $to, string $subject, string $body): bool
    {
        $fromAddress = $this->config->get('MAIL_FROM_ADDRESS', 'noreply@localhost');
        $fromName = $this->config->get('MAIL_FROM_NAME', 'Stratum CMS');

        $headers = "From: {$fromName} <{$fromAddress}>\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n";

        return mail($to, $subject, $body, $headers);
    }
}
