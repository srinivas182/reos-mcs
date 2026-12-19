import { Head } from '@inertiajs/react';
import {
    Calendar,
    Database,
    FlaskConical,
    ShieldCheck,
    Users,
} from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { BrandMark } from '@/components/brand-mark';
import { Button } from '@/components/ui/button';
import { decide } from '@/routes/connections/simulator';

type Props = {
    integrationId: string;
    integration: string;
    category?: string;
    csrfToken: string;
    account: string;
    state: string;
    codeChallenge: string;
    redirectUri: string;
};

/**
 * The demo-data stand-in for a tool's sign-in (Simulator mode, B3.1). It is
 * plainly a REOS demo page, never a copy of the tool's own page, and it
 * answers the way the tool would: a code on Allow, access_denied otherwise.
 */
export default function SimulatorSignIn({
    integrationId,
    integration,
    category = 'other',
    csrfToken,
    account,
    state,
    codeChallenge,
    redirectUri,
}: Props) {
    const { t } = useTranslation();
    // What the tool asks to see depends on what kind of tool it is (S23.5 B087).
    const calendar = category === 'calendar_email' || category === 'meetings';
    const people = ['crm', 'contacts', 'leads'].includes(category);
    // Social tools: RealPod posts for you, so it asks for that too (S23.12, B274).
    const social = category === 'social';
    const scope = {
        icon: calendar ? Calendar : people ? Users : Database,
        wants: calendar
            ? t('connections.simulator.readCalendar')
            : people
              ? t('connections.simulator.readContacts')
              : social
                ? t('connections.simulator.publish', { tool: integration })
                : t('connections.simulator.readData', { tool: integration }),
        never: calendar
            ? t('connections.simulator.never')
            : t('connections.simulator.neverRecords'),
    };
    const ScopeIcon = scope.icon;

    return (
        <>
            <Head title={t('connections.simulator.title')} />
            <main className="flex min-h-dvh items-center justify-center bg-background px-4 py-10">
                <div className="w-full max-w-md space-y-6 rounded-reos-lg border border-border bg-card p-8">
                    <div className="flex items-center gap-3">
                        <BrandMark className="size-10" />
                        <span className="inline-flex items-center gap-1.5 rounded-reos-pill bg-reos-tone-warning-bg px-3 py-1 text-sm font-semibold text-reos-tone-warning-fg">
                            <FlaskConical aria-hidden className="size-4" />
                            {t('connections.simulator.eyebrow')}
                        </span>
                    </div>
                    <header className="space-y-2">
                        <h1 className="text-3xl font-bold tracking-tight text-foreground">
                            {t('connections.simulator.title')}
                        </h1>
                        <p className="text-muted-foreground">
                            {t('connections.simulator.body', {
                                tool: integration,
                            })}
                        </p>
                        <p className="font-semibold text-foreground">
                            {t('connections.simulator.account', { account })}
                        </p>
                    </header>
                    <section className="space-y-3">
                        <h2 className="font-semibold text-foreground">
                            {t('connections.simulator.wants')}
                        </h2>
                        <p className="flex items-center gap-3 text-foreground">
                            <ScopeIcon
                                aria-hidden
                                className="size-5 text-primary"
                            />
                            {scope.wants}
                        </p>
                        <p className="flex items-center gap-3 text-muted-foreground">
                            <ShieldCheck
                                aria-hidden
                                className="size-5 text-reos-tone-success-fg"
                            />
                            {scope.never}
                        </p>
                    </section>
                    {/* A full-page post: the answer redirects to the callback address. */}
                    <form
                        method="post"
                        action={decide.url(integrationId)}
                        className="grid gap-3 sm:grid-cols-2"
                    >
                        <input type="hidden" name="_token" value={csrfToken} />
                        <input type="hidden" name="state" value={state} />
                        <input
                            type="hidden"
                            name="code_challenge"
                            value={codeChallenge}
                        />
                        <input
                            type="hidden"
                            name="redirect_uri"
                            value={redirectUri}
                        />
                        <Button
                            type="submit"
                            name="allow"
                            value="0"
                            variant="outline"
                        >
                            {t('connections.simulator.deny')}
                        </Button>
                        <Button type="submit" name="allow" value="1">
                            {t('connections.simulator.allow')}
                        </Button>
                    </form>
                </div>
            </main>
        </>
    );
}
