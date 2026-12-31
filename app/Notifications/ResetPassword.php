<?php

namespace OGame\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The link to choose a new password. The queue sends it, so that the page takes as long with an
 * address that has no account, and the link always has the address of APP_URL.
 */
class ResetPassword extends BaseResetPassword implements ShouldQueue, ShouldBeEncrypted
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
            ->subject(__('t_external.mail.reset.subject', ['game' => config('app.name')]))
            ->view(['mail.account', 'mail.account-text'], ['mail' => 'reset', 'url' => $url, 'minutes' => config('auth.passwords.users.expire')]);
    }
}
