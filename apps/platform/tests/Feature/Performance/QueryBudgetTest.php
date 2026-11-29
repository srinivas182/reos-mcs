<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

/*
 * A query budget for every API read (A19.1, ADR 0096). Each demo persona
 * calls every GET endpoint that takes no parameters, on the demo data.
 * Each call must answer without a server error, stay under 150 queries,
 * and run no single SELECT more than 10 times: the shape of an N+1 that
 * grows with the data and breaks p95 at load. The credential vault once
 * ran the same query 320 times on one screen.
 */

const QUERY_BUDGET = 150;

const REPEAT_BUDGET = 10;

it('keeps every API read within its query budget, for every role', function () {
    $this->seed();
    // The scheduler heartbeat answers 503 until a health check has run (B19.3).
    DB::table('health_checks')->insert(['checked_at' => now(), 'ok' => true, 'parts' => '{}']);
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(static fn ($r): bool => in_array('GET', $r->methods(), true) && str_starts_with($r->uri(), 'api/v1/') && ! str_contains($r->uri(), '{'))
        ->map(static fn ($r): string => '/'.$r->uri())->values();
    $over = [];

    foreach (User::query()->where('email', 'like', '%@demo.reos.test')->orderBy('id')->get() as $user) {
        foreach ($routes as $uri) {
            $queries = [];
            DB::listen(static function (QueryExecuted $q) use (&$queries): void {
                $queries[] = (string) preg_replace('/\d+/', '?', $q->sql);
            });
            app('auth')->forgetGuards();
            $status = $this->actingAs($user, 'sanctum')->getJson($uri)->status();
            app('events')->forget(QueryExecuted::class);

            $selects = array_count_values(array_filter($queries, static fn (string $sql): bool => str_starts_with(strtolower($sql), 'select')));
            $worst = $selects === [] ? 0 : max($selects);

            if ($status >= 500 || count($queries) > QUERY_BUDGET || $worst > REPEAT_BUDGET) {
                arsort($selects);
                $over[] = sprintf('%s %s → %d, %d queries, worst repeated %d× (%s)', $user->email, $uri, $status, count($queries), $worst, substr((string) array_key_first($selects), 0, 120));
            }
        }
    }

    expect($over)->toBe([]);
});
