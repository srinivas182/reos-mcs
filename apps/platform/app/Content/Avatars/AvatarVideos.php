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

    public function for(string $vendor): AvatarVideo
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

        return $vendor === 'heygen' ? new HeyGenVideo($keys, self::brandCards()) : new SynthesiaVideo($keys, $environment === CredentialEnvironment::Sandbox);
    }

    /**
     * What one minute of video costs at the vendor, in US dollars, as the
     * super admin set it for estimates (S23.23); null when not set or when
     * the vendor isn't connected.
     */
    public function costPerMinute(string $vendor): ?float
    {
        $definition = in_array($vendor, self::VENDORS, true) ? $this->catalogue->find($vendor) : null;
        $environment = $definition === null ? null : $this->hub->status($definition)->effectiveMode()->environment();

        if ($environment === null) {
            return null;
        }

        $value = $this->vault->get($vendor, $environment)['cost_per_minute'] ?? null;

        return is_numeric($value) && (float) $value > 0 ? round((float) $value, 2) : null;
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
