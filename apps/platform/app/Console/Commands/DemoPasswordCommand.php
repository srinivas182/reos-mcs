<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Tenancy\Tenancy;
use Database\Seeders\Demo\Persona;
use Database\Seeders\Demo\Personas;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Sets a new password on every demo account (the personas, P7.0) without
 * wiping the server. It asks for the password twice and never echoes it,
 * so it stays out of shell history and logs. `--from-env` uses
 * REOS_DEMO_PASSWORD instead (for scripts).
 */
#[Signature('reos:demo:password {--from-env : Use REOS_DEMO_PASSWORD from the environment instead of asking}')]
#[Description('Set a new password on every demo account')]
final class DemoPasswordCommand extends Command
{
    public function handle(Tenancy $tenancy, AuditLogger $audit): int
    {
        if ($this->option('from-env')) {
            $password = config()->string('reos.demo_password');
        } else {
            $first = $this->secret('New password for the demo accounts');
            $again = $this->secret('Type it again');
            $password = is_string($first) ? $first : '';
            if ($password !== (is_string($again) ? $again : '')) {
                $this->error('The two passwords are different. Nothing changed.');

                return self::FAILURE;
            }
        }

        $check = Validator::make(['password' => $password], ['password' => ['required', Password::min(12)]]);
        if ($check->fails()) {
            $this->error((string) $check->errors()->first('password'));

            return self::FAILURE;
        }

        $emails = array_map(static fn (Persona $persona): string => $persona->email, Personas::all());
        $hash = Hash::make($password);
        $count = $tenancy->asPlatform(static fn (): int => User::query()->whereIn('email', $emails)->update(['password' => $hash, 'remember_token' => null]));

        $audit->record('demo.passwords_changed', 'user', 'demo', ['accounts' => $count]);
        $this->info("Updated {$count} demo accounts. Sign in with the new password.");
        if (! $this->option('from-env')) {
            $this->line('A full reset (reset.sh) uses REOS_DEMO_PASSWORD from deploy/preview/.env, so update that too if you reset later.');
        }

        return self::SUCCESS;
    }
}
