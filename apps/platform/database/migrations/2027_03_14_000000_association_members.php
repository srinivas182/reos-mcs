<?php

declare(strict_types=1);

use App\Tenancy\RowLevelSecurity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Association members (A18.1a, ADR 0088): the association's member records,
 * synced nightly from its membership system (NRDS), and each sync's
 * result. A record links to a REOS account by NRDS number, then verified
 * email, and gives member access while it's active.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('association_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->string('nrds_id', 20);
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('email', 190)->nullable();
            // realtor, realtor_associate, affiliate or broker
            $table->string('member_type', 20);
            // active, suspended or dropped
            $table->string('status', 12);
            $table->string('local_association', 120)->nullable();
            $table->string('office_name', 160)->nullable();
            $table->string('licence_number', 30)->nullable();
            $table->date('joined_on')->nullable();
            $table->date('paid_through')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('linked_at')->nullable();
            $table->timestamp('synced_at');
            $table->timestamp('dropped_at')->nullable();
            $table->timestamps();
            $table->unique(['organisation_id', 'nrds_id']);
            $table->index(['organisation_id', 'status']);
            $table->index(['organisation_id', 'email']);
            $table->index('user_id');
        });

        Schema::create('association_member_syncs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            // simulator, csv or api
            $table->string('source', 12);
            // done or failed
            $table->string('status', 10);
            $table->unsignedInteger('added')->default(0);
            $table->unsignedInteger('updated')->default(0);
            $table->unsignedInteger('dropped')->default(0);
            $table->unsignedInteger('linked')->default(0);
            $table->text('error')->nullable();
            $table->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['organisation_id', 'started_at']);
        });

        RowLevelSecurity::protect('association_members');
        RowLevelSecurity::protect('association_member_syncs');
    }

    public function down(): void
    {
        Schema::dropIfExists('association_member_syncs');
        Schema::dropIfExists('association_members');
    }
};
