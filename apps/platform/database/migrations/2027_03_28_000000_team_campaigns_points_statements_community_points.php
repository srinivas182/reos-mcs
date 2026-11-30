<?php

declare(strict_types=1);

use App\Tenancy\RowLevelSecurity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Rewards (B21.5, ADR 0109). Expand only: nothing existing changes.
 *
 * - `points_campaigns.team_id`: a campaign for one team (null: the whole
 *   brokerage). The brokerage still funds it.
 * - `points_statements`: the brokerage's monthly points statement, what its
 *   campaigns gave and what its agents spent with its mentors, closed on the
 *   1st and settled when the brokerage pays.
 * - `community_points`: points members earn inside a community, for its
 *   leaderboard. They're never money and never redeemable (RESPA §8).
 * - `community_members.on_leaderboard`: a member can leave the leaderboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('points_campaigns', function (Blueprint $table): void {
            $table->foreignId('team_id')->nullable()->after('organisation_id')->constrained('organisations')->nullOnDelete();
            $table->index('team_id');
        });

        Schema::create('points_statements', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            // The first day of the month it covers.
            $table->date('month');
            $table->integer('campaign_points')->default(0);
            $table->integer('session_points')->default(0);
            $table->integer('total_points')->default(0);
            // The lines as they were when the month closed.
            $table->json('lines');
            // due or paid
            $table->string('status', 8)->default('due');
            $table->timestamp('closed_at');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payment_note', 200)->nullable();
            $table->timestamps();
            $table->unique(['organisation_id', 'month']);
            $table->index('paid_by');
        });
        RowLevelSecurity::protect('points_statements');

        Schema::create('community_points', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // post or attended
            $table->string('reason', 12);
            $table->integer('points');
            // What earned them, once (such as post:12 or session:4).
            $table->string('reference', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['community_id', 'reference']);
            $table->index(['community_id', 'created_at']);
            $table->index('user_id');
        });

        Schema::table('community_members', function (Blueprint $table): void {
            $table->boolean('on_leaderboard')->default(true)->after('via');
        });
    }

    public function down(): void
    {
        Schema::table('community_members', function (Blueprint $table): void {
            $table->dropColumn('on_leaderboard');
        });
        Schema::dropIfExists('community_points');
        RowLevelSecurity::release('points_statements');
        Schema::dropIfExists('points_statements');
        Schema::table('points_campaigns', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('team_id');
        });
    }
};
