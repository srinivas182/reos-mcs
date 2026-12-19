import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { FileX2 } from 'lucide-react';
import type { ReadyRow } from './reporting-types';

/**
 * Completions TREC rejected (A18.2, school admin screen 51): TREC's reason,
 * a corrected licence number for the next batch, and Ask the student to
 * check their licence in REOS.
 */
export function RejectedFixes({
    rows,
    onFix,
    onAsk,
}: {
    rows: ReadyRow[];
    onFix: (row: ReadyRow, number: string) => void;
    onAsk: (row: ReadyRow) => void;
}) {
    const { t, i18n } = useTranslation();
    const ids = useId();
    const [numbers, setNumbers] = useState<Record<number, string>>({});

    if (rows.length === 0) {
        return (
            <EmptyState
                icon={FileX2}
                title={t('ce.reports.emptyRejected.title')}
                description={t('ce.reports.emptyRejected.body')}
            />
        );
    }

    return (
        <ul className="divide-y divide-border rounded-reos-lg border border-border bg-card">
            {rows.map((row) => (
                <li key={row.completion} className="space-y-3 p-4">
                    <div>
                        <p className="font-medium">
                            {row.student} · {row.course}
                        </p>
                        <p className="text-body text-destructive">
                            {row.rejected}
                        </p>
                        {row.fixed ? (
                            <p className="text-body text-muted-foreground">
                                {t('ce.reports.fix.fixed')}
                            </p>
                        ) : null}
                    </div>
                    <form
                        className="flex flex-wrap items-end gap-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            onFix(row, numbers[row.completion] ?? '');
                        }}
                    >
                        <div className="space-y-2">
                            <Label htmlFor={`${ids}-${row.completion}`}>
                                {t('ce.reports.fix.label', {
                                    name: row.student,
                                })}
                            </Label>
                            <Input
                                id={`${ids}-${row.completion}`}
                                inputMode="numeric"
                                aria-describedby={`${ids}-hint`}
                                value={
                                    numbers[row.completion] ??
                                    (row.fixed ? (row.licence ?? '') : '')
                                }
                                onChange={(e) =>
                                    setNumbers({
                                        ...numbers,
                                        [row.completion]: e.target.value,
                                    })
                                }
                            />
                        </div>
                        <Button type="submit" variant="outline">
                            {t('ce.reports.fix.save')}
                        </Button>
                        {row.asked_at ? (
                            <span className="inline-flex min-h-12 items-center text-body text-muted-foreground">
                                {t('ce.reports.ask.asked', {
                                    date: new Date(
                                        row.asked_at,
                                    ).toLocaleDateString(i18n.language, {
                                        month: 'short',
                                        day: 'numeric',
                                    }),
                                })}
                            </span>
                        ) : (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => onAsk(row)}
                            >
                                {t('ce.reports.ask.button', {
                                    name: row.student,
                                })}
                            </Button>
                        )}
                    </form>
                </li>
            ))}
            <li className="p-4">
                <p
                    id={`${ids}-hint`}
                    className="text-body text-muted-foreground"
                >
                    {t('ce.reports.fix.hint')}
                </p>
            </li>
        </ul>
    );
}
