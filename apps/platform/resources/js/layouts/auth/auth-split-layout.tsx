import { Link, usePage } from '@inertiajs/react';
import { BookOpen, MessageSquare, ShieldCheck } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { BrandMark } from '@/components/brand-mark';
import { BrandStyle } from '@/components/brand-style';
import { BrandTile } from '@/components/brand-tile';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/**
 * Sign-in and sign-up (journey screen 2, "Sign in (branded)"): a brand
 * panel on large screens and the form on the right. On a tenant's address
 * (`<slug>.realpod.app`, or its own domain from A4.2b) the panel shows that
 * brokerage, school or association, "powered by REOS", in its colour.
 */
export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { t } = useTranslation();
    const page = usePage();
    const { name, brand } = page.props;
    // People arriving to join (sign-up, an invite, a code) aren't "back".
    const newcomer = ['auth/register', 'auth/invite', 'auth/join'].includes(
        page.component,
    );
    const host = typeof window === 'undefined' ? '' : window.location.host;

    const mark = brand ? (
        <>
            <BrandTile
                name={brand.name}
                logoUrl={brand.logo_url}
                colour={brand.primary}
            />
            <span>{t('signIn.brand.poweredBy', { name: brand.name })}</span>
        </>
    ) : (
        <>
            <BrandMark />
            <span>{name}</span>
        </>
    );

    return (
        <div className="grid min-h-dvh items-start bg-background lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
            <BrandStyle palette={brand?.palette ?? null} />
            <aside className="relative hidden overflow-hidden bg-reos-hero-bg text-reos-hero-text lg:sticky lg:top-0 lg:flex lg:h-dvh lg:flex-col lg:justify-between lg:p-12">
                {/* A faint plat map: lots along a street and a cul-de-sac (S22). */}
                <svg
                    aria-hidden
                    viewBox="0 0 600 600"
                    className="pointer-events-none absolute -right-24 -bottom-24 h-[75%] text-reos-hero-muted/15"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="1.5"
                >
                    {[0, 1, 2, 3, 4].map((i) => (
                        <g key={i}>
                            <rect
                                x={60 + i * 88}
                                y="60"
                                width="82"
                                height="190"
                            />
                            <rect
                                x={60 + i * 88}
                                y="330"
                                width="82"
                                height="190"
                            />
                        </g>
                    ))}
                    <path d="M0 290 H520 a60 60 0 1 0 0 1" strokeWidth="3" />
                </svg>
                <Link
                    href={home()}
                    className="relative flex items-center gap-3 text-lg font-semibold"
                >
                    {mark}
                </Link>
                <div className="relative max-w-xl space-y-8">
                    <div className="space-y-4">
                        <p className="font-display text-5xl leading-[1.05] font-semibold tracking-[-0.02em] text-balance">
                            {newcomer
                                ? t('signIn.brand.welcomeNew')
                                : brand
                                  ? t(`signIn.brand.welcome.${brand.type}`)
                                  : t('signIn.brand.welcomeBack')}
                        </p>
                        <p className="text-lg text-reos-hero-muted">
                            {newcomer
                                ? t('signIn.brand.introNew')
                                : t('signIn.brand.introBack')}
                        </p>
                    </div>
                    <ul
                        aria-label={t('signIn.brand.pointsLabel')}
                        className="space-y-4 border-t border-reos-hero-muted/25 pt-8"
                    >
                        {(
                            [
                                ['learn', BookOpen],
                                ['comply', ShieldCheck],
                                ['work', MessageSquare],
                            ] as const
                        ).map(([key, Icon]) => (
                            <li
                                key={key}
                                className="flex items-center gap-4 text-lg"
                            >
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-reos-md bg-reos-hero-text/10">
                                    <Icon aria-hidden className="size-5" />
                                </span>
                                {t(`signIn.brand.points.${key}`)}
                            </li>
                        ))}
                    </ul>
                </div>
                {host ? (
                    <p className="relative text-base text-reos-hero-muted">
                        {host}
                    </p>
                ) : (
                    <span />
                )}
            </aside>

            <main className="flex min-h-dvh items-center justify-center px-4 py-10 sm:px-8">
                <div className="w-full max-w-md space-y-8">
                    <Link
                        href={home()}
                        className="flex items-center gap-3 text-lg font-semibold lg:hidden"
                    >
                        {mark}
                    </Link>
                    <header className="space-y-2">
                        <h1 className="text-3xl font-bold tracking-tight text-foreground">
                            {title}
                        </h1>
                        {description ? (
                            <p className="text-muted-foreground">
                                {description}
                            </p>
                        ) : null}
                    </header>
                    {children}
                </div>
            </main>
        </div>
    );
}
