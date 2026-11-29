<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Index every foreign key (A19.1, ADR 0096).
 *
 * PostgreSQL doesn't index foreign keys on its own. Without these, joins
 * and row-level security filters on `organisation_id` scan whole tables,
 * and deleting a person or organisation scans every table that points at
 * it (account deletion, tenant removal). The list was found by querying
 * pg_constraint for single-column foreign keys whose column doesn't lead
 * any index; `reos:db:index-check` keeps it that way.
 *
 * Indexes are built with IF NOT EXISTS so a re-run is safe. On a large
 * production table, build them CONCURRENTLY first (runbook: database).
 */
return new class extends Migration
{
    /** @var array<string, list<string>> */
    private const FOREIGN_KEYS = [
        'accounting_connections' => ['connected_by'],
        'agent_feedback' => ['moderated_by', 'rater_id'],
        'ai_settings' => ['created_by'],
        'announcement_recipients' => ['organisation_id'],
        'announcements' => ['author_id', 'organisation_id'],
        'ask_messages' => ['ask_thread_id'],
        'assistant_messages' => ['assistant_chat_id'],
        'association_event_registrations' => ['ce_completion_id', 'organisation_id'],
        'association_events' => ['created_by'],
        'association_member_syncs' => ['run_by'],
        'association_program_enrolments' => ['organisation_id'],
        'association_programs' => ['created_by', 'organisation_id'],
        'avatar_consents' => ['consent_record_id', 'organisation_id'],
        'broker_offers' => ['made_by'],
        'broker_questions' => ['answered_by', 'deal_id'],
        'brokerage_challenges' => ['created_by'],
        'brokerage_roster_contacts' => ['added_by'],
        'brokerage_staff' => ['updated_by', 'user_id'],
        'candidate_sponsorships' => ['broker_offer_id', 'candidate_id'],
        'catalogue_settings' => ['updated_by'],
        'ce_broker_reminders' => ['sent_by', 'user_id'],
        'ce_completions' => ['course_id', 'state_code'],
        'ce_reports' => ['created_by'],
        'celebrations' => ['social_post_id', 'studio_generation_id'],
        'certificate_reads' => ['user_id'],
        'certification_runs' => ['run_by'],
        'challenge_entries' => ['user_id'],
        'challenges' => ['user_id'],
        'class_attendance' => ['decided_by', 'user_id'],
        'class_check_answers' => ['user_id'],
        'class_checks' => ['sent_by'],
        'class_messages' => ['user_id'],
        'class_poll_votes' => ['user_id'],
        'class_question_likes' => ['user_id'],
        'class_questions' => ['user_id'],
        'client_portals' => ['organisation_id', 'user_id'],
        'client_reviews' => ['deal_id', 'organisation_id'],
        'communities' => ['owner_id'],
        'community_events' => ['host_id', 'product_id'],
        'community_posts' => ['author_id'],
        'community_resources' => ['community_id'],
        'community_rsvps' => ['user_id'],
        'compliance_events' => ['actor_id'],
        'connections' => ['connected_by'],
        'consent_records' => ['actor_id'],
        'contact_links' => ['contact_id'],
        'contact_notes' => ['author_id', 'contact_id'],
        'contact_suggestions' => ['other_id'],
        'contact_tag' => ['tag_id'],
        'contact_tasks' => ['contact_id'],
        'contacts' => ['merged_into_id'],
        'contract_reviews' => ['broker_question_id', 'deal_file_id', 'organisation_id', 'previous_id'],
        'conversations' => ['created_by', 'organisation_id'],
        'course_approvals' => ['created_by'],
        'course_assignments' => ['assigned_by', 'course_id', 'user_id'],
        'course_modules' => ['course_id'],
        'course_progress' => ['course_id'],
        'courses' => ['created_by', 'reviewed_by'],
        'daily_goal_settings' => ['updated_by'],
        'deal_dates' => ['deal_id', 'todo_id'],
        'deal_files' => ['organisation_id', 'signature_request_id', 'user_id'],
        'deal_shares' => ['agent_id'],
        'deals' => ['organisation_id'],
        'farm_areas' => ['organisation_id', 'user_id'],
        'farm_opt_outs' => ['organisation_id'],
        'farm_sends' => ['organisation_id'],
        'feature_flags' => ['killed_by'],
        'flashcard_reviews' => ['flashcard_id', 'user_id'],
        'flashcards' => ['quiz_question_id', 'review_item_id'],
        'gateway_settings' => ['updated_by'],
        'held_notifications' => ['user_id'],
        'instructor_questions' => ['answered_by', 'ask_thread_id', 'kb_passage_id', 'lesson_id'],
        'integration_checks' => ['checked_by'],
        'integration_credentials' => ['updated_by'],
        'integration_interests' => ['user_id'],
        'integration_reviews' => ['updated_by'],
        'integration_settings' => ['updated_by'],
        'invitations' => ['accepted_by', 'invited_by', 'team_id'],
        'kb_passages' => ['course_id', 'lesson_media_id'],
        'known_devices' => ['active_organisation_id'],
        'lead_routing_members' => ['user_id'],
        'lesson_media' => ['lesson_id'],
        'lesson_progress' => ['lesson_id'],
        'lesson_renders' => ['lesson_media_id'],
        'lesson_versions' => ['created_by', 'reviewed_by'],
        'lessons' => ['course_id', 'course_module_id'],
        'licences' => ['reviewed_by', 'state_code'],
        'live_classes' => ['course_approval_id', 'report_sent_by'],
        'mentee_notes' => ['agent_id', 'organisation_id'],
        'mentor_assignments' => ['assigned_by', 'organisation_id'],
        'mentor_settings' => ['user_id'],
        'message_attachments' => ['message_id'],
        'message_blocks' => ['blocked_id'],
        'message_reports' => ['conversation_id', 'organisation_id', 'reported_user_id', 'reporter_id', 'resolved_by'],
        'messages' => ['reply_to_id', 'user_id'],
        'model_has_permissions' => ['permission_id'],
        'model_has_roles' => ['role_id'],
        'module_sources' => ['created_by'],
        'oauth_authorizations' => ['user_id'],
        'offline_grants' => ['lesson_id'],
        'open_house_visits' => ['contact_id', 'organisation_id'],
        'open_houses' => ['organisation_id'],
        'orders' => ['price_id', 'product_id', 'sponsor_organisation_id'],
        'organisation_hidden_integrations' => ['hidden_by'],
        'organisations' => ['parent_id'],
        'pass_congrats' => ['user_id'],
        'payout_lines' => ['payout_id'],
        'payouts' => ['connected_account_id'],
        'platform_settings' => ['updated_by'],
        'pod_goals' => ['user_id'],
        'pod_requests' => ['organisation_id', 'user_id'],
        'pods' => ['conversation_id', 'organisation_id'],
        'points_campaigns' => ['created_by'],
        'policy_manuals' => ['uploaded_by'],
        'policy_passages' => ['policy_manual_id'],
        'prices' => ['created_by'],
        'privacy_requests' => ['appeal_decided_by', 'handled_by'],
        'product_splits' => ['payee_user_id'],
        'products' => ['seller_organisation_id'],
        'provider_categories' => ['updated_by'],
        'provider_category_requests' => ['user_id'],
        'provider_licences' => ['reviewed_by'],
        'provider_profiles' => ['organisation_id', 'provider_category_id'],
        'provider_requests' => ['provider_category_id', 'provider_id'],
        'provider_reviews' => ['agent_id', 'moderated_by', 'provider_request_id'],
        'provider_service_areas' => ['provider_profile_id'],
        'push_devices' => ['personal_access_token_id', 'user_id'],
        'push_tickets' => ['push_device_id'],
        'question_disputes' => ['resolved_by', 'user_id'],
        'quiz_attempts' => ['user_id'],
        'quiz_questions' => ['course_id', 'organisation_id', 'review_item_id', 'state_code'],
        'recruiting_invites' => ['agent_id', 'broker_id'],
        'referrals' => ['contact_id', 'organisation_id'],
        'refunds' => ['created_by', 'order_id'],
        'release_reads' => ['user_id'],
        'releases' => ['created_by'],
        'report_shares' => ['user_id'],
        'review_items' => ['lesson_version_id', 'reviewed_by'],
        'role_has_permissions' => ['role_id'],
        'role_plays' => ['skill_assessment_id'],
        'routed_leads' => ['assigned_to'],
        'seat_time_days' => ['course_id'],
        'seat_time_events' => ['lesson_id'],
        'session_bookings' => ['cancelled_by', 'order_id', 'reviewed_by', 'video_session_id'],
        'session_offers' => ['product_30_id', 'product_60_id'],
        'signature_requests' => ['organisation_id', 'user_id'],
        'social_post_targets' => ['connection_id', 'social_post_id'],
        'social_posts' => ['approved_by', 'listing_post_id'],
        'speed_rounds' => ['user_id'],
        'split_sheets' => ['agent_id', 'created_by', 'deal_id', 'organisation_id'],
        'sponsor_code_redemptions' => ['user_id'],
        'sponsor_codes' => ['created_by', 'product_id', 'sponsor_organisation_id'],
        'sponsor_discounts' => ['product_id'],
        'sponsorship_changes' => ['handover_to', 'organisation_id', 'recorded_by', 'user_id'],
        'state_rules' => ['created_by', 'published_by'],
        'state_waitlist' => ['user_id'],
        'study_group_members' => ['user_id'],
        'study_groups' => ['organisation_id', 'owner_id'],
        'study_tasks' => ['lesson_id', 'study_plan_id'],
        'subscriptions' => ['order_id', 'price_id', 'product_id', 'user_id'],
        'support_access_grants' => ['decided_by', 'requested_by'],
        'tenant_domains' => ['added_by'],
        'tenant_signups' => ['broker_verification_id', 'created_organisation_id', 'order_id', 'price_id', 'user_id'],
        'tenant_sso' => ['updated_by'],
        'todos' => ['calendar_event_id'],
        'tool_requests' => ['user_id'],
        'users' => ['current_state', 'invited_by_id'],
        'video_recording_consents' => ['consent_record_id', 'user_id'],
        'video_recordings' => ['requested_by', 'stopped_by', 'video_session_id'],
        'video_session_shares' => ['user_id'],
        'video_sessions' => ['host_id', 'notes_updated_by', 'organisation_id', 'pod_id'],
    ];

    public function up(): void
    {
        foreach (self::FOREIGN_KEYS as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement(sprintf('CREATE INDEX IF NOT EXISTS %s ON %s (%s)', self::name($table, $column), $table, $column));
            }
        }
    }

    public function down(): void
    {
        foreach (self::FOREIGN_KEYS as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement('DROP INDEX IF EXISTS '.self::name($table, $column));
            }
        }
    }

    private static function name(string $table, string $column): string
    {
        $name = "{$table}_{$column}_fk_index";

        // PostgreSQL keeps 63 bytes of a name.
        return strlen($name) <= 63 ? $name : substr($table, 0, 40).'_'.substr(md5($table.$column), 0, 12).'_fk_index';
    }
};
