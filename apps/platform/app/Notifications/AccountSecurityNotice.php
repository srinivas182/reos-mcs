<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the owner when something changes their account's safety (S23.17):
 * the password was changed or reset, or someone keeps failing to sign in.
 * It uses the new-device kind, so it is always sent and can't be muted.
 */
final class AccountSecurityNotice extends CentreNotification
{
    public const string PASSWORD_CHANGED = 'passwordChanged';

    public const string PASSWORD_RESET = 'passwordReset';

    public const string FAILED_SIGN_INS = 'failedSignIns';

    public function __construct(public readonly string $event) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::NewDevice;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        return ['title' => $this->text('subject'), 'body' => $this->text('body'), 'url' => null];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->text('subject'))
            ->line($this->text('body'))
            ->line($this->text('when', ['time' => now()->toDayDateTimeString()]))
            ->line($this->text('notYou'));
    }

    /** @param  array<string, string>  $replace */
    private function text(string $part, array $replace = []): string
    {
        $key = in_array($part, ['when', 'notYou'], true) ? "identity.security.{$part}" : "identity.security.{$this->event}.{$part}";
        $text = __($key, $replace);

        return is_string($text) ? $text : '';
    }
}
