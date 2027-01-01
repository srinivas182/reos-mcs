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

    /**
     * @param  array<string, string>  $keys
     * @param  array<string, array{intro: string, outro: string}>  $brand  RealPod's title and closing cards per language (S23.19), public URLs
     */
    public function __construct(private array $keys, private array $brand = []) {}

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

    public function courseLeadAvatar(): string
    {
        return $this->keys['course_lead_avatar_id'] ?? '';
    }

    public function start(string $avatar, string $language, string $script, string $title, string $reference): string
    {
        $stock = $avatar !== '' && $avatar === $this->stockAvatar();
        // The stock presenter needs a voice. The course lead's twin uses her cloned voice when it's set (S23.24);
        // a school instructor's twin speaks in the voice HeyGen cloned from their footage.
        $voice = match (true) {
            $stock => trim($this->keys['voice_id_'.$language] ?? ''),
            $avatar === $this->courseLeadAvatar() => trim($this->keys['course_lead_voice_id'] ?? ''),
            default => '',
        };
        $engine = trim($this->keys['engine'] ?? '');

        if ($avatar === '' || ($stock && $voice === '')) {
            throw new RuntimeException('HeyGen needs an avatar id'.($stock ? ' and a voice id for '.$language : '').'.');
        }

        $cards = $this->brand[$language] ?? null;

        // A digital twin keeps its own filmed background; the stock presenter stands on RealPod's paper colour.
        $background = $stock ? ['type' => 'color', 'value' => '#F6F3EE'] : null;
        $plain = array_filter([
            'type' => 'avatar',
            'avatar_id' => $avatar,
            'script' => $script,
            'voice_id' => $voice !== '' ? $voice : null,
            'title' => mb_substr($title, 0, 100),
            'callback_id' => $reference,
            'resolution' => '1080p',
            'aspect_ratio' => '16:9',
            'background' => $background,
            'engine' => $engine !== '' ? ['type' => $engine] : null,
        ], static fn (mixed $value): bool => $value !== null);

        if ($cards !== null) {
            // RealPod's branded version (S23.19): title card, the lesson, closing card.
            $response = $this->http()->post(self::BASE.'/v3/videos', [
                'type' => 'studio',
                'title' => $plain['title'],
                'callback_id' => $reference,
                'resolution' => '1080p',
                'aspect_ratio' => '16:9',
                'scenes' => [
                    ['type' => 'image', 'source' => ['type' => 'url', 'url' => $cards['intro']], 'duration' => 3],
                    ['type' => 'avatar_video', 'input' => array_filter([
                        'type' => 'avatar',
                        'avatar_id' => $avatar,
                        'script' => $script,
                        'voice_id' => $plain['voice_id'] ?? null,
                        'engine' => $plain['engine'] ?? null,
                        'background' => $stock ? ['type' => 'color', 'color' => '#F6F3EE'] : null,
                    ], static fn (mixed $value): bool => $value !== null)],
                    ['type' => 'image', 'source' => ['type' => 'url', 'url' => $cards['outro']], 'duration' => 3],
                ],
            ]);
            $id = $response->successful() ? $response->json('data.video_id') : null;

            // A workspace without studio videos still gets the lesson, unbranded.
            if (is_string($id) && $id !== '') {
                return $id;
            }
        }

        $id = $this->http()->post(self::BASE.'/v3/videos', $plain)->throw()->json('data.video_id');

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
