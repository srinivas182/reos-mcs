<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * School admin (A18.2, ADR 0090): TREC's status per batch, a corrected
 * licence number for a rejected completion, and the school's settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ce_reports', function (Blueprint $table): void {
            // accepted, partly_rejected or rejected, from TREC's answer
            $table->string('trec_status', 16)->nullable()->after('reference');
            $table->timestamp('trec_checked_at')->nullable()->after('trec_status');
        });

        Schema::table('ce_completions', function (Blueprint $table): void {
            // The licence number the school corrected after TREC rejected it.
            $table->string('licence_fix', 30)->nullable();
            $table->timestamp('fix_requested_at')->nullable();
        });

        Schema::table('organisations', function (Blueprint $table): void {
            $table->json('school_settings')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('organisations', fn (Blueprint $table) => $table->dropColumn('school_settings'));
        Schema::table('ce_completions', fn (Blueprint $table) => $table->dropColumn(['licence_fix', 'fix_requested_at']));
        Schema::table('ce_reports', fn (Blueprint $table) => $table->dropColumn(['trec_status', 'trec_checked_at']));
    }
};
