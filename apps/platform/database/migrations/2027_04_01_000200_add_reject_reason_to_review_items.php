<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Why a reviewer rejected a generated question or flashcard (S23.4, B069). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('review_items', function (Blueprint $table): void {
            $table->string('reject_reason', 500)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('review_items', function (Blueprint $table): void {
            $table->dropColumn('reject_reason');
        });
    }
};
