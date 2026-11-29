<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** The association reminds a member about CE (A18.1a): hours left and the date, with the CE wallet. */
final class CeNudge extends CentreNotification
{
    public function __construct(public readonly string $association, public readonly float $hoursLeft, public readonly string $dueOn) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::CeRenewal;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('associations.nudge.title', ['association' => $this->association]);
        $body = __('associations.nudge.body', ['hours' => rtrim(rtrim(number_format($this->hoursLeft, 1), '0'), '.'), 'date' => $this->dueOn]);

        return ['title' => is_string($title) ? $title : '', 'body' => is_string($body) ? $body : null, 'url' => url('/ce')];
    }

    public function appPath(): string
    {
        return '/ce';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);

        return (new MailMessage)->subject($inbox['title'])->line($inbox['body'] ?? '')->action($inbox['title'], $inbox['url'] ?? url('/'));
    }
}
