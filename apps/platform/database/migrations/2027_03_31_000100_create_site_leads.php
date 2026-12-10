<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contact and demo requests from realpod.app/contact (S22). Super admins
 * are told about each one and work them in the website's requests inbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_leads', function (Blueprint $table): void {
            $table->id();
            // demo, question or partner.
            $table->string('topic', 20);
            $table->string('name', 120);
            $table->string('email', 254);
            $table->string('phone', 40)->nullable();
            $table->string('organisation', 160)->nullable();
            // Which audience they said they are (candidates, agents, brokerages …).
            $table->string('audience', 40)->nullable();
            $table->text('message');
            $table->string('locale', 5)->default('en');
            // new, replied or closed.
            $table->string('status', 20)->default('new')->index();
            $table->text('note')->nullable();
            $table->foreignId('handled_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_leads');
    }
};
