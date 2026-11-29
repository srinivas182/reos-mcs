<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Integration certification (B18.3, ADR 0095).
 *
 * - `certification_runs`: one run of an integration's suite at a level
 *   (simulator, sandbox or live), every step's result and the evidence.
 * - `integration_reviews`: the partner's app review or contract, tracked
 *   to approval.
 *
 * Platform data: no tenant, no RLS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certification_runs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('integration_id', 60);
            // simulator, sandbox or live.
            $table->string('level', 10);
            // passed or failed.
            $table->string('status', 8);
            // [{step, outcome: passed|failed|skipped, ms, detail}]
            $table->json('steps');
            // App version, driver class, connection used, counts.
            $table->json('evidence');
            $table->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['integration_id', 'level', 'created_at']);
        });

        Schema::create('integration_reviews', function (Blueprint $table) {
            $table->string('integration_id', 60)->primary();
            // not_needed, not_started, submitted, in_review, changes_requested or approved.
            $table->string('status', 20);
            $table->string('reference', 120)->nullable();
            $table->date('submitted_on')->nullable();
            $table->date('decided_on')->nullable();
            $table->string('notes', 1000)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_reviews');
        Schema::dropIfExists('certification_runs');
    }
};
