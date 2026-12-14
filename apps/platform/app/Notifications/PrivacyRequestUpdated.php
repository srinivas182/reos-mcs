<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\PrivacyRequest;
use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use App\Services\Privacy\PrivacyRequests;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The person hears about their privacy request (A4.3b): received with the
 * date REOS answers by, extended (with why), done (with the download link
 * for "see my data") or declined (with why).
 */
final class PrivacyRequestUpdated extends CentreNotification
{
    public function __construct(public readonly PrivacyRequest $request, public readonly ?string $downloadLink = null) {}

    public function kind(): NotificationKind
    {
        return NotificationKind::PrivacyRequest;
    }

    /** @return array{title: string, body: string|null, url: string|null} */
    public function inbox(object $notifiable): array
    {
        // "See my data" is ready: the inbox opens the download too, not only the email (S23.4, B047).
        $title = $this->downloadLink === null ? __('privacy.inbox.updated') : __('privacy.inbox.ready', ['days' => PrivacyRequests::LINK_DAYS]);

        return ['title' => is_string($title) ? $title : '', 'body' => null, 'url' => $this->downloadLink ?? url('/settings/profile')];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $kind = __('privacy.kinds.'.$this->request->kind);
        $state = match (true) {
            $this->request->appeal_status === 'open' => 'appealed',
            $this->request->appeal_status === 'upheld' => 'upheld',
            $this->request->appeal_status === 'reversed' && $this->request->waiting() => 'reversed',
            $this->request->status === PrivacyRequest::DONE => 'done',
            $this->request->status === PrivacyRequest::DECLINED => 'declined',
            $this->request->extended && $this->request->waiting() => 'extended',
            default => 'received',
        };

        $mail = (new MailMessage)
            ->subject(__("privacy.mail.{$state}.subject", ['kind' => $kind]))
            ->line(__("privacy.mail.{$state}.body", ['kind' => $kind, 'date' => ($state === 'appealed' ? $this->request->appeal_due_at : $this->request->due_at)?->toFormattedDateString() ?? '', 'days' => PrivacyRequests::APPEAL_DAYS]));

        if ($this->request->response !== null && in_array($state, ['done', 'declined', 'extended'], true)) {
            $mail->line(__('privacy.mail.note', ['note' => $this->request->response]));
        }

        if (in_array($state, ['upheld', 'reversed'], true) && $this->request->appeal_response !== null) {
            $mail->line(__('privacy.mail.note', ['note' => $this->request->appeal_response]));
        }

        // A decline says how to appeal (§541.052(c)); a denied appeal gives the Attorney General's form (§541.053(d)).
        if ($state === 'declined') {
            $mail->action(__('privacy.mail.appeal'), url('/settings/profile'));
        } elseif ($state === 'upheld') {
            $mail->action(__('privacy.mail.attorneyGeneral'), PrivacyRequests::AG_COMPLAINTS);
        }

        if ($this->downloadLink !== null) {
            $mail->action(__('privacy.mail.download'), $this->downloadLink)
                ->line(__('privacy.mail.linkDays', ['days' => PrivacyRequests::LINK_DAYS]));
        }

        return $mail;
    }
}
