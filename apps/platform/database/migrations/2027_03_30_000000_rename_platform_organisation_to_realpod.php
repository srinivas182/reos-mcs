<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The product is RealPod (ADR 0112): the platform's own organisation, made
 * as "REOS platform" in 2026_11_23, takes the new name. Data only.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('organisations')->where('type', 'platform')->where('name', 'REOS platform')->update(['name' => 'RealPod platform', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('organisations')->where('type', 'platform')->where('name', 'RealPod platform')->update(['name' => 'REOS platform', 'updated_at' => now()]);
    }
};
