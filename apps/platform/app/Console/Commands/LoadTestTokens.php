<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Sign-in tokens for load tests (A19.1, ADR 0096): one per demo persona,
 * written to a file k6 reads (`load/k6/tokens.json`, never committed).
 * Refused in production; staging needs REOS_LOAD_TESTING=true. Tokens are
 * named `load-test` and `--forget` removes them.
 */
#[Signature('reos:load:tokens {--out= : Where to write the file} {--forget : Remove every load-test token instead}')]
#[Description('Mint load-test tokens for the demo personas (A19.1)')]
final class LoadTestTokens extends Command
{
    public function handle(): int
    {
        if (app()->isProduction() || (app()->environment('staging') && config('reos.load_testing') !== true)) {
            $this->error('Load-test tokens are refused here.');

            return self::FAILURE;
        }

        $users = User::query()->where('email', 'like', '%@demo.reos.test')->orderBy('id')->get();

        if ($this->option('forget') === true) {
            foreach ($users as $user) {
                $user->tokens()->where('name', 'load-test')->delete();
            }
            $this->info('Load-test tokens removed.');

            return self::SUCCESS;
        }

        if ($users->isEmpty()) {
            $this->error('No demo personas: run the demo seeder first.');

            return self::FAILURE;
        }

        $tokens = [];

        foreach ($users as $user) {
            $tokens[] = ['email' => $user->email, 'token' => $user->createToken('load-test')->plainTextToken];
        }

        $out = $this->option('out');
        $path = is_string($out) && $out !== '' ? $out : base_path('../../load/k6/tokens.json');
        file_put_contents($path, json_encode($tokens, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $this->info(count($tokens).' tokens written to '.$path);

        return self::SUCCESS;
    }
}
