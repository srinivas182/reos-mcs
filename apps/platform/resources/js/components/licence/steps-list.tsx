import { CheckCircle2, ChevronDown, Circle, ExternalLink } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { dayText, type Journey } from '@/components/licence/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/**
 * The state's steps (screen 16): what to do, the regulator's page, and the
 * candidate's own check-off with its date. The exam checks itself off once
 * both portions are passed. The current step is open and marked; the rest
 * fold away.
 */
export function StepsList({
    steps,
    onCheck,
}: {
    steps: Journey['steps'];
    onCheck: (code: string, done: boolean, on?: string) => void;
}) {
    const { t, i18n } = useTranslation();

    // The first step not done yet is the current one: it opens; the others
    // stay folded so the page is short (S23.11, Usha 10).
    const current = steps.findIndex((s) => s.done_on === null);

    return (
        <ol className="space-y-3">
            {steps.map((step, i) => {
                const done = step.done_on !== null;
                const Icon = done ? CheckCircle2 : Circle;
                const isCurrent = i === current;

                return (
                    <li key={step.code}>
                        <details
                            open={isCurrent}
                            className={cn(
                                'group rounded-reos-lg border bg-card',
                                isCurrent
                                    ? 'border-primary ring-1 ring-primary'
                                    : 'border-border',
                            )}
                        >
                            <summary className="flex min-h-touch cursor-pointer list-none items-start gap-3 p-4 [&::-webkit-details-marker]:hidden">
                                <Icon
                                    aria-hidden
                                    className={
                                        done
                                            ? 'mt-0.5 size-6 shrink-0 text-reos-tone-success-fg'
                                            : 'mt-0.5 size-6 shrink-0 text-muted-foreground'
                                    }
                                />
                                <span className="min-w-0 flex-1 space-y-1">
                                    <span className="block text-base font-semibold">
                                        {t('licence.stepNumber', {
                                            number: i + 1,
                                            title: step.title,
                                        })}
                                    </span>
                                    {isCurrent ? (
                                        <span className="block text-sm font-medium text-primary">
                                            {t('licence.currentStep')}
                                        </span>
                                    ) : null}
                                    {done && step.done_on ? (
                                        <span className="block text-sm font-medium text-reos-tone-success-fg">
                                            {step.auto
                                                ? t('licence.doneAuto', {
                                                      date: dayText(
                                                          step.done_on,
                                                          i18n.language,
                                                      ),
                                                  })
                                                : t('licence.doneOn', {
                                                      date: dayText(
                                                          step.done_on,
                                                          i18n.language,
                                                      ),
                                                  })}
                                        </span>
                                    ) : null}
                                </span>
                                <ChevronDown
                                    aria-hidden
                                    className="mt-0.5 size-5 shrink-0 text-muted-foreground transition-transform group-open:rotate-180"
                                />
                            </summary>
                            <div className="space-y-3 px-4 pb-4 sm:pl-13">
                                <p className="text-base text-muted-foreground">
                                    {step.detail}
                                </p>
                                {step.progress ? (
                                    <div className="space-y-1">
                                        <p className="text-base font-medium">
                                            {t('licence.hoursDone', {
                                                done: step.progress.done.toLocaleString(
                                                    i18n.language,
                                                ),
                                                needed: step.progress.needed,
                                            })}
                                        </p>
                                        {/* Why it differs from Learn's percent (S23.15, B332). */}
                                        <p className="text-sm text-muted-foreground">
                                            {t('licence.hoursHint')}
                                        </p>
                                        <div
                                            className="h-2 w-full max-w-sm overflow-hidden rounded-reos-pill bg-muted"
                                            role="progressbar"
                                            aria-label={t('licence.hoursLabel')}
                                            aria-valuemin={0}
                                            aria-valuemax={step.progress.needed}
                                            aria-valuenow={step.progress.done}
                                        >
                                            <div
                                                className="h-full bg-primary"
                                                style={{
                                                    width: `${Math.min(100, (100 * step.progress.done) / Math.max(1, step.progress.needed))}%`,
                                                }}
                                            />
                                        </div>
                                    </div>
                                ) : null}
                                {/* The official page sits under the text on every step (S23.11, Usha 8). */}
                                {step.url ? (
                                    <a
                                        href={step.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        aria-label={`${t(
                                            'licence.officialPage',
                                            {
                                                site: siteOf(step.url),
                                            },
                                        )} · ${step.title}`}
                                        className="inline-flex min-h-touch items-center gap-2 font-medium text-primary underline-offset-4 hover:underline"
                                    >
                                        <ExternalLink
                                            aria-hidden
                                            className="size-5"
                                        />
                                        {t('licence.officialPage', {
                                            site: siteOf(step.url),
                                        })}
                                    </a>
                                ) : null}
                                {step.auto ? null : (
                                    <div className="flex flex-wrap items-end gap-3">
                                        <div className="grid gap-2">
                                            <Label
                                                htmlFor={`step-${step.code}`}
                                            >
                                                {t('licence.doneOnLabel')}
                                            </Label>
                                            <Input
                                                id={`step-${step.code}`}
                                                type="date"
                                                // Each step named for screen readers (S23.8, B162).
                                                aria-label={t(
                                                    'licence.doneOnFor',
                                                    { title: step.title },
                                                )}
                                                className="w-48"
                                                value={step.done_on ?? ''}
                                                onChange={(e) =>
                                                    e.target.value
                                                        ? onCheck(
                                                              step.code,
                                                              true,
                                                              e.target.value,
                                                          )
                                                        : undefined
                                                }
                                            />
                                        </div>
                                        <Button
                                            variant={
                                                done ? 'outline' : 'default'
                                            }
                                            aria-label={
                                                done
                                                    ? undefined
                                                    : t('licence.markDoneFor', {
                                                          title: step.title,
                                                      })
                                            }
                                            onClick={() =>
                                                onCheck(step.code, !done)
                                            }
                                        >
                                            {done
                                                ? t('licence.undo', {
                                                      title: step.title,
                                                  })
                                                : t('licence.markDone')}
                                        </Button>
                                    </div>
                                )}
                            </div>
                        </details>
                    </li>
                );
            })}
        </ol>
    );
}

/** "trec.texas.gov" from a link, or the link itself if it can't be read. */
function siteOf(url: string): string {
    try {
        return new URL(url).hostname.replace(/^www\./, '');
    } catch {
        return url;
    }
}
