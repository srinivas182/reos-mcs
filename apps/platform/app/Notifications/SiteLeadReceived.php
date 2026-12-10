<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\SiteLead;
use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** Tells super admins about a new contact or demo request from the website (S22). */
final class SiteLeadReceived extends CentreNotification
{
    public function __construct(public readonly SiteLead $lead) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::SiteLead;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('site.leads.notify.title.'.$this->lead->topic, ['name' => $this->lead->name]);
        $body = $this->lead->organisation ?? $this->lead->email;

        return ['title' => is_string($title) ? $title : '', 'body' => $body, 'url' => url('/admin/website/requests')];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);

        return (new MailMessage)
            ->subject($inbox['title'])
            ->line(__('site.leads.notify.from', ['name' => $this->lead->name, 'email' => $this->lead->email]))
            ->line($this->lead->message)
            ->action(__('site.leads.notify.open'), $inbox['url'] ?? url('/'));
    }
}
