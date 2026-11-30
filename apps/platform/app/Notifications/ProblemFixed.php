<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\ProblemReport;
use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

/**
 * What someone reported is fixed (S20 follow-up, after B19.4): sent to the
 * reporter, and to people whose report was the same problem. It quotes
 * their own words, never the team's triage note.
 */
final class ProblemFixed extends CentreNotification
{
    public function __construct(public readonly string $excerpt, public readonly ?string $path) {}

    public static function for(ProblemReport $report): self
    {
        $path = $report->context['path'] ?? null;
        $web = ($report->context['surface'] ?? null) === 'web' && is_string($path) && str_starts_with($path, '/') && ! str_starts_with($path, '//');

        return new self(Str::limit(Str::squish($report->body), 120), $web ? $path : null);
    }

    public function kind(): NotificationKind
    {
        return NotificationKind::ProblemFixed;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('problems.fixed.title');
        $body = __('problems.fixed.body', ['excerpt' => $this->excerpt]);

        return ['title' => is_string($title) ? $title : '', 'body' => is_string($body) ? $body : null, 'url' => url($this->path ?? '/notifications')];
    }

    public function appPath(): string
    {
        return '/notifications';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);
        $action = __('problems.fixed.action');

        return (new MailMessage)->subject($inbox['title'])->line($inbox['body'] ?? '')->action(is_string($action) ? $action : $inbox['title'], $inbox['url'] ?? url('/'));
    }
}
