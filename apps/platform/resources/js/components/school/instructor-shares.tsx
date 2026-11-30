import { Users } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { putJson } from '@/lib/content';

export type InstructorShare = {
    user_id: number;
    name: string;
    /** Their own share, or null for the school's default. */
    share: number | null;
    effective: number;
};

/**
 * A share per instructor (C21.7): each instructor's share of paid
 * sessions, their own or the school's default. A change pays from the
 * next sale, and shows on their earnings.
 */
export function InstructorShares({
    instructors,
    fallback,
    url,
}: {
    instructors: InstructorShare[];
    /** The school's default share. */
    fallback: number;
    /** Where one instructor's share is saved. */
    url: (id: number) => string;
}) {
    const { t } = useTranslation();
    const ids = useId();
    const [rows, setRows] = useState(instructors);
    const [draft, setDraft] = useState<Record<number, string>>(
        Object.fromEntries(
            instructors.map((r) => [
                r.user_id,
                r.share === null ? '' : String(r.share),
            ]),
        ),
    );
    const [busy, setBusy] = useState<number | null>(null);
    const [error, setError] = useState<string | null>(null);

    const save = async (id: number, percent: number | null) => {
        setBusy(id);
        setError(null);
        try {
            const { data } = await putJson<{ data: InstructorShare[] }>(
                url(id),
                { percent },
            );
            setRows(data);
            setDraft({
                ...draft,
                [id]: percent === null ? '' : String(percent),
            });
            toast.success(t('schoolSettings.shares.saved'));
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));
        } finally {
            setBusy(null);
        }
    };

    return (
        <section
            aria-labelledby={`${ids}-title`}
            className="max-w-3xl space-y-4 rounded-reos-lg border border-border bg-card p-5"
        >
            <div className="space-y-1">
                <h2 id={`${ids}-title`} className="text-lg font-semibold">
                    {t('schoolSettings.shares.title')}
                </h2>
                <p className="text-body text-muted-foreground">
                    {t('schoolSettings.shares.purpose', { percent: fallback })}
                </p>
            </div>
            {rows.length === 0 ? (
                <EmptyState
                    icon={Users}
                    title={t('schoolSettings.shares.none')}
                    description={t('schoolSettings.shares.noneHint')}
                />
            ) : (
                <ul className="space-y-3">
                    {rows.map((r) => (
                        <li
                            key={r.user_id}
                            className="grid gap-3 sm:grid-cols-[1fr_10rem_auto_auto] sm:items-end"
                        >
                            <div>
                                <p className="text-base font-semibold">
                                    {r.name}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {r.share === null
                                        ? t(
                                              'schoolSettings.shares.usesDefault',
                                              { percent: r.effective },
                                          )
                                        : t('schoolSettings.shares.own', {
                                              percent: r.effective,
                                          })}
                                </p>
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor={`${ids}-${r.user_id}`}>
                                    {t('schoolSettings.shares.label', {
                                        name: r.name,
                                    })}
                                </Label>
                                <Input
                                    id={`${ids}-${r.user_id}`}
                                    type="number"
                                    min={50}
                                    max={100}
                                    value={draft[r.user_id] ?? ''}
                                    placeholder={String(fallback)}
                                    onChange={(e) =>
                                        setDraft({
                                            ...draft,
                                            [r.user_id]: e.target.value,
                                        })
                                    }
                                />
                            </div>
                            <Button
                                disabled={
                                    busy !== null ||
                                    (draft[r.user_id] ?? '') === ''
                                }
                                onClick={() =>
                                    void save(
                                        r.user_id,
                                        Number(draft[r.user_id]),
                                    )
                                }
                            >
                                {t('schoolSettings.shares.save')}
                            </Button>
                            {r.share !== null ? (
                                <Button
                                    variant="outline"
                                    disabled={busy !== null}
                                    onClick={() => void save(r.user_id, null)}
                                >
                                    {t('schoolSettings.shares.reset')}
                                </Button>
                            ) : null}
                        </li>
                    ))}
                </ul>
            )}
            <InputError message={error ?? undefined} />
        </section>
    );
}
