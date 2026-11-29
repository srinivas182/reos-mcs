<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** REOS decided a rating someone reported (B18.1a): kept (it counts) or removed. */
final class ReportDecided extends CentreNotification
{
    public function __construct(public readonly string $kind, public readonly string $decision, public readonly ?string $note) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::MessagesReported;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('moderation.notice.'.$this->decision);

        return ['title' => is_string($title) ? $title : '', 'body' => $this->note, 'url' => url($this->kind === 'provider_review' ? '/provider/reviews' : '/feedback')];
    }

    public function appPath(): string
    {
        return $this->kind === 'provider_review' ? '/notifications' : '/feedback';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);

        return (new MailMessage)->subject($inbox['title'])->line($inbox['body'] ?? '')->action($inbox['title'], $inbox['url'] ?? url('/'));
    }
}
