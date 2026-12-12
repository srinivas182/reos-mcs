<?php

declare(strict_types=1);

namespace App\Content\Avatars;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * HeyGen (A7.3, v3 API since S23.2a): POST /v3/videos with the avatar look,
 * then GET /v3/videos/{id} until it's completed. An instructor's digital twin
 * speaks in the voice cloned from their footage, so no voice id is sent for
 * it; the stock presenter uses the voice set per language in Settings ›
 * Integrations. The engine (for example avatar_v) is optional: empty lets
 * HeyGen choose, and a look must list the engine it's asked for.
 */
final readonly class HeyGenVideo implements AvatarVideo
{
    private const BASE = 'https://api.heygen.com';

    /** @param  array<string, string>  $keys */
    public function __construct(private array $keys) {}

    public function vendor(): string
    {
        return 'heygen';
    }

    public function simulated(): bool
    {
        return false;
    }

    public function stockAvatar(): string
    {
        return $this->keys['stock_avatar_id'] ?? '';
    }

    public function start(string $avatar, string $language, string $script, string $title, string $reference): string
    {
        $stock = $avatar !== '' && $avatar === $this->stockAvatar();
        $voice = $stock ? ($this->keys['voice_id_'.$language] ?? '') : '';
        $engine = trim($this->keys['engine'] ?? '');

        if ($avatar === '' || ($stock && $voice === '')) {
            throw new RuntimeException('HeyGen needs an avatar id'.($stock ? ' and a voice id for '.$language : '').'.');
        }

        $id = $this->http()->post(self::BASE.'/v3/videos', array_filter([
            'type' => 'avatar',
            'avatar_id' => $avatar,
            'script' => $script,
            'voice_id' => $voice !== '' ? $voice : null,
            'title' => mb_substr($title, 0, 100),
            'callback_id' => $reference,
            'resolution' => '1080p',
            'aspect_ratio' => '16:9',
            'background' => ['type' => 'color', 'value' => '#F6F3EE'],
            'engine' => $engine !== '' ? ['type' => $engine] : null,
        ], static fn (mixed $value): bool => $value !== null))->throw()->json('data.video_id');

        return is_string($id) && $id !== '' ? $id : throw new RuntimeException('HeyGen returned no video id.');
    }

    public function check(string $id): array
    {
        $data = $this->http()->get(self::BASE.'/v3/videos/'.rawurlencode($id))->throw()->json('data');
        $data = is_array($data) ? $data : [];
        $status = $data['status'] ?? null;
        $duration = $data['duration'] ?? null;
        $error = $data['failure_message'] ?? null;

        return [
            'status' => match ($status) {
                'completed' => 'ready',
                'failed', 'cancelled' => 'failed',
                default => 'rendering',
            },
            'url' => is_string($data['video_url'] ?? null) ? $data['video_url'] : null,
            'seconds' => is_numeric($duration) ? (int) ceil((float) $duration) : null,
            'error' => is_string($error) ? mb_substr($error, 0, 200) : null,
        ];
    }

    public function delete(string $id): void
    {
        $this->http()->delete(self::BASE.'/v3/videos/'.rawurlencode($id))->throw();
    }

    private function http(): PendingRequest
    {
        return Http::withHeaders(['x-api-key' => $this->keys['api_key'] ?? '', 'Accept' => 'application/json'])->timeout(30)->connectTimeout(5)->retry(2, 500, throw: false);
    }
}
