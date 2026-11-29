<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ClientPortal;
use App\Models\ContractReview;
use App\Models\Invitation;
use App\Models\OfflineGrant;
use App\Models\TenantSso;
use App\Tenancy\Tenancy;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * After rotating APP_KEY (A19.2a, ADR 0097; runbook: secrets rotation):
 * re-encrypts everything encrypted with the app key, so the old key can
 * leave APP_PREVIOUS_KEYS. Reading accepts the current and previous keys;
 * writing always uses the current one. Integration keys and connection
 * tokens use the credentials key instead (`reos:credentials:rekey`).
 */
#[Signature('reos:secrets:reencrypt')]
#[Description('Re-encrypt data encrypted with the app key, after rotating APP_KEY (A19.2a)')]
final class SecretsReencrypt extends Command
{
    /** Models and their encrypted attributes. */
    private const MODELS = [
        Invitation::class => ['secret'],
        OfflineGrant::class => ['key'],
        ClientPortal::class => ['token'],
        TenantSso::class => ['client_secret'],
        ContractReview::class => ['page_text'],
    ];

    public function handle(Tenancy $tenancy): int
    {
        $failed = 0;

        $tenancy->asPlatform(function () use (&$failed): void {
            foreach (self::MODELS as $class => $attributes) {
                $count = 0;
                $class::query()->chunkById(200, function ($rows) use ($attributes, &$count, &$failed): void {
                    foreach ($rows as $row) {
                        /** @var Model $row */
                        try {
                            $changes = [];
                            foreach ($attributes as $attribute) {
                                $raw = $row->getRawOriginal($attribute);
                                // Decrypts with whichever key fits; encrypts with the current one. Eloquent's
                                // dirty check compares decrypted values, so the row is written directly.
                                if (is_string($raw) && $raw !== '') {
                                    $changes[$attribute] = Crypt::encryptString(Crypt::decryptString($raw));
                                }
                            }
                            if ($changes !== []) {
                                DB::table($row->getTable())->where($row->getKeyName(), $row->getKey())->update($changes);
                            }
                            $count++;
                        } catch (Throwable) {
                            $failed++;
                        }
                    }
                });
                $this->line(class_basename($class).": {$count}");
            }

            // Two-step secrets and recovery codes (Fortify encrypts them with the app key).
            $users = 0;
            DB::table('users')->whereNotNull('two_factor_secret')->orderBy('id')->chunkById(200, function ($rows) use (&$users, &$failed): void {
                foreach ($rows as $row) {
                    try {
                        $secret = is_string($row->two_factor_secret ?? null) ? Crypt::encryptString(Crypt::decryptString($row->two_factor_secret)) : null;
                        $codes = is_string($row->two_factor_recovery_codes ?? null) ? Crypt::encryptString(Crypt::decryptString($row->two_factor_recovery_codes)) : null;
                        DB::table('users')->where('id', $row->id)->update(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => $codes]);
                        $users++;
                    } catch (Throwable) {
                        $failed++;
                    }
                }
            });
            $this->line("Two-step secrets: {$users}");
        });

        if ($failed > 0) {
            $this->error("{$failed} values couldn't be decrypted with the current or previous keys. Keep the old key in APP_PREVIOUS_KEYS and check them.");

            return self::FAILURE;
        }

        $this->info('Done. The old key can leave APP_PREVIOUS_KEYS.');

        return self::SUCCESS;
    }
}
