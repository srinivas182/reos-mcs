<?php

declare(strict_types=1);

namespace App\Compliance;

/**
 * Texas advertising rules, always on (B13.1, ADR 0057), plus fair housing
 * and the brokerage's own phrases. Rules are data: each has its citation,
 * the channels it covers and its fix. Checked against TREC's rules on the
 * date below.
 */
final class TexasAdRules
{
    public const CHECKED_ON = '2026-11-27';

    public const IABS = 'https://www.trec.texas.gov/forms/information-about-brokerage-services';

    public const CPN = 'https://www.trec.texas.gov/forms/consumer-protection-notice';

    private const TAC_535_154 = 'https://www.law.cornell.edu/regulations/texas/22-Tex-Admin-Code-SS-535-154';

    private const TAC_535_155 = 'https://www.law.cornell.edu/regulations/texas/22-Tex-Admin-Code-SS-535-155';

    private const TAC_531_18 = 'https://www.law.cornell.edu/regulations/texas/22-Tex-Admin-Code-SS-531-18';

    private const FHA = 'https://www.law.cornell.edu/uscode/text/42/3604';

    private const RESPA_8 = 'https://www.law.cornell.edu/uscode/text/12/2607';

    private const OCC_1101_351 = 'https://statutes.capitol.texas.gov/Docs/OC/htm/OC.1101.htm#1101.351';

    /** What a candidate can't say before their license is active: offering services, listings, prices, solicitation. */
    public const UNLICENSED = [
        'just listed', 'for sale', 'open house', 'my listing', 'my listings', 'list your home', 'list with me', 'sell your home', 'buy or sell', 'buying or selling',
        'call me', 'text me', 'dm me', 'contact me', 'help you buy', 'help you sell', 'home valuation', 'price reduced', 'join my brokerage', 'join our brokerage',
        'join my team', 'now hiring', 'recruiting agents',
        // Spanish (A21.3).
        'en venta', 'se vende', 'casa abierta', 'recién listada', 'precio reducido', 'mi listado', 'mis listados', 'venda su casa', 'liste su casa',
        'llámeme', 'llámame', 'escríbame', 'contácteme', 'mándeme un mensaje', 'comprar o vender', 'compre o venda', 'le ayudo a comprar', 'le ayudo a vender',
        'valor de su casa', 'únase a mi agencia', 'únase a mi equipo', 'estamos contratando',
    ];

    /**
     * A licence claim said about the future is true: "licensed agent soon",
     * "future licensed agent", "soon-to-be Realtor" (S23.8, B161).
     */
    public static function future(string $lower, int $at, int $length): bool
    {
        $before = substr($lower, max(0, $at - 16), min($at, 16));
        $after = substr($lower, $at + $length, 16);

        return preg_match('/(?:future|to-be|to be|almost|nearly|aspiring|becoming|become)\s*$/u', $before) === 1
            || preg_match('/^\s*(?:soon|in training|-to-be|to be|in the making|in progress)\b/u', $after) === 1
            || preg_match('/^\s*\S+\s+(?:soon|in training)\b/u', $after) === 1;
    }

    /**
     * A candidate saying they already hold a license, or calling themselves a
     * REALTOR® (a member title they can't have yet), S23.4. Each pattern runs
     * on the lower-cased text; the matched words are shown back to them.
     * "Studying for my license" and "I passed the exam" stay fine.
     */
    public const LICENCE_CLAIMS = [
        '/\b(?:i\s*\'?\s*m|i am|your|a|now a|officially a|newly)\s+(?:newly\s+|fully\s+)?licensed\b/u',
        '/\blicensed\s+(?:texas\s+)?(?:real estate\s+)?(?:agent|realtor|broker|sales\s?agent|salesperson|professional|pro)\b/u',
        '/\blicensed in texas\b/u',
        '/(?:#|\b)realtors?\b|realtor®/u',
        // Spanish (A21.3).
        '/\bagente\s+(?:de bienes ra[ií]ces\s+)?(?:con licencia|licenciad[oa])\b/u',
        '/\b(?:soy|ahora soy)\s+(?:agente|corredora?|realtor)\b/u',
        '/\bcon licencia en texas\b/u',
    ];

    /** Ads: posts and designs, videos, the public page and market update emails (B14.3c). Messages: emails and texts to contacts. */
    private const ADS = ['post', 'video', 'page', 'newsletter'];

    private const ALL = ['post', 'video', 'page', 'email', 'text', 'newsletter'];

    /** Rules that also cover a provider's profile (B15.3): wording only, as a provider names no broker. */
    private const WITH_PROVIDER = [...self::ALL, 'provider'];

    /** @return list<Rule> */
    public static function all(): array
    {
        return [
            // The broker's name in every advertisement (22 TAC §535.155(a)–(c)).
            new Rule('broker', '22 TAC §535.155(c)', self::TAC_535_155, self::ADS, 'block', 'compliance.fix.broker'),
            // At least half the size of the largest contact information (§535.155(a)(2)).
            new Rule('broker_size', '22 TAC §535.155(a)(2)', self::TAC_535_155, ['post', 'video'], 'block', 'compliance.fix.brokerSize'),
            // A team name only with the broker's name, and never with "realty", "brokerage" or similar (§535.154).
            new Rule('team_name', '22 TAC §535.154', self::TAC_535_154, self::ALL, 'block', 'compliance.fix.teamName'),
            // The IABS and Consumer Protection Notice links on the agent's website and social profiles (§531.18, §531.20).
            new Rule('links', '22 TAC §531.18, §531.20', self::TAC_531_18, ['page'], 'block', 'compliance.fix.links'),
            // No misleading advertising, including a sales agent presented as a broker (§535.155(d)).
            new Rule('claims', '22 TAC §535.155(d)', self::TAC_535_155, self::WITH_PROVIDER, 'block', 'compliance.fix.claims'),
            new Rule('title', '22 TAC §535.155(d)', self::TAC_535_155, self::ALL, 'block', 'compliance.fix.title'),
            // Fair housing: describe the property, not who should live there (42 U.S.C. §3604(c)).
            new Rule('fair_housing', '42 U.S.C. §3604(c)', self::FHA, self::WITH_PROVIDER, 'block', 'compliance.fix.fairHousing'),
            // Wording that depends on how it's used; a second opinion decides.
            new Rule('unclear', '42 U.S.C. §3604(c)', self::FHA, self::WITH_PROVIDER, 'warn', 'compliance.fix.unclear'),
            // Before the license is active, no service advertising: no listings, prices, "call me to buy or sell" or
            // brokerage solicitation (Tex. Occ. Code §1101.351). "Future agent" wording is fine (B13.3).
            new Rule('unlicensed', 'Tex. Occ. Code §1101.351', self::OCC_1101_351, self::ADS, 'block', 'compliance.fix.unlicensed'),
            // A provider may not pay or reward agents for sending clients (RESPA §8, S23.5 B095).
            new Rule('referral_pay', '12 U.S.C. §2607(a)', self::RESPA_8, ['provider'], 'block', 'compliance.fix.referralPay'),
            // The brokerage's own banned phrases (B12.1; every channel from B13.2).
            new Rule('banned', 'brokerage', '', self::WITH_PROVIDER, 'block', 'compliance.fix.banned'),
        ];
    }

    public static function rule(string $code): Rule
    {
        foreach (self::all() as $rule) {
            if ($rule->code === $code) {
                return $rule;
            }
        }

        throw new \InvalidArgumentException("Unknown compliance rule {$code}.");
    }

    /**
     * Offers to pay agents for clients (RESPA §8): "$200 for every client you send", "referral fee",
     * "kickback", in English and Spanish. Matched on lower-case text.
     */
    public const REFERRAL_PAY = [
        '/\\b(referral|finder[\'’]?s|per[- ]lead)\\s+(fees?|bonus(es)?|payments?|rewards?|commissions?)\\b/u',
        '/\\bkick-?backs?\\b/u',
        '/\\b(i|we)([\'’]ll| will)?\\s+(pay|give|send|reward)\\s+(you|agents?)\\b[^.!?\\n]{0,60}\\b(for|per)\\s+(every|each|any)?\\s*(client|referral|lead|buyer|seller|deal|closing|loan|customer)s?\\b/u',
        '/\\$\\s?\\d[\\d,]*(\\.\\d+)?[^.!?\\n]{0,40}\\b(per|for\\s+(every|each))\\s+(client|referral|lead|buyer|seller|deal|closing|loan|customer)s?\\b/u',
        '/\\b(for|per)\\s+(every|each)\\s+(client|referral|lead|buyer|seller|customer)s?\\s+(you\\s+)?(send|refer)/u',
        '/(comisi[oó]n|pago|tarifa|bono|recompensa)\\s+por\\s+(cada\\s+)?(referid[oa]s?|referencias?|recomendaci[oó]n(es)?)/u',
        '/\\$\\s?\\d[\\d,]*[^.!?\\n]{0,40}por\\s+cada\\s+(cliente|referid[oa]|referencia|comprador|vendedor)/u',
        '/(le|les)\\s+(pago|pagar[eé]|pagamos|daremos|doy)\\b[^.!?\\n]{0,60}por\\s+cada\\s+(cliente|referid[oa]|referencia)/u',
    ];

    /** Words a team name may not use (§535.154(e)). */
    public const TEAM_WORDS = [
        'realty', 'realtors', 'brokerage', 'broker', 'brokers', 'real estate company', 'properties', 'homes inc', 'associates',
        // Spanish (A21.3): "Grupo Inmobiliario Miller" sounds like a brokerage too.
        'inmobiliaria', 'inmobiliario', 'bienes raíces', 'agencia', 'bróker', 'corredores', 'propiedades', 'asociados',
    ];
}
