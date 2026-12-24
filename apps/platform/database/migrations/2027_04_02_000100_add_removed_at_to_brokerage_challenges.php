<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A broker can remove a challenge (S23.16): it leaves every list at once,
 * and Undo brings it back with its entries.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brokerage_challenges', function (Blueprint $table): void {
            $table->timestamp('removed_at')->nullable()->after('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('brokerage_challenges', function (Blueprint $table): void {
            $table->dropColumn('removed_at');
        });
    }
};
