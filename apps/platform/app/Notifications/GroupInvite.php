<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** A school invited a student to a class study group (A9.3c): the group, the school, Join. */
final class GroupInvite extends CentreNotification
{
    public function __construct(public readonly string $uuid, public readonly string $group, public readonly string $school) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::Invitation;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('practice.groups.invite.title', ['school' => $this->school, 'group' => $this->group]);
        $body = __('practice.groups.invite.body');

        return ['title' => is_string($title) ? $title : '', 'body' => is_string($body) ? $body : null, 'url' => url($this->appPath())];
    }

    public function appPath(): string
    {
        return '/groups/'.$this->uuid;
    }

    public function collapseKey(): string
    {
        return 'group-invite-'.$this->uuid;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);

        return (new MailMessage)->subject($inbox['title'])->line($inbox['body'] ?? '')->action(__('practice.groups.join'), url($this->appPath()));
    }
}
