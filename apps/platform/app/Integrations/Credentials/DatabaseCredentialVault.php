<?php

declare(strict_types=1);

namespace App\Integrations\Credentials;

use App\Integrations\CredentialEnvironment;
use App\Models\IntegrationCredential;
use App\Models\User;
use Carbon\CarbonInterface;
use JsonException;
use RuntimeException;

/**
 * Keeps integration keys in the `integration_credentials` table, encrypted as
 * one JSON payload per integration and environment.
 *
 * Scoped to one request or job (A19.1): the rows are read once, on first
 * use, instead of once per integration (the catalogue and social screens
 * asked up to 320 times). Payloads stay encrypted in memory and are
 * decrypted only when asked for; any write drops the copy.
 */
final class DatabaseCredentialVault implements CredentialVault
{
    /** @var array<string, IntegrationCredential>|null */
    private ?array $rows = null;

    public function __construct(private readonly CredentialCipher $cipher) {}

    public function get(string $integrationId, CredentialEnvironment $environment): array
    {
        $record = $this->rows()[$integrationId.'|'.$environment->value] ?? null;

        if ($record === null) {
            return [];
        }

        try {
            $values = json_decode($this->cipher->decrypt($record->payload), true, 4, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("Saved keys for {$integrationId} are unreadable.", 0, $exception);
        }

        return is_array($values)
            ? array_filter($values, static fn (mixed $value, mixed $key): bool => is_string($key) && is_string($value), ARRAY_FILTER_USE_BOTH)
            : [];
    }

    public function put(string $integrationId, CredentialEnvironment $environment, array $values, ?User $actor): void
    {
        IntegrationCredential::query()->updateOrCreate(
            ['integration_id' => $integrationId, 'environment' => $environment],
            [
                'payload' => $this->cipher->encrypt(json_encode($values, JSON_THROW_ON_ERROR)),
                'updated_by' => $actor?->id,
            ],
        );
        $this->rows = null;
    }

    public function updatedAt(string $integrationId, CredentialEnvironment $environment): ?CarbonInterface
    {
        return ($this->rows()[$integrationId.'|'.$environment->value] ?? null)?->updated_at;
    }

    public function forget(string $integrationId, CredentialEnvironment $environment): void
    {
        IntegrationCredential::query()
            ->where('integration_id', $integrationId)
            ->where('environment', $environment)
            ->delete();
        $this->rows = null;
    }

    public function saved(): array
    {
        $saved = [];

        foreach ($this->rows() as $record) {
            $saved[$record->integration_id][] = $record->environment;
        }

        return $saved;
    }

    /**
     * Re-encrypts every saved payload with the current key (after rotation).
     *
     * @return int how many payloads were re-encrypted
     */
    public function reencrypt(): int
    {
        $count = 0;

        IntegrationCredential::query()->lazyById()->each(function (IntegrationCredential $record) use (&$count): void {
            $record->payload = $this->cipher->encrypt($this->cipher->decrypt($record->payload));
            $record->save();
            $count++;
        });
        $this->rows = null;

        return $count;
    }

    /** @return array<string, IntegrationCredential> Every saved payload, by "integration|environment". */
    private function rows(): array
    {
        if ($this->rows === null) {
            $this->rows = [];

            foreach (IntegrationCredential::query()->get() as $record) {
                $this->rows[$record->integration_id.'|'.$record->environment->value] = $record;
            }
        }

        return $this->rows;
    }
}
