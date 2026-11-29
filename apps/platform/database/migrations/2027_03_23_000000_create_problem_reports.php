<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Problem reports (B19.4, ADR 0100): what a person sent from "Report a
 * problem" on the web or phone, with where they were, and REOS's triage of
 * it on the beta fix list.
 *
 * REOS's own support data, read by REOS's staff across tenants and by no
 * tenant, so it has no organisation_id and no RLS; the organisation the
 * person was in is part of `context`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // broken, hard (hard to use) or idea.
            $table->string('kind', 10);
            $table->text('body');
            // Where it happened: surface, page or screen, role, organisation, app version, device, language, text size, recent errors.
            $table->json('context');
            $table->string('screenshot_path', 300)->nullable();
            // Triage. Severity: blocker, major or minor.
            $table->string('severity', 10)->nullable();
            // new, triaged, fixing, fixed, wont_fix or duplicate.
            $table->string('status', 10)->default('new');
            $table->boolean('ease_of_use')->default(false);
            $table->foreignId('duplicate_of_id')->nullable()->constrained('problem_reports')->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('issue_url', 300)->nullable();
            $table->string('triage_note', 1000)->nullable();
            $table->timestamp('triaged_at')->nullable();
            $table->timestamp('fixed_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('duplicate_of_id');
            $table->index('assignee_id');
            $table->index(['status', 'severity']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_reports');
    }
};
