<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;

/** TREC rejected a CE completion (A18.2): the school asks the student to check their licence number in REOS. */
final class CeLicenceCheck extends CentreNotification
{
    public function __construct(public readonly string $school, public readonly string $course) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::CeRenewal;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('ce.reports.ask.title', ['school' => $this->school]);
        $body = __('ce.reports.ask.body', ['course' => $this->course]);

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
