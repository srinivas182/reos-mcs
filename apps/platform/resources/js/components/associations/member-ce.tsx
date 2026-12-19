import { BellRing, FileCheck2 } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { postJson } from '@/lib/content';
import type { CeState, MemberCe } from './types';

const STATES: CeState[] = [
    'overdue',
    'behind',
    'on_track',
    'done',
    'no_licence',
    'not_linked',
];

function useStateLabel() {
    const { t } = useTranslation();

    return (s: string): string => {
        switch (s) {
            case 'done':
                return t('associations.ce.states.done');
            case 'on_track':
                return t('associations.ce.states.on_track');
            case 'behind':
                return t('associations.ce.states.behind');
            case 'overdue':
                return t('associations.ce.states.overdue');
            case 'no_licence':
                return t('associations.ce.states.no_licence');
            default:
                return t('associations.ce.states.not_linked');
        }
    };
}

/**
 * Member CE (A18.1a, association journey): CE across linked members, most
 * urgent first, with a nudge to everyone behind or to one member.
 */
export function MemberCePanel({
    ce,
    filter,
    nudgeUrl,
    onFilter,
    onChanged,
}: {
    ce: MemberCe;
    filter: string | null;
    nudgeUrl: string;
    onFilter: (state: string | null) => void;
    onChanged: () => void;
}) {
    const { t, i18n } = useTranslation();
    const label = useStateLabel();
    const [busy, setBusy] = useState(false);
    const [confirming, setConfirming] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const day = (d: string) =>
        new Date(d.length === 10 ? `${d}T12:00:00` : d).toLocaleDateString(
            i18n.language,
            { month: 'short', day: 'numeric', year: 'numeric' },
        );
    const nudge = async (ids: number[] | null) => {
        setBusy(true);
        setError(null);
        try {
            const r = await postJson<{
                data: { sent: number; skipped: number };
            }>(nudgeUrl, ids === null ? {} : { member_ids: ids });
            toast.success(t('associations.ce.nudgedResult', r.data));
            onChanged();
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="space-y-6">
            <ul className="grid gap-3 sm:grid-cols-3 xl:grid-cols-6">
                {STATES.map((s) => (
                    <li key={s}>
                        <button
                            type="button"
                            aria-pressed={filter === s}
                            onClick={() => onFilter(filter === s ? null : s)}
                            className="w-full rounded-reos-lg border border-border bg-card p-4 text-left aria-pressed:border-primary aria-pressed:ring-2 aria-pressed:ring-ring"
                        >
                            <span className="block text-body text-muted-foreground">
                                {label(s)}
                            </span>
                            <span className="block text-2xl font-semibold">
                                {ce.counts[s]}
                            </span>
                        </button>
                    </li>
                ))}
            </ul>
            <div className="flex flex-wrap items-center gap-3">
                {/* Emails can't be taken back, so it asks once more, naming how many (S23.13, B313). */}
                {confirming ? (
                    <span className="flex flex-wrap items-center gap-2">
                        <span className="text-base">
                            {t('associations.ce.nudgeAllSure', {
                                count: ce.counts.behind + ce.counts.overdue,
                            })}
                        </span>
                        <Button
                            disabled={busy}
                            onClick={() => {
                                setConfirming(false);
                                void nudge(null);
                            }}
                        >
                            {t('associations.ce.nudgeAllYes')}
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => setConfirming(false)}
                        >
                            {t('associations.ce.nudgeAllKeep')}
                        </Button>
                    </span>
                ) : (
                    <Button
                        disabled={
                            busy || ce.counts.behind + ce.counts.overdue === 0
                        }
                        onClick={() => setConfirming(true)}
                    >
                        <BellRing aria-hidden />
                        {t('associations.ce.nudgeAll')}
                    </Button>
                )}
                {filter !== null ? (
                    <Button variant="outline" onClick={() => onFilter(null)}>
                        {t('associations.ce.filterAll')}
                    </Button>
                ) : null}
            </div>
            <InputError message={error ?? undefined} />
            {ce.members.length === 0 ? (
                <EmptyState
                    icon={FileCheck2}
                    title={t('associations.ce.empty')}
                    description={t('associations.ce.emptyHint')}
                />
            ) : (
                <ul className="divide-y divide-border rounded-reos-lg border border-border bg-card">
                    {ce.members.map((m) => (
                        <li
                            key={m.id}
                            className="flex flex-wrap items-center justify-between gap-3 p-4"
                        >
                            <div>
                                <p className="font-medium">{m.name}</p>
                                <p className="text-body text-muted-foreground">
                                    {[
                                        label(m.ce),
                                        m.hours_required > 0
                                            ? t('associations.ce.hours', {
                                                  done: m.hours_done,
                                                  required: m.hours_required,
                                              })
                                            : null,
                                        m.due_on
                                            ? t('associations.ce.due', {
                                                  date: day(m.due_on),
                                              })
                                            : null,
                                        m.office_name,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </p>
                            </div>
                            {m.ce === 'behind' ||
                            m.ce === 'overdue' ||
                            m.ce === 'on_track' ? (
                                m.nudged_at !== null ? (
                                    <span className="text-body text-muted-foreground">
                                        {t('associations.ce.nudged', {
                                            date: day(m.nudged_at),
                                        })}
                                    </span>
                                ) : (
                                    <Button
                                        variant="outline"
                                        disabled={busy}
                                        onClick={() => void nudge([m.id])}
                                    >
                                        {t('associations.ce.nudge', {
                                            name: m.name,
                                        })}
                                    </Button>
                                )
                            ) : null}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
