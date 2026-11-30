<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Coordinators outside REOS (A21.2, ADR 0106): a share can go to an email
 * address instead of an account. The coordinator opens that one file from a
 * one-time link; only the link's hash is kept. Expand only: coordinator_id
 * becomes optional, nothing existing changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deal_shares', function (Blueprint $table): void {
            $table->foreignId('coordinator_id')->nullable()->change();
            $table->string('guest_name', 120)->nullable()->after('coordinator_id');
            $table->string('guest_email')->nullable()->after('guest_name');
            $table->string('guest_locale', 2)->nullable()->after('guest_email');
            $table->string('guest_token_hash', 64)->nullable()->unique()->after('guest_locale');
            $table->timestamp('guest_token_expires_at')->nullable()->after('guest_token_hash');
            $table->timestamp('guest_link_sent_at')->nullable()->after('guest_token_expires_at');
            $table->timestamp('guest_opened_at')->nullable()->after('guest_link_sent_at');
            $table->index(['guest_email', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('deal_shares', function (Blueprint $table): void {
            $table->dropIndex(['guest_email', 'status']);
            $table->dropUnique(['guest_token_hash']);
            $table->dropColumn(['guest_name', 'guest_email', 'guest_locale', 'guest_token_hash', 'guest_token_expires_at', 'guest_link_sent_at', 'guest_opened_at']);
        });
    }
};
