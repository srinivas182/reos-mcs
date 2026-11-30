<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\DealShare;
use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** An agent wants to share a deal with a coordinator, and the brokerage approves those first (A21.1). */
final class CoordinatorShareRequested extends CentreNotification
{
    public function __construct(public readonly DealShare $share) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::PostApproval;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('coordinators.approval.requestedTitle', ['agent' => (string) $this->share->agent->name]);
        $body = __('coordinators.approval.requestedBody', ['property' => (string) $this->share->deal->property, 'coordinator' => (string) $this->share->coordinator->name]);

        return ['title' => is_string($title) ? $title : '', 'body' => is_string($body) ? $body : null, 'url' => url('/organisation/approvals')];
    }

    public function appPath(): string
    {
        return '/brokerage';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);
        $action = __('coordinators.approval.review');

        return (new MailMessage)->subject($inbox['title'])->line($inbox['body'] ?? '')->action(is_string($action) ? $action : $inbox['title'], $inbox['url'] ?? url('/'));
    }
}
