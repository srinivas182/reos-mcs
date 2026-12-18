<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Pod;
use App\Models\User;
use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationCentre;
use App\Notifications\Centre\NotificationKind;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;

/** An agent is in a pod (A13.2): who's in it and when the weekly call is. */
final class PodMatched extends CentreNotification
{
    public function __construct(public readonly Pod $pod) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::Mentoring;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        $title = __('pods.notify.matched', ['name' => $this->pod->name]);
        // On the reader's clock with its zone, as the Pod and Sessions pages show it (S23.8, B178).
        $zone = $notifiable instanceof User ? app(NotificationCentre::class)->settings($notifiable)->timezone : $this->pod->timezone;
        [$h, $i] = array_map('intval', explode(':', $this->pod->call_time) + [1 => '0']);
        $day = ['mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 7][$this->pod->call_day] ?? 1;
        $call = CarbonImmutable::now($this->pod->timezone)->startOfWeek(CarbonImmutable::MONDAY)->addDays($day - 1)->setTime($h, $i)->setTimezone($zone);
        $body = __('pods.notify.matchedBody', ['day' => __('pods.days.'.strtolower($call->format('D'))), 'time' => $call->format('g:i A T')]);

        return ['title' => is_string($title) ? $title : '', 'body' => is_string($body) ? $body : null, 'url' => url('/pod')];
    }

    public function appPath(): string
    {
        return '/pod';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inbox = $this->inbox($notifiable);

        return (new MailMessage)->subject($inbox['title'])->line($inbox['body'] ?? '')->action(__('mentoring.notify.open'), $inbox['url'] ?? url('/'));
    }
}
