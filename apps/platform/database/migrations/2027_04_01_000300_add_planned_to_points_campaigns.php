<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A campaign ended early keeps what was planned (S23.4, B060): its card
 * shows the planned dates and budget beside what was given.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('points_campaigns', function (Blueprint $table): void {
            $table->date('planned_ends_on')->nullable()->after('ends_on');
            $table->unsignedInteger('planned_budget')->nullable()->after('budget');
        });
    }

    public function down(): void
    {
        Schema::table('points_campaigns', function (Blueprint $table): void {
            $table->dropColumn(['planned_ends_on', 'planned_budget']);
        });
    }
};
