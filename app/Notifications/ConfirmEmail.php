<?php

namespace OGame\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The link that confirms the email address of a player. The queue sends it, so that nobody waits for
 * the mail server and the link always has the address of APP_URL.
 */
class ConfirmEmail extends VerifyEmail implements ShouldQueue, ShouldBeEncrypted
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> Seconds between two attempts. */
    public array $backoff = [30, 120, 600];

    /**
     * @param string $url
     */
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage())
            ->subject(__('t_external.mail.confirm.subject', ['game' => config('app.name')]))
            ->view(['mail.account', 'mail.account-text'], ['mail' => 'confirm', 'url' => $url, 'minutes' => config('auth.verification.expire', 60)]);
    }
}
