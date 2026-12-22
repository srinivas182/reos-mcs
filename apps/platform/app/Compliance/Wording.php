<?php

declare(strict_types=1);

namespace App\Compliance;

/**
 * Phrases in advertising wording (B12.1, B13.1; ADR 0057): fair housing
 * (describe the property, not who should live there; 42 U.S.C. §3604(c)
 * and HUD's advertising guidance) and misleading claims (22 TAC
 * §535.155(d)), with **context exceptions** so a place or room name is
 * never flagged ("Indian Wells", "family room", "Christian Street"), and
 * **unclear** phrases that depend on how they're used ("walking distance",
 * "exclusive") — those get a second opinion instead of a block.
 *
 * Every list has its Spanish (A21.3): Texas agents advertise in Spanish, and
 * a post is checked against both languages at once, so a post that mixes
 * them is covered too. Spanish fixes are in Spanish.
 *
 * @phpstan-type Found array{code: 'fair_housing'|'claims'|'banned', phrase: string, fix: string}
 */
final class Wording
{
    /** Wording about who should live there, with words about the home instead. */
    public const FAIR_HOUSING = [
        // Longer phrases first, so "perfect for young families" goes as a whole (S23.8, B200).
        'perfect for young families' => 'roomy layout', 'ideal for young families' => 'roomy layout', 'great for young families' => 'roomy layout',
        'young families' => 'a roomy layout', 'great for families' => 'roomy layout', 'perfect for kids' => 'big backyard',
        'perfect for families' => 'roomy layout', 'family-friendly' => 'welcoming', 'family friendly' => 'welcoming', 'ideal for families' => 'roomy layout',
        'great for kids' => 'big backyard', 'no children' => '', 'no kids' => '', 'adults only' => '', 'perfect for couples' => 'inviting home',
        'ideal for singles' => 'easy-care home', 'bachelor pad' => 'stylish home', 'empty nesters' => 'easy-care living', 'exclusive neighborhood' => 'established neighborhood',
        'safe neighborhood' => 'quiet street', 'walking distance to church' => 'close to local amenities', 'christian' => '', 'no section 8' => '',
        // Spanish (B13.1, completed in A21.3): the same preferences, in the words Texas agents use.
        'perfecta para familias jóvenes' => 'con distribución amplia', 'ideal para familias jóvenes' => 'con distribución amplia', 'familias jóvenes' => 'distribución amplia',
        'perfecta para familias' => 'con distribución amplia', 'perfecto para familias' => 'con distribución amplia', 'ideal para familias' => 'con distribución amplia',
        'ideal para niños' => 'con patio amplio', 'perfecta para niños' => 'con patio amplio', 'perfecto para niños' => 'con patio amplio',
        'sin niños' => '', 'no se aceptan niños' => '', 'solo adultos' => '', 'solo para adultos' => '',
        'ideal para parejas' => 'acogedora', 'perfecta para parejas' => 'acogedora', 'ideal para solteros' => 'fácil de mantener',
        'vecindario exclusivo' => 'vecindario establecido', 'barrio exclusivo' => 'barrio establecido',
        'vecindario seguro' => 'vecindario tranquilo', 'barrio seguro' => 'barrio tranquilo', 'colonia segura' => 'colonia tranquila',
        'cerca de la iglesia' => 'cerca de servicios locales', 'a pasos de la iglesia' => 'cerca de servicios locales',
        'cristiano' => '', 'cristiana' => '', 'ideal para hispanos' => '', 'ideal para latinos' => '',
        'no sección 8' => '', 'sin sección 8' => '', 'no se acepta sección 8' => '',
    ];

    /** Claims an ad can't promise (22 TAC §535.155(d): no misleading advertising). */
    public const CLAIMS = [
        // Longer phrases first, so "guaranteed best price" goes as a whole (S23.4, B033).
        'guaranteed best price' => 'great value', 'guaranteed lowest price' => 'great value', 'best price in town' => 'great value', 'best price' => 'great value',
        'guaranteed' => '', 'guarantee' => '', 'lowest price' => 'great value', 'will sell fast' => 'just listed',
        'garantizado' => '', 'garantizada' => '', 'garantizamos' => '', 'garantía de venta' => '',
        'el mejor precio' => 'excelente valor', 'el precio más bajo' => 'excelente valor', 'precio más bajo' => 'excelente valor',
        'se venderá rápido' => 'recién listada', 'se vende rápido' => 'recién listada',
    ];

    /**
     * Names that contain a flagged word but aren't about people: places,
     * streets and rooms. Matched first and never flagged.
     */
    public const EXCEPTIONS = [
        'indian wells', 'indian hills', 'indian creek', 'indian springs', 'indian lake', 'indian trail', 'indian river',
        'christian street', 'christian st', 'christian county', 'christian brothers',
        'family room', 'family rooms', 'family-room', 'sala familiar', 'cuarto familiar', 'cuarto de la familia',
        'calle cristiano', 'avenida cristiano',
        'guaranteed rate', 'guaranteed rate field',
    ];

    /**
     * Wording that's fine or not depending on how it's used ("walking
     * distance to the park" is fine; "walking distance to church" isn't).
     * Claude gives a second opinion when it's configured; otherwise the
     * agent is asked to check it.
     */
    public const UNCLEAR = [
        'walking distance', 'exclusive', 'private community', 'perfect for', 'ideal for', 'great for', 'mature', 'senior', 'seniors', 'student',
        'students', 'young professionals', 'retirees', 'handicap', 'able-bodied', 'master bedroom',
        'perfecto para', 'perfecta para', 'ideal para', 'exclusivo', 'exclusiva', 'a poca distancia', 'a pasos de', 'comunidad privada',
        'personas mayores', 'tercera edad', 'estudiantes', 'jóvenes profesionales', 'jubilados', 'discapacitados',
    ];

    /**
     * What the wording breaks, with the fix for each.
     *
     * @param  list<string>  $banned  the brokerage's own phrases
     * @return list<Found>
     */
    public static function find(string $text, array $banned = []): array
    {
        $masked = self::mask(mb_strtolower($text));
        $found = [];
        $lists = ['fair_housing' => self::FAIR_HOUSING, 'claims' => self::CLAIMS, 'banned' => array_fill_keys(array_map('mb_strtolower', $banned), '')];

        foreach ($lists as $code => $phrases) {
            foreach ($phrases as $phrase => $fix) {
                if (self::has($masked, (string) $phrase)) {
                    $found[] = ['code' => $code, 'phrase' => (string) $phrase, 'fix' => $fix];
                }
            }
        }

        // A phrase inside a longer one found too ("young families" in "perfect for young
        // families") is the same problem: listed once (S23.15, B342).
        return array_values(array_filter($found, static function (array $f) use ($found): bool {
            foreach ($found as $other) {
                if ($other['phrase'] !== $f['phrase'] && str_contains($other['phrase'], $f['phrase'])) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * Unclear phrases with the sentence each is in (for the second opinion),
     * leaving out any already flagged.
     *
     * @param  list<string>  $flagged
     * @return list<array{phrase: string, sentence: string}>
     */
    public static function unclear(string $text, array $flagged = []): array
    {
        $lower = mb_strtolower($text);
        $masked = self::mask($lower);
        $out = [];

        foreach (self::UNCLEAR as $phrase) {
            if (! self::has($masked, $phrase) || array_any($flagged, static fn (string $f): bool => str_contains($f, $phrase) || str_contains($phrase, $f))) {
                continue;
            }

            foreach (preg_split('/(?<=[.!?\n])\s+/u', $text) ?: [] as $sentence) {
                if (self::has(self::mask(mb_strtolower($sentence)), $phrase)) {
                    $out[] = ['phrase' => $phrase, 'sentence' => mb_substr(trim($sentence), 0, 300)];
                    break;
                }
            }
        }

        return $out;
    }

    /**
     * Suggestions that describe the home ("roomy layout"): shown to the agent as
     * ideas, but Fix automatically never writes them in, as the home may not
     * have them (S23.13, B288).
     */
    private const HOME_FEATURES = ['roomy layout', 'a roomy layout', 'big backyard', 'welcoming', 'inviting home', 'easy-care home', 'stylish home', 'easy-care living',
        'con distribución amplia', 'distribución amplia', 'con patio amplio', 'acogedora', 'fácil de mantener'];

    /**
     * The text with each flagged phrase swapped or taken out (exceptions left alone).
     *
     * @param  list<Found>  $found
     */
    public static function fix(string $text, array $found): string
    {
        $keep = [];
        $text = self::protect($text, $keep);

        foreach ($found as $issue) {
            $fix = in_array($issue['fix'], self::HOME_FEATURES, true) ? '' : $issue['fix'];
            // Already in the text ("Roomy layout, perfect for families"): take the phrase out
            // rather than say it twice (S23.12, B272).
            if ($fix !== '' && mb_stripos($text, $fix) !== false) {
                $fix = '';
            }
            // Keep a capital where the phrase had one, so a sentence still starts with one (S23.7, B033).
            $text = (string) preg_replace_callback('/(?<![\p{L}])'.preg_quote($issue['phrase'], '/').'(?![\p{L}])/iu',
                static fn (array $m): string => $fix !== '' && mb_strtoupper(mb_substr($m[0], 0, 1)) === mb_substr($m[0], 0, 1) && mb_strtolower(mb_substr($m[0], 0, 1)) !== mb_substr($m[0], 0, 1)
                    ? mb_strtoupper(mb_substr($fix, 0, 1)).mb_substr($fix, 1) : $fix, $text);
        }

        $text = strtr($text, $keep);
        // Tidy what removals leave behind.
        // A sentence taken out whole can leave its own punctuation ("Great house. ! Big yard."), so that goes first.
        $text = (string) preg_replace(['/([.!?])\s+[,.:;!?]+(?=\s|$)/u', '/[ \t]{2,}/u', '/\s+([,.!?])/u', '/,\s*,/u', '/,([.!?])/u', '/^\s*[,.:;!?]\s*/mu'], ['$1', ' ', '$1', ',', '$1', ''], $text);
        // A removal can leave a sentence starting in lower case: capitalise it.
        $text = (string) preg_replace_callback('/(^|[.!?]\s+)(\p{Ll})/u', static fn (array $m): string => $m[1].mb_strtoupper($m[2]), trim($text));

        return $text;
    }

    private static function has(string $lower, string $phrase): bool
    {
        return preg_match('/(?<![\p{L}])'.preg_quote($phrase, '/').'(?![\p{L}])/u', $lower) === 1;
    }

    /** Blanks out exception names so their words aren't matched. */
    private static function mask(string $lower): string
    {
        foreach (self::EXCEPTIONS as $name) {
            $lower = (string) preg_replace('/(?<![\p{L}])'.preg_quote($name, '/').'(?![\p{L}])/u', str_repeat('_', mb_strlen($name)), $lower);
        }

        return $lower;
    }

    /**
     * Swaps exception names for placeholders while fixing, so a fix never touches them.
     *
     * @param  array<string, string>  $keep
     */
    private static function protect(string $text, array &$keep): string
    {
        foreach (self::EXCEPTIONS as $i => $name) {
            $text = (string) preg_replace_callback('/(?<![\p{L}])'.preg_quote($name, '/').'(?![\p{L}])/iu', static function (array $m) use (&$keep, $i): string {
                $token = "\u{E000}{$i}:".count($keep)."\u{E001}";
                $keep[$token] = $m[0];

                return $token;
            }, $text);
        }

        return $text;
    }
}
