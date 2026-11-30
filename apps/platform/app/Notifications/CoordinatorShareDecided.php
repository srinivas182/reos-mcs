<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\DealShare;
use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** The broker approved an agent's coordinator share, or sent it back with a note (A21.1). */
final class CoordinatorShareDecided extends CentreNotification
{
    public function __construct(public readonly DealShare $share) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::PostDecision;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $approved = $this->share->status === 'active';
        $title = __($approved ? 'coordinators.approval.approvedTitle' : 'coordinators.approval.declinedTitle', ['property' => (string) $this->share->deal->property]);
        $body = $approved
            ? __('coordinators.approval.approvedBody', ['coordinator' => (string) $this->share->coordinator->name])
            : $this->share->decision_note;

        return ['title' => is_string($title) ? $title : '', 'body' => is_string($body) ? $body : null, 'url' => url('/deals')];
    }

    public function appPath(): string
    {
        return '/notifications';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);

        return (new MailMessage)->subject($inbox['title'])->line($inbox['body'] ?? '')->action($inbox['title'], $inbox['url'] ?? url('/'));
    }
}
