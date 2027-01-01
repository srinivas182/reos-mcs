<?php

declare(strict_types=1);

namespace App\Content\Avatars;

use App\Integrations\Catalogue;
use App\Integrations\CredentialEnvironment;
use App\Integrations\Credentials\CredentialVault;
use App\Integrations\IntegrationMode;
use App\Services\Integrations\IntegrationHub;

/**
 * The avatar vendor for a course (A7.3): the school's choice of HeyGen or
 * Synthesia on screen 43, live when that integration has sandbox or live
 * keys in Settings › Integrations; otherwise the simulator.
 */
final readonly class AvatarVideos
{
    public const VENDORS = ['heygen', 'synthesia'];

    public function __construct(
        private Catalogue $catalogue,
        private IntegrationHub $hub,
        private CredentialVault $vault,
    ) {}

    /**
     * The vendor's driver. With `lesson` (a lesson title) and a sample list in
     * the vendor's keys (S23.22), lessons outside the sample get the simulator,
     * so a course lead can see a few real videos before paying for all.
     */
    public function for(string $vendor, ?string $lesson = null): AvatarVideo
    {
        $definition = in_array($vendor, self::VENDORS, true) ? $this->catalogue->find($vendor) : null;
        $mode = $definition === null ? IntegrationMode::Off : $this->hub->status($definition)->effectiveMode();
        $environment = $mode->environment();

        if ($environment === null) {
            return new SimulatedAvatarVideo;
        }

        $keys = array_filter($this->vault->get($vendor, $environment), is_string(...));

        if (($keys['api_key'] ?? '') === '') {
            return new SimulatedAvatarVideo;
        }

        if ($lesson !== null && ! self::inSample($keys['sample_lessons'] ?? '', $lesson)) {
            return new SimulatedAvatarVideo;
        }

        return $vendor === 'heygen' ? new HeyGenVideo($keys, self::brandCards()) : new SynthesiaVideo($keys, $environment === CredentialEnvironment::Sandbox);
    }

    /**
     * Whether a lesson is in the sample: every lesson when the list is empty,
     * else those whose title starts with one of its numbers ("N8.1, T4.1").
     */
    public static function inSample(string $sample, string $lesson): bool
    {
        $numbers = array_values(array_filter(array_map(trim(...), preg_split('/[,;\s]+/', $sample) ?: []), static fn (string $n): bool => $n !== ''));

        if ($numbers === []) {
            return true;
        }

        $number = strtok($lesson, ' ');

        return in_array(mb_strtoupper((string) $number), array_map(mb_strtoupper(...), $numbers), true);
    }

    /**
     * RealPod's title and closing cards (public/brand/video), per language
     * (S23.19). The vendor fetches them, so only a public https address works.
     *
     * @return array<string, array{intro: string, outro: string}>
     */
    public static function brandCards(): array
    {
        $base = rtrim(config()->string('app.url'), '/');

        if (! str_starts_with($base, 'https://')) {
            return [];
        }

        $cards = [];
        foreach (['en', 'es'] as $language) {
            $cards[$language] = ['intro' => $base.'/brand/video/intro-'.$language.'.jpg', 'outro' => $base.'/brand/video/outro-'.$language.'.jpg'];
        }

        return $cards;
    }
}
