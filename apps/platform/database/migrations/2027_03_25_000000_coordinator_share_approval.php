<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Coordinator requests in the approvals queue (A21.1, ADR 0105): a share can
 * wait for the broker (status "pending"), who approves it or sends it back
 * with a note ("declined"). Expand only: nothing existing changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deal_shares', function (Blueprint $table): void {
            $table->foreignId('decided_by')->nullable()->after('end_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable()->after('decided_by');
            $table->string('decision_note', 500)->nullable()->after('decided_at');
            // Every foreign key is indexed (A19.1, reos:db:index-check).
            $table->index('decided_by');
        });

        // "coordinator" is the queue's fourth kind, and longer than the others.
        Schema::table('approval_fallbacks', function (Blueprint $table): void {
            $table->string('kind', 16)->change();
        });
    }

    public function down(): void
    {
        // approval_fallbacks.kind stays at 16: narrowing it could cut existing rows.
        Schema::table('deal_shares', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['decided_at', 'decision_note']);
        });
    }
};
