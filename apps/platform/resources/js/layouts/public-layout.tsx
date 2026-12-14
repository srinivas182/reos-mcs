import { localeNames, supportedLocales } from '@reos/i18n';
import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { BrandMark } from '@/components/brand-mark';
import { PreviewBanner } from '@/components/preview-banner';
import { AUDIENCES, PublicHeader } from '@/components/public-header';
import { useAppearance } from '@/hooks/use-appearance';
import { liveStateWording } from '@/lib/live-states';
import { cn } from '@/lib/utils';
import { audience, login, packages } from '@/routes';
import { privacy, terms } from '@/routes/legal';
import { about, blog, contact, pricing } from '@/routes/site';

/**
 * The public site and the web "get started" path: top bar, page, and the
 * ink footer with every page of the website and English / Español (S22). The signed-in web app has its own shell (sidebar);
 * this layout is only for pages before it.
 */
export default function PublicLayout({ children }: { children: ReactNode }) {
    const { t, i18n } = useTranslation();
    const { name, auth, liveStates } = usePage().props;
    const { locale, updateLocale } = useAppearance();

    return (
        <div className="flex min-h-dvh flex-col bg-background text-foreground">
            {/* On every page of the preview, public pages too (S23.4, B040). */}
            <PreviewBanner />
            <PublicHeader
                name={name}
                signedIn={Boolean(auth.user)}
                liveStates={liveStateWording(liveStates, i18n.language)}
            />
            <main className="flex-1">{children}</main>
            <footer className="border-t border-reos-site-ink-muted/20 bg-reos-site-ink text-reos-on-site-ink">
                <div className="mx-auto grid max-w-7xl gap-12 px-4 py-16 md:px-8 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
                    <div className="space-y-4">
                        <p className="flex items-center gap-3 text-lg font-bold">
                            <BrandMark className="size-10" />
                            {name}
                        </p>
                        <p className="max-w-xs text-reos-site-ink-muted">
                            {t('site.footer.tagline')}
                        </p>
                    </div>
                    <FooterColumn title={t('site.footer.solutions')}>
                        {AUDIENCES.map((key) => (
                            <FooterLink key={key} href={audience(key).url}>
                                {t(`site.nav.${key}`)}
                            </FooterLink>
                        ))}
                    </FooterColumn>
                    <FooterColumn title={t('site.footer.product')}>
                        <FooterLink href={pricing().url}>
                            {t('site.nav.pricing')}
                        </FooterLink>
                        <FooterLink href={packages().url}>
                            {t('site.footer.packages')}
                        </FooterLink>
                        <FooterLink href={login().url}>
                            {t('site.nav.signIn')}
                        </FooterLink>
                    </FooterColumn>
                    <FooterColumn title={t('site.footer.company')}>
                        <FooterLink href={about().url}>
                            {t('site.nav.about')}
                        </FooterLink>
                        <FooterLink href={blog().url}>
                            {t('site.nav.blog')}
                        </FooterLink>
                        <FooterLink href={contact().url}>
                            {t('site.footer.contact')}
                        </FooterLink>
                        <FooterLink href={terms().url}>
                            {t('site.footer.terms')}
                        </FooterLink>
                        <FooterLink href={privacy().url}>
                            {t('site.footer.privacy')}
                        </FooterLink>
                    </FooterColumn>
                </div>
                <div className="border-t border-reos-site-ink-muted/20">
                    <div className="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-6 md:flex-row md:items-center md:justify-between md:px-8">
                        <p className="text-sm text-reos-site-ink-muted">
                            {t('site.footer.copyright', {
                                year: new Date().getFullYear(),
                            })}
                        </p>
                        <div
                            role="group"
                            aria-label={t('site.footer.language')}
                            className="flex gap-2"
                        >
                            {supportedLocales.map((value) => (
                                <button
                                    key={value}
                                    type="button"
                                    lang={value}
                                    aria-pressed={locale === value}
                                    onClick={() => updateLocale(value)}
                                    className={cn(
                                        'min-h-12 rounded-reos-pill border px-4 text-base font-medium focus-visible:ring-[3px] focus-visible:ring-reos-site-brass-on-ink focus-visible:outline-none',
                                        locale === value
                                            ? 'border-reos-on-site-ink bg-reos-on-site-ink text-reos-site-ink'
                                            : 'border-reos-site-ink-muted/40 text-reos-on-site-ink hover:border-reos-on-site-ink',
                                    )}
                                >
                                    {localeNames[value]}
                                </button>
                            ))}
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    );
}

function FooterColumn({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <nav aria-label={title} className="space-y-4">
            <p className="font-semibold">{title}</p>
            <ul className="space-y-1">{children}</ul>
        </nav>
    );
}

function FooterLink({ href, children }: { href: string; children: ReactNode }) {
    return (
        <li>
            <Link
                href={href}
                className="inline-flex min-h-10 items-center text-reos-site-ink-muted hover:text-reos-on-site-ink focus-visible:text-reos-on-site-ink"
            >
                {children}
            </Link>
        </li>
    );
}
