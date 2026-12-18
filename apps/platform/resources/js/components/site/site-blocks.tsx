import { Link } from '@inertiajs/react';
import {
    BadgeCheck,
    BookOpen,
    Briefcase,
    Building2,
    CalendarDays,
    ChartColumn,
    Check,
    Clock,
    Globe,
    GraduationCap,
    Handshake,
    KeyRound,
    Map as MapIcon,
    MessageSquare,
    Plus,
    ShieldCheck,
    Smartphone,
    Sparkles,
    Users,
    type LucideIcon,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { BrandMark } from '@/components/brand-mark';
import { ContactForm } from '@/components/site/contact-form';
import { ProductVisual } from '@/components/site/product-visual';
import { SectionHeading, SiteSection } from '@/components/site/site-section';
import { useSiteVisit, useSiteWords } from '@/components/site/site-words';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type {
    SiteBlock,
    SitePlan,
    SiteTone,
    SiteVisual,
    SiteWords,
} from '@/types/site';

/** The icons a feature or path item can show (App\Site\SiteBlocks::ICONS). */
export const SITE_ICONS: Record<string, LucideIcon> = {
    book: BookOpen,
    sparkles: Sparkles,
    shield: ShieldCheck,
    chart: ChartColumn,
    users: Users,
    calendar: CalendarDays,
    message: MessageSquare,
    badge: BadgeCheck,
    graduation: GraduationCap,
    building: Building2,
    handshake: Handshake,
    phone: Smartphone,
    globe: Globe,
    clock: Clock,
    key: KeyRound,
    map: MapIcon,
    briefcase: Briefcase,
    check: Check,
};

const tone = (block: SiteBlock): SiteTone =>
    (block.settings.tone as SiteTone | null) ?? 'plain';

/** A site link: pages on realpod.app go through Inertia, other sites open normally. */
function SiteLink({
    href,
    className,
    children,
}: {
    href: string;
    className?: string;
    children: ReactNode;
}) {
    if (href.startsWith('/') && !href.includes('#')) {
        return (
            <Link href={href} className={className}>
                {children}
            </Link>
        );
    }

    return (
        <a href={href} className={className}>
            {children}
        </a>
    );
}

function Actions({
    words,
    primaryHref,
    secondaryHref,
    onInk = false,
}: {
    words: SiteWords;
    primaryHref?: string | null;
    secondaryHref?: string | null;
    onInk?: boolean;
}) {
    const primary = words.primary && primaryHref;
    const secondary = words.secondary && secondaryHref;
    if (!primary && !secondary) {
        return null;
    }

    return (
        <div className="flex flex-col gap-3 sm:flex-row">
            {primary ? (
                <Button asChild size="lg">
                    <SiteLink href={primaryHref}>{words.primary}</SiteLink>
                </Button>
            ) : null}
            {secondary ? (
                <Button
                    asChild
                    size="lg"
                    variant="outline"
                    className={cn(
                        onInk &&
                            'border-reos-site-ink-muted bg-transparent text-reos-on-site-ink hover:bg-reos-on-site-ink/10 hover:text-reos-on-site-ink',
                    )}
                >
                    <SiteLink href={secondaryHref}>{words.secondary}</SiteLink>
                </Button>
            ) : null}
        </div>
    );
}

/**
 * One section of a website page (S22), drawn from what the builder saved.
 * `plans` holds the live prices for Packages sections, by section id.
 */
export function SiteBlockView({
    block,
    plans = [],
    first = false,
}: {
    block: SiteBlock;
    plans?: SitePlan[];
    /** The page's first section carries the page's one h1. */
    first?: boolean;
}) {
    const words = useSiteWords()(block.text);
    const heading = `section-${block.id}`;

    switch (block.type) {
        case 'hero':
            return (
                <HeroBlock
                    block={block}
                    words={words}
                    heading={heading}
                    first={first}
                />
            );
        case 'path':
            return <PathBlock block={block} words={words} heading={heading} />;
        case 'features':
            return (
                <FeaturesBlock block={block} words={words} heading={heading} />
            );
        case 'showcase':
            return (
                <ShowcaseBlock block={block} words={words} heading={heading} />
            );
        case 'stats':
            return <StatsBlock block={block} words={words} heading={heading} />;
        case 'packages':
            return (
                <PackagesBlock
                    block={block}
                    words={words}
                    heading={heading}
                    plans={plans}
                />
            );
        case 'faq':
            return <FaqBlock block={block} words={words} heading={heading} />;
        case 'cta':
            return <CtaBlock block={block} words={words} heading={heading} />;
        case 'app':
            return <AppBlock block={block} words={words} heading={heading} />;
        case 'text':
            return <TextBlock block={block} words={words} heading={heading} />;
        case 'contact':
            return (
                <SiteSection tone="plain" labelledBy={heading}>
                    <div className="grid gap-12 lg:grid-cols-[1fr_1.4fr]">
                        <SectionHeading
                            id={heading}
                            title={words.title}
                            intro={words.intro}
                        />
                        <ContactForm success={words.success} />
                    </div>
                </SiteSection>
            );
    }
}

type BlockProps = { block: SiteBlock; words: SiteWords; heading: string };

/**
 * A section's picture: an uploaded photo when one is chosen (A22.3),
 * otherwise the product picture.
 */
function Picture({
    block,
    className,
}: {
    block: SiteBlock;
    className?: string;
}) {
    const { media = {} } = useSiteVisit();
    const { i18n } = useTranslation();
    const photo = block.settings.image
        ? media[block.settings.image]
        : undefined;
    if (photo) {
        const language = i18n.language.startsWith('es') ? 'es' : 'en';

        return (
            <img
                src={photo.url}
                alt={photo.alt[language] || photo.alt.en}
                width={photo.width}
                height={photo.height}
                className={cn(
                    'rounded-reos-lg object-cover shadow-2xl shadow-reos-site-ink/15',
                    className,
                )}
            />
        );
    }

    return (
        <ProductVisual
            visual={(block.settings.visual as SiteVisual | null) ?? 'none'}
            className={className}
        />
    );
}

function HeroBlock({
    block,
    words,
    heading,
    first,
}: BlockProps & { first: boolean }) {
    const visual = (block.settings.visual as SiteVisual | null) ?? 'none';
    const Heading = first ? 'h1' : 'h2';
    const withVisual = visual !== 'none' || Boolean(block.settings.image);

    return (
        <SiteSection
            tone={tone(block)}
            labelledBy={heading}
            className="pt-14 lg:pt-20"
        >
            <div
                className={cn(
                    'grid items-center gap-14',
                    withVisual && 'lg:grid-cols-[1.05fr_1fr]',
                )}
            >
                <div className={cn('space-y-8', !withVisual && 'max-w-3xl')}>
                    {words.badge ? (
                        <p className="inline-flex items-center gap-2 rounded-reos-pill border border-reos-site-line bg-background/70 px-3.5 py-1.5 text-sm font-semibold text-foreground">
                            <span
                                aria-hidden
                                className="size-2 rounded-full bg-reos-site-brass"
                            />
                            {words.badge}
                        </p>
                    ) : null}
                    <Heading
                        id={heading}
                        className="font-display text-5xl leading-[1.02] font-semibold tracking-[-0.03em] text-balance text-foreground md:text-6xl xl:text-7xl"
                    >
                        {words.title}
                    </Heading>
                    {words.intro ? (
                        <p className="max-w-xl text-xl leading-relaxed text-muted-foreground">
                            {words.intro}
                        </p>
                    ) : null}
                    <Actions
                        words={words}
                        primaryHref={block.settings.primary_href}
                        secondaryHref={block.settings.secondary_href}
                    />
                </div>
                {withVisual ? (
                    <Picture block={block} className="w-full lg:pl-4" />
                ) : null}
            </div>
        </SiteSection>
    );
}

/**
 * The career path: the first three items are the stops along it (a real
 * sequence, so they are numbered and joined by a line); any more are the
 * other doors in, listed beside it.
 */
function PathBlock({ block, words, heading }: BlockProps) {
    const pick = useSiteWords();
    const stops = block.items.slice(0, 3);
    const doors = block.items.slice(3);
    const { t } = useTranslation();

    return (
        <SiteSection tone={tone(block)} id="roles" labelledBy={heading}>
            <SectionHeading
                id={heading}
                title={words.title}
                intro={words.intro}
            />
            <ol className="relative mt-14 grid gap-10 md:grid-cols-3 md:gap-8">
                <span
                    aria-hidden
                    className="absolute top-6 right-[16%] left-[16%] hidden h-px bg-reos-site-line md:block"
                />
                {stops.map((item, index) => {
                    const w = pick(item.text);
                    const Icon = SITE_ICONS[item.settings.icon ?? ''] ?? Check;

                    return (
                        <li key={item.id} className="relative">
                            <SiteLink
                                href={item.settings.href ?? '/'}
                                className="group block space-y-4 rounded-reos-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                            >
                                <span className="relative flex size-12 items-center justify-center rounded-full border border-reos-site-line bg-background text-primary">
                                    <Icon aria-hidden className="size-5" />
                                    <span className="absolute -top-2 -right-2 flex size-6 items-center justify-center rounded-full bg-reos-site-ink text-xs font-semibold text-reos-on-site-ink">
                                        {index + 1}
                                    </span>
                                </span>
                                <span className="block font-display text-2xl font-semibold text-foreground">
                                    {w.title}
                                </span>
                                <span className="block text-muted-foreground">
                                    {w.text}
                                </span>
                                {w.link ? (
                                    <span className="inline-block font-semibold text-primary underline-offset-4 group-hover:underline">
                                        {w.link}
                                    </span>
                                ) : null}
                            </SiteLink>
                        </li>
                    );
                })}
            </ol>
            {doors.length > 0 ? (
                <div className="mt-16 border-t border-border pt-10">
                    <p className="text-base font-semibold text-foreground">
                        {t('site.blocks.alongside')}
                    </p>
                    <ul className="mt-6 grid gap-x-8 gap-y-6 md:grid-cols-3">
                        {doors.map((item) => {
                            const w = pick(item.text);
                            const Icon =
                                SITE_ICONS[item.settings.icon ?? ''] ?? Check;

                            return (
                                <li key={item.id}>
                                    <SiteLink
                                        href={item.settings.href ?? '/'}
                                        className="group flex gap-4 rounded-reos-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                                    >
                                        <Icon
                                            aria-hidden
                                            className="mt-1 size-5 shrink-0 text-reos-site-brass"
                                        />
                                        <span>
                                            <span className="block font-semibold text-foreground group-hover:text-primary">
                                                {w.title}
                                            </span>
                                            <span className="block text-sm text-muted-foreground">
                                                {w.text}
                                            </span>
                                        </span>
                                    </SiteLink>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ) : null}
        </SiteSection>
    );
}

function FeaturesBlock({ block, words, heading }: BlockProps) {
    const pick = useSiteWords();

    return (
        <SiteSection tone={tone(block)} labelledBy={heading}>
            <div className="grid gap-12 lg:grid-cols-[1fr_2fr]">
                <SectionHeading
                    id={heading}
                    title={words.title}
                    intro={words.intro}
                    className="lg:sticky lg:top-28 lg:self-start"
                />
                <ul className="grid gap-x-10 gap-y-10 sm:grid-cols-2">
                    {block.items.map((item) => {
                        const w = pick(item.text);
                        const Icon =
                            SITE_ICONS[item.settings.icon ?? ''] ?? Check;

                        return (
                            <li
                                key={item.id}
                                className="space-y-3 border-t border-border pt-6"
                            >
                                <Icon
                                    aria-hidden
                                    className="size-6 text-primary"
                                />
                                <h3 className="text-xl font-semibold text-foreground">
                                    {w.title}
                                </h3>
                                <p className="text-muted-foreground">
                                    {w.text}
                                </p>
                            </li>
                        );
                    })}
                </ul>
            </div>
        </SiteSection>
    );
}

function ShowcaseBlock({ block, words, heading }: BlockProps) {
    const pick = useSiteWords();
    const visualFirst = block.settings.side === 'left';

    return (
        <SiteSection tone={tone(block)} labelledBy={heading}>
            <div className="grid items-center gap-14 lg:grid-cols-2">
                <div className={cn('space-y-8', visualFirst && 'lg:order-2')}>
                    <SectionHeading
                        id={heading}
                        title={words.title}
                        intro={words.intro}
                    />
                    {block.items.length > 0 ? (
                        <ul className="space-y-4">
                            {block.items.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex gap-3 text-lg text-foreground"
                                >
                                    <Check
                                        aria-hidden
                                        className="mt-1 size-5 shrink-0 text-reos-site-brass"
                                        strokeWidth={2.5}
                                    />
                                    {pick(item.text).text}
                                </li>
                            ))}
                        </ul>
                    ) : null}
                    {words.button && block.settings.button_href ? (
                        <Button asChild variant="outline" size="lg">
                            <SiteLink href={block.settings.button_href}>
                                {words.button}
                            </SiteLink>
                        </Button>
                    ) : null}
                </div>
                <Picture
                    block={block}
                    className={cn(
                        'mx-auto w-full max-w-lg',
                        visualFirst && 'lg:order-1',
                    )}
                />
            </div>
        </SiteSection>
    );
}

function StatsBlock({ block, words, heading }: BlockProps) {
    const pick = useSiteWords();
    const onInk = tone(block) === 'ink';

    return (
        <SiteSection tone={tone(block)} labelledBy={heading}>
            <SectionHeading
                id={heading}
                title={words.title}
                intro={words.intro}
                onInk={onInk}
            />
            <dl className="mt-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-4 lg:gap-0">
                {block.items.map((item, index) => {
                    const w = pick(item.text);

                    return (
                        <div
                            key={item.id}
                            className={cn(
                                'flex flex-col-reverse gap-3 lg:px-8',
                                index > 0 && 'lg:border-l',
                                onInk
                                    ? 'border-reos-site-ink-muted/30'
                                    : 'border-border',
                                index === 0 && 'lg:pl-0',
                            )}
                        >
                            <dt
                                className={cn(
                                    'text-base',
                                    onInk
                                        ? 'text-reos-site-ink-muted'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {w.label}
                            </dt>
                            <dd
                                className={cn(
                                    'font-display text-6xl font-semibold tracking-tight',
                                    onInk && 'text-reos-site-brass-on-ink',
                                )}
                            >
                                {w.value}
                            </dd>
                        </div>
                    );
                })}
            </dl>
        </SiteSection>
    );
}

function PackagesBlock({
    block,
    words,
    heading,
    plans,
}: BlockProps & { plans: SitePlan[] }) {
    const { t, i18n } = useTranslation();
    const money = new Intl.NumberFormat(i18n.language, {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    });
    const buyer = block.settings.buyer ?? 'candidate';
    // The fullest plan is the one to point people at.
    const featured =
        plans.length > 1
            ? plans.reduce(
                  (best, plan, index) =>
                      plan.includes.length > plans[best].includes.length
                          ? index
                          : best,
                  0,
              )
            : -1;
    const choose =
        buyer === 'candidate'
            ? '/packages'
            : buyer === 'agent'
              ? '/sign-up/licensed_agent'
              : buyer === 'provider'
                ? '/sign-up/provider'
                : '/contact';

    return (
        <SiteSection tone={tone(block)} labelledBy={heading}>
            <SectionHeading
                id={heading}
                title={words.title}
                intro={words.intro}
            />
            {plans.length === 0 ? (
                <p className="mt-10 max-w-xl border-l-2 border-reos-site-brass pl-4 text-lg text-muted-foreground">
                    {words.empty || t('site.blocks.noPlans')}
                </p>
            ) : (
                <ul className="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    {plans.map((plan, index) => (
                        <li
                            key={plan.id}
                            className={cn(
                                'flex flex-col rounded-reos-lg border bg-card p-7',
                                index === featured
                                    ? 'border-primary ring-1 ring-primary'
                                    : 'border-border',
                            )}
                        >
                            <h3 className="text-xl font-semibold text-foreground">
                                {plan.product}
                            </h3>
                            {plan.description ? (
                                <p className="mt-2 text-muted-foreground">
                                    {plan.description}
                                </p>
                            ) : null}
                            <p className="mt-6 flex items-baseline gap-2">
                                <span className="font-display text-5xl font-semibold tracking-tight text-foreground">
                                    {plan.amount === 0
                                        ? t('site.blocks.free')
                                        : money.format(plan.amount / 100)}
                                </span>
                                {plan.amount > 0 ? (
                                    <span className="text-muted-foreground">
                                        {t(
                                            `site.blocks.interval.${plan.interval}`,
                                        )}
                                    </span>
                                ) : null}
                            </p>
                            {plan.charge !== null &&
                            plan.charge !== plan.amount ? (
                                <p className="mt-1 text-sm font-semibold text-reos-tone-success-fg">
                                    {t('site.blocks.yourPrice', {
                                        price: money.format(plan.charge / 100),
                                    })}
                                </p>
                            ) : null}
                            {plan.includes.length > 0 ? (
                                <ul className="mt-6 flex-1 space-y-3 border-t border-border pt-6">
                                    {plan.includes.map((line) => (
                                        <li
                                            key={line}
                                            className="flex gap-3 text-foreground"
                                        >
                                            <Check
                                                aria-hidden
                                                className="mt-0.5 size-5 shrink-0 text-reos-tone-success-fg"
                                            />
                                            {line}
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <span className="flex-1" />
                            )}
                            <Button
                                asChild
                                className="mt-8"
                                variant={
                                    index === featured ? 'default' : 'outline'
                                }
                            >
                                <Link
                                    href={choose}
                                    aria-label={t('site.blocks.choosePlanFor', {
                                        plan: plan.product,
                                    })}
                                >
                                    {t('site.blocks.choosePlan')}
                                </Link>
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </SiteSection>
    );
}

function FaqBlock({ block, words, heading }: BlockProps) {
    const pick = useSiteWords();

    return (
        <SiteSection tone={tone(block)} labelledBy={heading}>
            <div className="grid gap-12 lg:grid-cols-[1fr_2fr]">
                <SectionHeading
                    id={heading}
                    title={words.title}
                    intro={words.intro}
                />
                <div className="divide-y divide-border border-y border-border">
                    {block.items.map((item) => {
                        const w = pick(item.text);

                        return (
                            <details key={item.id} className="group py-2">
                                <summary className="flex min-h-14 cursor-pointer list-none items-center justify-between gap-6 rounded-reos-sm py-3 text-lg font-semibold text-foreground focus-visible:outline-2 focus-visible:outline-ring [&::-webkit-details-marker]:hidden">
                                    {w.question}
                                    <Plus
                                        aria-hidden
                                        className="size-5 shrink-0 text-primary transition-transform group-open:rotate-45 motion-reduce:transition-none"
                                    />
                                </summary>
                                <p className="max-w-2xl pb-5 text-lg leading-relaxed text-muted-foreground">
                                    {w.answer}
                                </p>
                            </details>
                        );
                    })}
                </div>
            </div>
        </SiteSection>
    );
}

function CtaBlock({ block, words, heading }: BlockProps) {
    return (
        <SiteSection tone="ink" labelledBy={heading}>
            <svg
                aria-hidden
                viewBox="0 0 600 300"
                className="pointer-events-none absolute -top-10 right-0 h-[140%] text-reos-site-ink-muted/15"
                fill="none"
                stroke="currentColor"
            >
                {[0, 1, 2, 3, 4, 5].map((i) => (
                    <rect
                        key={i}
                        x={240 + i * 60}
                        y={30 + (i % 2) * 20}
                        width="56"
                        height="120"
                    />
                ))}
                {[0, 1, 2, 3, 4, 5].map((i) => (
                    <rect
                        key={`b${i}`}
                        x={240 + i * 60}
                        y={190}
                        width="56"
                        height="120"
                    />
                ))}
                <path d="M200 170 H600" strokeWidth="2" />
            </svg>
            <div className="relative max-w-2xl space-y-8">
                <SectionHeading
                    id={heading}
                    title={words.title}
                    intro={words.intro}
                    onInk
                />
                <Actions
                    words={words}
                    primaryHref={block.settings.primary_href}
                    secondaryHref={block.settings.secondary_href}
                    onInk
                />
            </div>
        </SiteSection>
    );
}

function AppBlock({ block, words, heading }: BlockProps) {
    return (
        <SiteSection
            tone={tone(block)}
            labelledBy={heading}
            className="py-16 lg:py-20"
        >
            <div className="flex flex-col items-start gap-8 rounded-reos-lg border border-border bg-reos-site-paper p-8 md:flex-row md:items-center md:p-12">
                <BrandMark className="size-16 rounded-reos-lg" />
                <div className="flex-1 space-y-2">
                    <h2
                        id={heading}
                        className="font-display text-3xl font-semibold tracking-tight text-foreground"
                    >
                        {words.title}
                    </h2>
                    {words.intro ? (
                        <p className="max-w-xl text-lg text-muted-foreground">
                            {words.intro}
                        </p>
                    ) : null}
                </div>
                {words.soon ? (
                    <p className="flex items-center gap-2 rounded-reos-pill bg-background px-4 py-2 text-sm font-semibold text-foreground">
                        <Smartphone
                            aria-hidden
                            className="size-4 text-reos-site-brass"
                        />
                        {words.soon}
                    </p>
                ) : null}
            </div>
        </SiteSection>
    );
}

function TextBlock({ block, words, heading }: BlockProps) {
    const paragraphs = (words.body ?? '')
        .split(/\n{2,}/)
        .filter((p) => p.trim() !== '');

    return (
        <SiteSection tone={tone(block)} labelledBy={heading}>
            <div className="grid gap-12 lg:grid-cols-[1fr_2fr]">
                <SectionHeading id={heading} title={words.title} />
                <div className="max-w-2xl space-y-6 text-lg leading-[1.75] text-foreground">
                    {paragraphs.map((paragraph, index) => (
                        <p key={index} className={cn(index === 0 && 'text-xl')}>
                            {paragraph}
                        </p>
                    ))}
                </div>
            </div>
        </SiteSection>
    );
}
