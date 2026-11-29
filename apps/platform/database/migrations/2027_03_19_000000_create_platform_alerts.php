<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform alerts (B18.2, ADR 0094): one row per problem while it lasts. A
 * service failing twice in a row, a queue backlog, a high error rate or a
 * paused tool opens one and tells the super admins; it closes itself when
 * the problem clears. Platform-level data, so no tenant and no RLS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_alerts', function (Blueprint $table) {
            $table->id();
            // service, queue, errors or integration.
            $table->string('kind', 12);
            // database, default, skyslope, ...
            $table->string('subject', 60);
            $table->string('detail', 300)->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['kind', 'subject', 'resolved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_alerts');
    }
};
