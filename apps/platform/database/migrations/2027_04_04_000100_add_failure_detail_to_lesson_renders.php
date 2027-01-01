<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What the video vendor said when a render failed, shown in the course studio (S23.24). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_renders', function (Blueprint $table): void {
            $table->string('failure_detail', 300)->nullable()->after('failure');
        });
    }

    public function down(): void
    {
        Schema::table('lesson_renders', function (Blueprint $table): void {
            $table->dropColumn('failure_detail');
        });
    }
};
