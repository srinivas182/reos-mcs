import { CircleAlert, CircleCheck, Pause, RotateCcw } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { HealthBoard as Board, HealthIntegration } from './types';

const card = 'space-y-4 rounded-reos-lg border border-border bg-card p-5';
const PARTS = ['database', 'cache', 'queue', 'storage'] as const;

/**
 * Platform health (B18.2, back office; ADR 0094): open alerts first, then
 * services with uptime, queues, errors, what the apps see, and every
 * integration (paused first, then failing).
 */
export function HealthBoard({
    health,
    manageHref,
    onRetry,
}: {
    health: Board;
    manageHref: (id: string) => string;
    /** Puts a failed job back on its queue (S23.13, B314). */
    onRetry?: (id: string) => void;
}) {
    const { t, i18n } = useTranslation();
    const time = (iso: string) =>
        new Date(iso).toLocaleString(i18n.language, {
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
            timeZoneName: 'short',
        });
    const names = Object.fromEntries(
        health.integrations.map((i) => [i.id, i.name]),
    );
    const s = health.services;

    return (
        <div className="space-y-6">
            <section className={card} aria-labelledby="health-alerts">
                <h2 id="health-alerts" className="text-lg font-semibold">
                    {t('health.alertsTitle')}
                </h2>
                {health.alerts.length === 0 ? (
                    <p className="text-body text-muted-foreground">
                        {t('health.noAlerts')}
                    </p>
                ) : (
                    <ul className="space-y-2">
                        {health.alerts.map((a) => (
                            <li
                                key={a.id}
                                className={cn(
                                    'rounded-reos-md px-3 py-2',
                                    a.resolved_at
                                        ? 'bg-reos-tone-neutral-bg text-reos-tone-neutral-fg'
                                        : 'bg-reos-tone-danger-bg text-reos-tone-danger-fg',
                                )}
                            >
                                <p className="font-medium">
                                    {t(`health.alerts.${a.kind}`, {
                                        subject:
                                            a.kind === 'integration'
                                                ? (names[a.subject] ??
                                                  a.subject)
                                                : a.kind === 'service'
                                                  ? t(
                                                        `health.services.parts.${a.subject as (typeof PARTS)[number]}`,
                                                    )
                                                  : a.subject,
                                        detail: a.detail ?? '',
                                    })}
                                </p>
                                <p className="text-body">
                                    {a.resolved_at
                                        ? t('health.resolved', {
                                              time: time(a.resolved_at),
                                          })
                                        : t('health.openSince', {
                                              time: time(a.opened_at),
                                          })}
                                </p>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            <div className="grid gap-6 lg:grid-cols-3">
                <section className={card} aria-labelledby="health-services">
                    <h2 id="health-services" className="text-lg font-semibold">
                        {t('health.services.title')}
                    </h2>
                    <p className="flex items-center gap-2 font-medium">
                        {s.ok === null ? (
                            t('health.services.never')
                        ) : s.ok ? (
                            <>
                                <CircleCheck
                                    aria-hidden
                                    className="size-5 text-reos-tone-success-fg"
                                />
                                {t('health.services.ok')}
                            </>
                        ) : (
                            <>
                                <CircleAlert
                                    aria-hidden
                                    className="size-5 text-reos-tone-danger-fg"
                                />
                                {t('health.services.down')}
                            </>
                        )}
                    </p>
                    <ul className="space-y-1 text-body">
                        {PARTS.filter((p) => s.parts[p]).map((p) => (
                            <li key={p} className="flex justify-between gap-3">
                                <span>{t(`health.services.parts.${p}`)}</span>
                                <span
                                    className={
                                        s.parts[p]!.ok
                                            ? 'text-muted-foreground'
                                            : 'font-semibold text-reos-tone-danger-fg'
                                    }
                                >
                                    {s.parts[p]!.ok
                                        ? t('health.services.ms', {
                                              ms: s.parts[p]!.ms,
                                          })
                                        : t('health.services.failing')}
                                </span>
                            </li>
                        ))}
                    </ul>
                    {s.checked_at ? (
                        <p className="text-body text-muted-foreground">
                            {t('health.services.checked', {
                                time: time(s.checked_at),
                            })}
                        </p>
                    ) : null}
                    {s.uptime_day !== null ? (
                        <p className="text-body">
                            {t('health.services.uptimeDay', {
                                percent: s.uptime_day,
                            })}
                        </p>
                    ) : null}
                    {s.uptime_month !== null ? (
                        <p className="text-body">
                            {t('health.services.uptimeMonth', {
                                percent: s.uptime_month,
                            })}
                        </p>
                    ) : null}
                </section>

                <section className={card} aria-labelledby="health-queues">
                    <h2 id="health-queues" className="text-lg font-semibold">
                        {t('health.queues.title')}
                    </h2>
                    <ul className="space-y-1 text-body">
                        {health.queues.waiting.map((q) => (
                            <li key={q.queue}>
                                {q.size === null
                                    ? t('health.queues.unknown', {
                                          queue: q.queue,
                                      })
                                    : t('health.queues.waiting', {
                                          queue: q.queue,
                                          count: q.size,
                                      })}
                            </li>
                        ))}
                    </ul>
                    <p
                        className={cn(
                            'text-body',
                            health.queues.failed > 0 &&
                                'font-semibold text-reos-tone-warning-fg',
                        )}
                    >
                        {t('health.queues.failed', {
                            count: health.queues.failed,
                        })}
                    </p>
                    {(health.queues.failed_jobs ?? []).length > 0 ? (
                        <div className="space-y-2">
                            <h3 className="text-base font-semibold">
                                {t('health.queues.failedTitle')}
                            </h3>
                            <ul className="divide-y divide-border">
                                {(health.queues.failed_jobs ?? []).map((j) => (
                                    <li
                                        key={j.id}
                                        className="flex flex-wrap items-start justify-between gap-3 py-3"
                                    >
                                        <div className="min-w-0 space-y-1">
                                            <p className="text-body font-medium">
                                                {`${j.job} · ${j.queue} · ${time(j.failed_at)}`}
                                            </p>
                                            <p className="text-sm break-words text-muted-foreground">
                                                {j.error}
                                            </p>
                                        </div>
                                        {onRetry ? (
                                            <Button
                                                variant="outline"
                                                aria-label={t(
                                                    'health.queues.retryJob',
                                                    { job: j.job },
                                                )}
                                                onClick={() => onRetry(j.id)}
                                            >
                                                <RotateCcw aria-hidden />
                                                {t('health.queues.retry')}
                                            </Button>
                                        ) : null}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ) : null}
                </section>

                <section className={card} aria-labelledby="health-errors">
                    <h2 id="health-errors" className="text-lg font-semibold">
                        {t('health.errors.title')}
                    </h2>
                    {health.errors.rate === null ? (
                        <p className="text-body text-muted-foreground">
                            {t('health.errors.none')}
                        </p>
                    ) : (
                        <>
                            <p className="text-title font-semibold">
                                {t('health.errors.rate', {
                                    rate: health.errors.rate,
                                })}
                            </p>
                            <p className="text-body text-muted-foreground">
                                {t('health.errors.line', {
                                    errors: health.errors.errors,
                                    requests: health.errors.requests,
                                })}
                            </p>
                        </>
                    )}
                </section>
            </div>

            <section className={card} aria-labelledby="health-live">
                <h2 id="health-live" className="text-lg font-semibold">
                    {t('health.live.title')}
                </h2>
                <p className="font-medium">
                    {health.live.paused.length === 0
                        ? t('health.live.none')
                        : t('health.live.line', {
                              list: health.live.paused
                                  .map((id) => names[id] ?? id)
                                  .join(', '),
                          })}
                </p>
                <p className="text-body text-muted-foreground">
                    {t('health.live.hint', { ttl: health.live.ttl })}
                </p>
            </section>

            <section className={card} aria-labelledby="health-integrations">
                <h2 id="health-integrations" className="text-lg font-semibold">
                    {t('health.integrations.title')}
                </h2>
                <ul className="divide-y divide-border">
                    {health.integrations.map((i) => (
                        <IntegrationLine
                            key={i.id}
                            row={i}
                            href={manageHref(i.id)}
                            time={time}
                        />
                    ))}
                </ul>
            </section>
        </div>
    );
}

function IntegrationLine({
    row,
    href,
    time,
}: {
    row: HealthIntegration;
    href: string;
    time: (iso: string) => string;
}) {
    const { t } = useTranslation();

    return (
        <li className="grid gap-2 py-3 md:grid-cols-[1fr_auto]">
            <div className="space-y-1">
                <p className="flex flex-wrap items-center gap-2 font-medium">
                    <a
                        className="underline-offset-4 hover:underline"
                        href={href}
                        aria-label={t('health.integrations.manage', {
                            name: row.name,
                        })}
                    >
                        {row.name}
                    </a>
                    <Badge variant="outline">
                        {t(`health.integrations.modes.${row.mode}`)}
                    </Badge>
                    {row.paused ? (
                        <Badge variant="destructive">
                            <Pause aria-hidden className="size-3" />
                            {t(`health.integrations.paused.${row.paused}`)}
                        </Badge>
                    ) : null}
                </p>
                <p className="text-body text-muted-foreground">
                    {row.last_check
                        ? `${t(`health.integrations.outcomes.${row.last_check.outcome}`)} · ${time(row.last_check.at)}`
                        : row.mode === 'simulator'
                          ? t('health.integrations.noCheckSimulator')
                          : t('health.integrations.noCheck')}
                    {row.failures > 0
                        ? ` · ${t('health.integrations.failures', { count: row.failures })}`
                        : ''}
                </p>
            </div>
            <p className="text-body text-muted-foreground md:text-right">
                {t('health.integrations.usageLine', {
                    connections: row.connections,
                    demand: row.demand,
                })}
            </p>
        </li>
    );
}
