<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Models\AuditEvent;
use App\Models\Connection;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Services\Authorization\Memberships;
use App\Support\PersonTimezone;
use App\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Download my data" (TDPSA right of access and portability, A4.3b): what
 * REOS holds about one person, as JSON a person or another service can
 * read. Never secrets (password hashes, two-step secrets, tokens) and never
 * other people's data. docs/privacy/data-map.md lists where each part lives;
 * a new table holding personal data is added here and there.
 */
final readonly class DataExport
{
    public function __construct(private Tenancy $tenancy, private Memberships $memberships) {}

    /** @return array<string, mixed> */
    public function for(User $user): array
    {
        return $this->tenancy->asPlatform(fn (): array => [
            'exported_at' => now()->toIso8601String(),
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'phone' => $user->phone,
                'locale' => $user->locale,
                // The zone their times are shown in (S23.6, B090).
                'timezone' => NotificationSetting::query()->whereKey($user->id)->value('timezone') ?? PersonTimezone::DEFAULT,
                'target_state' => $user->target_state,
                'current_state' => $user->current_state,
                'created_at' => $user->created_at?->toIso8601String(),
                // When they last used REOS (A6.1; the platform overview's "online now").
                'last_active_at' => $user->last_active_at?->toIso8601String(),
            ],
            'roles' => array_map(static fn ($m): array => ['role' => $m->role->value, 'organisation' => $m->organisation->name], $this->memberships->of($user)),
            'sign_in' => [
                'password' => $user->password !== null,
                'two_step' => $user->two_factor_confirmed_at !== null,
                'linked_accounts' => DB::table('social_accounts')->where('user_id', $user->id)->get(['provider', 'email', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
                'single_sign_on' => DB::table('sso_identities')->join('organisations', 'organisations.id', '=', 'sso_identities.organisation_id')
                    ->where('sso_identities.user_id', $user->id)->get(['organisations.name as organisation', 'sso_identities.email', 'sso_identities.last_signed_in_at'])->map(static fn ($r): array => (array) $r)->all(),
            ],
            'devices' => DB::table('known_devices')->where('user_id', $user->id)->get(['name', 'platform', 'first_seen_at', 'last_seen_at'])->map(static fn ($r): array => (array) $r)->all(),
            'getting_started' => [
                'waitlists' => DB::table('state_waitlist')->where('user_id', $user->id)->get(['state_code', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
                'quiz_attempts' => DB::table('quiz_attempts')->where('user_id', $user->id)->get(['kind', 'state_code', 'correct', 'total', 'completed_at'])->map(static fn ($r): array => (array) $r)->all(),
            ],
            'connections' => Connection::query()->where('owner_type', Connection::OWNER_USER)->where('owner_id', $user->id)->get()
                ->map(static fn (Connection $c): array => [
                    'tool' => $c->integration_id,
                    'account' => $c->account_label,
                    'status' => $c->status->value,
                    'connected_at' => $c->created_at?->toIso8601String(),
                ])->all(),
            // State licences (A5.1).
            'licences' => DB::table('licences')->where('user_id', $user->id)->whereNull('deleted_at')->orderBy('id')
                ->get(['state_code', 'type', 'number', 'status', 'broker_role', 'holder_name', 'licensed_on', 'expires_on', 'sponsor_name', 'verified_by', 'verified_at', 'review_note', 'created_at'])
                ->map(static fn ($r): array => (array) $r)->all(),
            // CE completed (A5.2).
            'ce_completions' => DB::table('ce_completions')->where('user_id', $user->id)->whereNull('deleted_at')->orderBy('completed_on')
                ->get(['state_code', 'title', 'course_code', 'hours', 'provider', 'source', 'completed_on'])->map(static fn ($r): array => (array) $r)->all(),
            // Purchases, plans and what they unlock (B5.1). Card details are never held by REOS.
            'billing' => [
                'orders' => DB::table('orders')->join('products', 'products.id', '=', 'orders.product_id')->where('orders.user_id', $user->id)->orderBy('orders.id')
                    ->get(['products.name as product', 'orders.state_code', 'orders.postal_code', 'orders.amount_cents', 'orders.discount_cents', 'orders.tax_cents', 'orders.total_cents', 'orders.currency', 'orders.status', 'orders.gateway', 'orders.paid_at', 'orders.created_at'])
                    ->map(static fn ($r): array => (array) $r)->all(),
                'subscriptions' => DB::table('subscriptions')->join('products', 'products.id', '=', 'subscriptions.product_id')->where('subscriptions.user_id', $user->id)
                    ->get(['products.name as product', 'subscriptions.gateway', 'subscriptions.status', 'subscriptions.current_period_end', 'subscriptions.canceled_at'])
                    ->map(static fn ($r): array => (array) $r)->all(),
                'entitlements' => DB::table('entitlements')->where('user_id', $user->id)->orderBy('id')
                    ->get(['feature', 'source', 'state_code', 'starts_at', 'ends_at', 'revoked_at'])->map(static fn ($r): array => (array) $r)->all(),
                'sponsor_codes_used' => DB::table('sponsor_code_redemptions')->join('sponsor_codes', 'sponsor_codes.id', '=', 'sponsor_code_redemptions.sponsor_code_id')
                    ->where('sponsor_code_redemptions.user_id', $user->id)->get(['sponsor_codes.code', 'sponsor_code_redemptions.created_at'])->map(static fn ($r): array => (array) $r)->all(),
                'gateway_customers' => DB::table('gateway_customers')->where('user_id', $user->id)->get(['gateway', 'environment', 'customer_id'])->map(static fn ($r): array => (array) $r)->all(),
            ],
            // AI credits and points in the ledger (B5.3): balances and every entry.
            'ledger' => DB::table('ledger_entries')->join('ledger_accounts', 'ledger_accounts.id', '=', 'ledger_entries.ledger_account_id')
                ->where('ledger_accounts.owner_type', 'user')->where('ledger_accounts.owner_id', $user->id)->orderBy('ledger_entries.id')->limit(5000)
                ->get(['ledger_accounts.type as account', 'ledger_entries.unit', 'ledger_entries.amount', 'ledger_entries.balance_after', 'ledger_entries.reason', 'ledger_entries.created_at'])
                ->map(static fn ($r): array => (array) $r)->all(),
            'refunds' => DB::table('refunds')->join('orders', 'orders.id', '=', 'refunds.order_id')->where('orders.user_id', $user->id)
                ->get(['orders.uuid as order', 'refunds.amount_cents', 'refunds.full', 'refunds.status', 'refunds.created_at'])->map(static fn ($r): array => (array) $r)->all(),
            // Earnings and payouts for instructors and mentors (B5.2b). Bank and tax details stay with Stripe.
            'payouts' => [
                'stripe_accounts' => DB::table('connected_accounts')->where('owner_type', 'user')->where('owner_id', $user->id)
                    ->get(['environment', 'kind', 'stripe_account_id', 'payouts_enabled', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
                'earnings' => DB::table('payout_lines')->where('payee_type', 'user')->where('payee_id', $user->id)->orderBy('id')->limit(5000)
                    ->get(['role', 'gross_cents', 'platform_fee_cents', 'amount_cents', 'status', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
                'revenue_shares' => DB::table('product_splits')->join('products', 'products.id', '=', 'product_splits.product_id')->where('product_splits.payee_user_id', $user->id)
                    ->get(['products.name as product', 'product_splits.role', 'product_splits.percent'])->map(static fn ($r): array => (array) $r)->all(),
            ],
            // To-dos, typed or spoken (B4.3); what was said is never stored.
            'todos' => DB::table('todos')->where('user_id', $user->id)->whereNull('deleted_at')->orderBy('id')->limit(5000)
                ->get(['title', 'notes', 'due_at', 'due_date', 'remind_at', 'related_label', 'source', 'done_at', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
            // Contacts from their CRMs and phone (B7.1), with where each came from.
            'contacts' => DB::table('contacts')->where('owner_type', 'user')->where('owner_id', $user->id)->whereNull('deleted_at')->orderBy('id')->limit(10000)
                ->get(['first_name', 'last_name', 'emails', 'phones', 'birthday', 'stage', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
            'ai_credit_uses' => DB::table('ai_credit_uses')->where('user_id', $user->id)->orderBy('id')->limit(5000)
                ->get(['feature', 'engine', 'credits', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
            // The REOS calendar: events made in REOS and those synced from calendars (B4.1).
            'calendar' => [
                'events' => DB::table('calendar_events')->where('user_id', $user->id)->whereNull('deleted_at')->orderBy('starts_at')->limit(5000)
                    ->get(['source', 'kind', 'title', 'location', 'description', 'attendees', 'starts_at', 'ends_at', 'all_day'])->map(static fn ($r): array => (array) $r)->all(),
                'conflicts' => DB::table('calendar_conflicts')->where('user_id', $user->id)->orderBy('id')->limit(1000)
                    ->get(['kept', 'reason', 'losing', 'created_at', 'undone_at'])->map(static fn ($r): array => (array) $r)->all(),
            ],
            'tool_interests' => DB::table('integration_interests')->where('user_id', $user->id)->get(['integration_id', 'kind', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
            'tool_requests' => DB::table('tool_requests')->where('user_id', $user->id)->get(['name', 'note', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
            // Messages they sent and their files (B6.1); the other people's messages are theirs, not exported.
            'messages' => [
                'sent' => DB::table('messages')->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
                    ->where('messages.user_id', $user->id)->orderBy('messages.id')->limit(10000)
                    ->get(['conversations.uuid as conversation', 'messages.body', 'messages.edited_at', 'messages.deleted_at', 'messages.created_at'])
                    ->map(static fn ($r): array => (array) $r)->all(),
                'files' => DB::table('message_attachments')->join('messages', 'messages.id', '=', 'message_attachments.message_id')
                    ->where('messages.user_id', $user->id)->get(['message_attachments.name', 'message_attachments.mime', 'message_attachments.size', 'message_attachments.created_at'])
                    ->map(static fn ($r): array => (array) $r)->all(),
                'conversations' => DB::table('conversation_participants')->join('conversations', 'conversations.id', '=', 'conversation_participants.conversation_id')
                    ->where('conversation_participants.user_id', $user->id)->get(['conversations.uuid', 'conversations.kind', 'conversations.title', 'conversation_participants.joined_at', 'conversation_participants.last_read_at'])
                    ->map(static fn ($r): array => (array) $r)->all(),
                'blocked' => DB::table('message_blocks')->join('users', 'users.id', '=', 'message_blocks.blocked_id')->where('message_blocks.blocker_id', $user->id)
                    ->get(['users.name', 'message_blocks.created_at'])->map(static fn ($r): array => (array) $r)->all(),
                'reports_made' => DB::table('message_reports')->where('reporter_id', $user->id)->get(['reason', 'details', 'status', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
                'announcements_received' => DB::table('announcement_recipients')->join('announcements', 'announcements.id', '=', 'announcement_recipients.announcement_id')
                    ->where('announcement_recipients.user_id', $user->id)->get(['announcements.title', 'announcements.sent_at', 'announcement_recipients.read_at'])
                    ->map(static fn ($r): array => (array) $r)->all(),
            ],
            // Video sessions (B6.3): what, when, who hosted, your part and the shared notes.
            'sessions' => DB::table('video_session_participants')
                ->join('video_sessions', 'video_sessions.id', '=', 'video_session_participants.video_session_id')
                ->leftJoin('users as hosts', 'hosts.id', '=', 'video_sessions.host_id')
                ->where('video_session_participants.user_id', $user->id)
                ->orderBy('video_sessions.starts_at')
                ->get(['video_sessions.title', 'video_sessions.kind', 'video_sessions.starts_at', 'video_sessions.ends_at', 'video_sessions.status', 'hosts.name as host', 'video_session_participants.role', 'video_session_participants.first_joined_at', 'video_sessions.notes', 'video_sessions.whiteboard_updated_at'])
                ->map(static fn ($r): array => (array) $r)->all(),
            // Recordings of sessions you were in (B6.3c): when, and when they're deleted (your agreement is under consents).
            'session_recordings' => DB::table('video_recordings')
                ->join('video_sessions', 'video_sessions.id', '=', 'video_recordings.video_session_id')
                ->join('video_session_participants', 'video_session_participants.video_session_id', '=', 'video_sessions.id')
                ->where('video_session_participants.user_id', $user->id)
                ->where('video_recordings.status', '!=', 'deleted')
                ->get(['video_sessions.title', 'video_recordings.status', 'video_recordings.started_at', 'video_recordings.stopped_at', 'video_recordings.expires_at'])
                ->map(static fn ($r): array => (array) $r)->all(),
            // AI avatar consent per school (A7.1b): its status and dates (the agreement itself is under consents).
            'avatar_consents' => DB::table('avatar_consents')->join('organisations', 'organisations.id', '=', 'avatar_consents.organisation_id')
                ->where('avatar_consents.user_id', $user->id)
                ->get(['organisations.name as school', 'avatar_consents.status', 'avatar_consents.version', 'avatar_consents.given_at', 'avatar_consents.withdrawn_at', 'avatar_consents.lessons_due_by'])
                ->map(static fn ($r): array => (array) $r)->all(),
            // The notification centre (B6.2): the inbox, choices and phones with push (never the token).
            'notifications' => [
                'inbox' => $user->notifications()->latest()->get(['data', 'read_at', 'created_at'])->map(static fn ($n): array => [
                    'notification' => $n->data, 'read_at' => $n->read_at?->toIso8601String(), 'at' => $n->created_at?->toIso8601String(),
                ])->all(),
                'settings' => DB::table('notification_settings')->where('user_id', $user->id)->get(['quiet_enabled', 'quiet_start', 'quiet_end', 'timezone', 'channels', 'digests'])
                    ->map(static fn ($r): array => (array) $r)->first(),
                'email_stopped' => $user->email === null ? null : DB::table('email_suppressions')->where('email', Str::lower($user->email))->first(['reason', 'detail', 'created_at']),
                'phones' => DB::table('push_devices')->where('user_id', $user->id)->get(['name', 'platform', 'created_at', 'last_used_at'])->map(static fn ($r): array => (array) $r)->all(),
            ],
            // What they agreed to and withdrew (A6.3): purpose, version, when and how.
            'consents' => DB::table('consent_records')->where('user_id', $user->id)->orderBy('id')
                ->get(['purpose', 'subject', 'granted', 'version', 'method', 'created_at'])->map(static fn ($r): array => (array) $r)->all(),
            'privacy_requests' => DB::table('privacy_requests')->where('user_id', $user->id)->get(['kind', 'details', 'status', 'created_at', 'completed_at', 'response'])->map(static fn ($r): array => (array) $r)->all(),
            // What this person did in REOS, newest first (the audit log's own rows).
            'activity' => AuditEvent::query()->where('actor_id', $user->id)->latest('id')->limit(1000)
                ->get(['action', 'ip_address', 'created_at'])->map(static fn (AuditEvent $e): array => [
                    'action' => $e->action,
                    'ip_address' => $e->ip_address,
                    'at' => $e->created_at->toIso8601String(),
                ])->all(),
        ]);
    }
}
