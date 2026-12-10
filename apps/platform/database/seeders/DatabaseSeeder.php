<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Site\SitePages;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Reference data (roles, Texas licence rules, course catalogue) is added
     * here from Sprint 2. Demo logins are seeded only outside production.
     */
    public function run(SitePages $site): void
    {
        // The website's default pages (S22), in every environment.
        $site->installDefaults();

        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
