<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Feature flag descriptions are shown to super admins: no sprint codes
 * such as "(B15.2)" in them (S23.13, B317). Rows already made keep the
 * text they were made with, so it's tidied here.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('feature_flags')->get(['id', 'description']) as $row) {
            $text = is_string($row->description) ? (string) preg_replace('/\s*\([A-Z]\d+(\.\d+[a-z]?)?\)(?=\.?$)/', '', $row->description) : null;

            if ($text !== null && $text !== $row->description) {
                DB::table('feature_flags')->where('id', $row->id)->update(['description' => $text]);
            }
        }
    }

    public function down(): void
    {
        // The old codes were never meant to be shown; nothing to put back.
    }
};
