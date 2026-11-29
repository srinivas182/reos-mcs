<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\PlatformAlert;
use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** A platform problem opened (B18.2): for REOS's super admins, with Platform health. */
final class PlatformAlertRaised extends CentreNotification
{
    public function __construct(public readonly PlatformAlert $alert) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::IntegrationPaused;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('health.alerts.'.$this->alert->kind, ['subject' => $this->alert->subject, 'detail' => $this->alert->detail ?? '']);

        return ['title' => is_string($title) ? $title : '', 'body' => null, 'url' => url('/admin/health')];
    }

    public function collapseKey(): string
    {
        return "platform-alert-{$this->alert->kind}-{$this->alert->subject}";
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);

        return (new MailMessage)->subject($inbox['title'])->action(__('health.open'), $inbox['url'] ?? url('/admin/health'));
    }
}
