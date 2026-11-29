<?php

declare(strict_types=1);

use App\Tenancy\RowLevelSecurity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Association events with CE, and programs (A18.1b, ADR 0089). Members
 * register and enrol across tenants, so every row carries the association
 * (RLS) and members' reads go through App\Associations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('association_events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('about')->nullable();
            // online or in_person
            $table->string('format', 10);
            $table->timestamp('starts_at');
            $table->unsignedSmallInteger('minutes');
            $table->string('place', 200)->nullable();
            $table->string('join_url', 500)->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            // CE: the approved course number, its hours and (for a mandatory course) its code; null: not for CE.
            $table->string('ce_course_number', 40)->nullable();
            $table->decimal('ce_hours', 4, 1)->nullable();
            $table->string('ce_course_code', 40)->nullable();
            // scheduled, done or cancelled
            $table->string('status', 10)->default('scheduled');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organisation_id', 'starts_at']);
        });

        Schema::create('association_event_registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('association_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // going or cancelled
            $table->string('status', 10);
            $table->timestamp('attended_at')->nullable();
            $table->foreignId('ce_completion_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['association_event_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('association_programs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('about')->nullable();
            // all, new_agents or brokers
            $table->string('audience', 12)->default('all');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            // open or closed
            $table->string('status', 8)->default('open');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('association_program_enrolments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('association_program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // enrolled, completed or left
            $table->string('status', 10);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['association_program_id', 'user_id']);
            $table->index('user_id');
        });

        foreach (['association_events', 'association_event_registrations', 'association_programs', 'association_program_enrolments'] as $t) {
            RowLevelSecurity::protect($t);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('association_program_enrolments');
        Schema::dropIfExists('association_programs');
        Schema::dropIfExists('association_event_registrations');
        Schema::dropIfExists('association_events');
    }
};
