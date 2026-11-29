<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** Privacy requests and appeals due within 7 days or late (B18.1a), for REOS's super admins. */
final class PrivacyDeadlinesDue extends CentreNotification
{
    public function __construct(public readonly int $due, public readonly int $late) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::PrivacyRequest;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('compliance.privacy.deadlines.title', ['count' => $this->due]);
        $body = $this->late > 0 ? __('compliance.privacy.deadlines.late', ['count' => $this->late]) : null;

        return ['title' => is_string($title) ? $title : '', 'body' => is_string($body) ? $body : null, 'url' => url('/admin/compliance')];
    }

    public function appPath(): string
    {
        return '/notifications';
    }

    public function collapseKey(): string
    {
        return 'privacy-deadlines';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);

        return (new MailMessage)->subject($inbox['title'])->line($inbox['body'] ?? '')->action($inbox['title'], $inbox['url'] ?? url('/'));
    }
}
