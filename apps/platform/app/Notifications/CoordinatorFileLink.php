<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\DealShare;
use App\Models\User;
use App\Sandbox\Sandbox;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A one-time link to one shared file, for a coordinator outside REOS
 * (A21.2, ADR 0106), in the language the agent chose for them.
 */
final class CoordinatorFileLink extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly DealShare $share, public readonly string $link, public readonly string $agent, public readonly ?User $from) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        // Nothing from a review account leaves the sandbox (A20.1).
        return app(Sandbox::class)->channels($notifiable, ['mail'], $this->from);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $lang = $this->share->guest_locale === 'es' ? 'es' : 'en';
        $property = $this->share->deal()->value('property');
        $words = ['agent' => $this->agent, 'name' => (string) $this->share->guest_name, 'property' => is_string($property) ? $property : ''];

        return (new MailMessage)
            ->subject(self::tr('coordinators.guest.mail.subject', $words, $lang))
            ->greeting(self::tr('coordinators.guest.mail.greeting', $words, $lang))
            ->line(self::tr('coordinators.guest.mail.body', $words, $lang))
            ->action(self::tr('coordinators.guest.mail.action', $words, $lang), $this->link)
            ->line(self::tr('coordinators.guest.mail.once', $words, $lang));
    }

    /** @param array<string, string> $words */
    private static function tr(string $key, array $words, string $lang): string
    {
        $value = __($key, $words, $lang);

        return is_string($value) ? $value : $key;
    }
}
