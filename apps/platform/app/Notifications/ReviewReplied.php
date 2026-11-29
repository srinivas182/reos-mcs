<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** The instructor or mentor replied to the student's session review (A18.3). */
final class ReviewReplied extends CentreNotification
{
    public function __construct(public readonly string $instructor, public readonly string $reply) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::InstructorAnswer;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('teaching.reviews.replied', ['name' => $this->instructor]);

        return ['title' => is_string($title) ? $title : '', 'body' => mb_strimwidth($this->reply, 0, 160, '…'), 'url' => url('/bookings')];
    }

    public function appPath(): string
    {
        return '/bookings';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);

        return (new MailMessage)->subject($inbox['title'])->line($inbox['body'] ?? '')->action($inbox['title'], $inbox['url'] ?? url('/'));
    }
}
