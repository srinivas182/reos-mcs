<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Backup runs (B19.3, ADR 0099): every database or file backup, and every
 * restore drill, records how it went, so a backup that stopped is an alert
 * and the last drill's recovery time is on record. Platform-level data, so
 * no tenant and no RLS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_runs', function (Blueprint $table) {
            $table->id();
            // database, files or drill.
            $table->string('kind', 12);
            $table->boolean('ok');
            $table->timestamp('started_at');
            $table->timestamp('finished_at');
            $table->unsignedBigInteger('size_bytes')->nullable();
            // Where the copy is (an S3 key, a snapshot id); never a credential.
            $table->string('location', 300)->nullable();
            // A drill's recovery time and data loss in seconds, tables checked, problems found.
            $table->json('detail')->nullable();
            $table->timestamps();

            $table->index(['kind', 'ok', 'finished_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_runs');
    }
};
