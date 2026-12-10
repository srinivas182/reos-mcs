import { Link } from '@inertiajs/react';
import { ChevronDown, MapPin, Menu } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { BrandMark } from '@/components/brand-mark';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { LiveStates } from '@/lib/live-states';
import {
    Sheet,
    SheetContent,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { audience, dashboard, home, login } from '@/routes';
import { about, blog, pricing } from '@/routes/site';

export const AUDIENCES = [
    'candidates',
    'agents',
    'brokerages',
    'schools',
    'associations',
    'service-providers',
] as const;

export type Audience = (typeof AUDIENCES)[number];

/**
 * The public site's top bar (web journey screen 1): REOS, the navigation by
 * audience (one "Solutions" menu, so the bar never wraps), pricing, about, the
 * state chip, Sign in and Get started. Signed-in visitors get "Go to
 * dashboard" instead. On small screens everything moves into a sheet.
 */
export function PublicHeader({
    name,
    liveStates,
    signedIn,
}: {
    /** The product name next to the mark ("RealPod"). */
    name: string;
    /** The live states, for the state chip; none hides the chip. */
    liveStates?: LiveStates;
    signedIn: boolean;
}) {
    const { t } = useTranslation();

    const links = AUDIENCES.map((key) => (
        <Link
            key={key}
            href={audience(key)}
            className="rounded-reos-sm px-2 py-2 text-base whitespace-nowrap text-muted-foreground hover:text-foreground"
        >
            {t(`site.nav.${key}`)}
        </Link>
    ));

    return (
        <header className="sticky top-0 z-40 border-b border-border bg-background/90 backdrop-blur supports-[backdrop-filter]:bg-background/75">
            <div className="mx-auto flex min-h-18 max-w-7xl items-center gap-3 px-4 py-3 sm:gap-6 md:px-8">
                <Link
                    href={home()}
                    className="flex items-center gap-3 text-lg font-bold text-foreground"
                >
                    <BrandMark className="size-10" />
                    <span className="max-[359px]:sr-only">{name}</span>
                </Link>

                <nav
                    aria-label={t('site.nav.label')}
                    className="hidden flex-1 items-center gap-1 lg:flex"
                >
                    <DropdownMenu>
                        <DropdownMenuTrigger className="inline-flex min-h-12 items-center gap-1 rounded-reos-sm px-3 text-base font-medium whitespace-nowrap text-muted-foreground hover:text-foreground">
                            {t('site.nav.solutions')}
                            <ChevronDown aria-hidden className="size-4" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="start"
                            aria-label={t('site.nav.solutionsLabel')}
                            className="min-w-64"
                        >
                            {AUDIENCES.map((key) => (
                                <DropdownMenuItem
                                    key={key}
                                    asChild
                                    className="min-h-12 text-base"
                                >
                                    <Link href={audience(key)}>
                                        {t(`site.nav.${key}`)}
                                    </Link>
                                </DropdownMenuItem>
                            ))}
                        </DropdownMenuContent>
                    </DropdownMenu>
                    <Link
                        href={pricing()}
                        className="inline-flex min-h-12 items-center rounded-reos-sm px-3 text-base font-medium whitespace-nowrap text-muted-foreground hover:text-foreground"
                    >
                        {t('site.nav.pricing')}
                    </Link>
                    <Link
                        href={about()}
                        className="inline-flex min-h-12 items-center rounded-reos-sm px-3 text-base font-medium whitespace-nowrap text-muted-foreground hover:text-foreground"
                    >
                        {t('site.nav.about')}
                    </Link>
                    <Link
                        href={blog()}
                        className="inline-flex min-h-12 items-center rounded-reos-sm px-3 text-base font-medium whitespace-nowrap text-muted-foreground hover:text-foreground"
                    >
                        {t('site.nav.blog')}
                    </Link>
                </nav>

                <div className="ml-auto flex items-center gap-2 sm:gap-3">
                    {liveStates && liveStates.count > 0 ? (
                        <span
                            className="hidden items-center gap-1.5 rounded-reos-pill bg-muted px-3 py-1 text-sm font-medium whitespace-nowrap text-foreground sm:inline-flex"
                            title={t('site.nav.statesChipLabel', {
                                states: liveStates.list,
                            })}
                        >
                            <MapPin aria-hidden className="size-4" />
                            {liveStates.single ??
                                t('site.nav.statesChip', {
                                    count: liveStates.count,
                                })}
                        </span>
                    ) : null}
                    {signedIn ? (
                        <Button asChild>
                            <Link href={dashboard()}>
                                {t('site.nav.dashboard')}
                            </Link>
                        </Button>
                    ) : (
                        <>
                            <Button
                                asChild
                                variant="ghost"
                                className="hidden whitespace-nowrap sm:inline-flex"
                            >
                                <Link href={login()}>
                                    {t('site.nav.signIn')}
                                </Link>
                            </Button>
                            <Button asChild className="whitespace-nowrap">
                                <Link href={`${home().url}#roles`}>
                                    {t('site.nav.getStarted')}
                                </Link>
                            </Button>
                        </>
                    )}
                    <Sheet>
                        <SheetTrigger asChild>
                            <Button
                                variant="outline"
                                size="icon"
                                className="lg:hidden"
                                aria-label={t('site.nav.menu')}
                            >
                                <Menu aria-hidden />
                            </Button>
                        </SheetTrigger>
                        <SheetContent side="right" className="p-6">
                            <SheetTitle>{t('site.nav.menu')}</SheetTitle>
                            <nav
                                aria-label={t('site.nav.label')}
                                className="mt-4 flex flex-col gap-1"
                            >
                                {links}
                                <Link
                                    href={pricing()}
                                    className="px-2 py-2 text-base text-muted-foreground hover:text-foreground"
                                >
                                    {t('site.nav.pricing')}
                                </Link>
                                <Link
                                    href={about()}
                                    className="px-2 py-2 text-base text-muted-foreground hover:text-foreground"
                                >
                                    {t('site.nav.about')}
                                </Link>
                                <Link
                                    href={blog()}
                                    className="px-2 py-2 text-base text-muted-foreground hover:text-foreground"
                                >
                                    {t('site.nav.blog')}
                                </Link>
                                {signedIn ? null : (
                                    <Link
                                        href={login()}
                                        className="px-2 py-2 text-base font-semibold text-foreground"
                                    >
                                        {t('site.nav.signIn')}
                                    </Link>
                                )}
                            </nav>
                        </SheetContent>
                    </Sheet>
                </div>
            </div>
        </header>
    );
}
