<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sandboxed accounts (A20.1, ADR 0101): the App Store and Google Play review
 * accounts live on production in their own organisations. A sandboxed person
 * reaches only other sandboxed people, and real people never see them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('sandbox')->default(false);
        });

        Schema::table('organisations', function (Blueprint $table) {
            $table->boolean('sandbox')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('sandbox');
        });

        Schema::table('organisations', function (Blueprint $table) {
            $table->dropColumn('sandbox');
        });
    }
};
