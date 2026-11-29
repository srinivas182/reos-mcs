<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** The instructor nudges students who missed a topic (A18.3): the topic, a note, and the lesson to review. */
final class InstructorNudge extends CentreNotification
{
    public function __construct(public readonly string $instructor, public readonly string $topic, public readonly ?int $lessonId, public readonly ?string $lesson, public readonly ?string $note) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::InstructorAnswer;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $topic = __('practice.topics.'.$this->topic);
        $title = __('teaching.nudge.mailTitle', ['name' => $this->instructor, 'topic' => is_string($topic) ? $topic : $this->topic]);
        $review = $this->lesson === null ? null : __('teaching.nudge.review', ['lesson' => $this->lesson]);
        $body = trim(($this->note ?? '').' '.(is_string($review) ? $review : ''));

        return ['title' => is_string($title) ? $title : '', 'body' => $body === '' ? null : $body, 'url' => url($this->lessonId === null ? '/practice' : '/learn/lessons/'.$this->lessonId)];
    }

    public function appPath(): string
    {
        return $this->lessonId === null ? '/practice' : '/learn/'.$this->lessonId;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);

        return (new MailMessage)->subject($inbox['title'])->line($inbox['body'] ?? '')->action($inbox['title'], $inbox['url'] ?? url('/'));
    }
}
