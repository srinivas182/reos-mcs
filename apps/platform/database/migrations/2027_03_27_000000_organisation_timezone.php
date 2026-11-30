<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Time zones beyond Texas Central (A21.3, ADR 0107): a brokerage's own time
 * zone for its working hours, lead routing and morning brief. Empty means
 * Central, as before. Expand only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $table): void {
            $table->string('timezone', 40)->nullable()->after('states');
        });
    }

    public function down(): void
    {
        Schema::table('organisations', function (Blueprint $table): void {
            $table->dropColumn('timezone');
        });
    }
};
