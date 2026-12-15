<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Times in the person's own zone (S23.5, B090): until they pick a time zone
 * themselves, REOS follows the zone their browser is in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_settings', function (Blueprint $table): void {
            $table->boolean('timezone_chosen')->default(false)->after('timezone');
        });
    }

    public function down(): void
    {
        Schema::table('notification_settings', function (Blueprint $table): void {
            $table->dropColumn('timezone_chosen');
        });
    }
};
