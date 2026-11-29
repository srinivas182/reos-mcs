<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moderation and TDPSA appeals (B18.1a, ADR 0092).
 *
 * - `provider_reviews`: a provider reports a review; REOS keeps or removes it.
 * - `agent_feedback`: an agent's report is decided by REOS the same way.
 * - `privacy_requests`: a declined request can be appealed; REOS answers
 *   in writing within 60 days (Tex. Bus. & Com. Code §541.053).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_reviews', function (Blueprint $table) {
            $table->timestamp('reported_at')->nullable();
            $table->string('report_reason', 300)->nullable();
            $this->moderation($table);
            $table->index(['reported_at', 'moderation']);
        });

        Schema::table('agent_feedback', function (Blueprint $table) {
            $this->moderation($table);
            $table->index(['reported_at', 'moderation']);
        });

        Schema::table('privacy_requests', function (Blueprint $table) {
            $table->timestamp('appealed_at')->nullable();
            $table->string('appeal_reason', 2000)->nullable();
            $table->timestamp('appeal_due_at')->nullable();
            // open, upheld (the decline stands) or reversed (REOS acts on the request).
            $table->string('appeal_status', 10)->nullable();
            $table->string('appeal_response', 2000)->nullable();
            $table->timestamp('appeal_decided_at')->nullable();
            $table->foreignId('appeal_decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['appeal_status', 'appeal_due_at']);
        });
    }

    public function down(): void
    {
        Schema::table('privacy_requests', function (Blueprint $table) {
            $table->dropIndex(['appeal_status', 'appeal_due_at']);
            $table->dropConstrainedForeignId('appeal_decided_by');
            $table->dropColumn(['appealed_at', 'appeal_reason', 'appeal_due_at', 'appeal_status', 'appeal_response', 'appeal_decided_at']);
        });

        Schema::table('agent_feedback', function (Blueprint $table) {
            $table->dropIndex(['reported_at', 'moderation']);
            $table->dropConstrainedForeignId('moderated_by');
            $table->dropColumn(['moderation', 'moderated_at', 'moderation_note']);
        });

        Schema::table('provider_reviews', function (Blueprint $table) {
            $table->dropIndex(['reported_at', 'moderation']);
            $table->dropConstrainedForeignId('moderated_by');
            $table->dropColumn(['reported_at', 'report_reason', 'moderation', 'moderated_at', 'moderation_note']);
        });
    }

    private function moderation(Blueprint $table): void
    {
        // kept (the report is turned down) or removed (hidden from everyone but the author).
        $table->string('moderation', 8)->nullable();
        $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamp('moderated_at')->nullable();
        $table->string('moderation_note', 500)->nullable();
    }
};
