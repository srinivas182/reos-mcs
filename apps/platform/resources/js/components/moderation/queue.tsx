import { ShieldCheck } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { Decision, ModerationRow } from './types';

const card = 'space-y-4 rounded-reos-lg border border-border bg-card p-5';

/**
 * Moderation (B18.1a, back office): reported ratings waiting for REOS's
 * decision, oldest first, and recent decisions. Keep needs no note;
 * Remove needs one the person who reported sees.
 */
export function ModerationQueue({
    waiting,
    decided,
    onDecide,
    errors = {},
}: {
    waiting: ModerationRow[];
    decided: ModerationRow[];
    onDecide: (
        row: ModerationRow,
        decision: Decision,
        done: () => void,
    ) => void;
    errors?: { note?: string; decision?: string };
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState<string | null>(null);

    return (
        <div className="space-y-6">
            <section className={card} aria-labelledby="moderation-waiting">
                <h2 id="moderation-waiting" className="text-lg font-semibold">
                    {t('moderation.waiting')}
                </h2>
                {waiting.length === 0 ? (
                    <EmptyState
                        icon={ShieldCheck}
                        title={t('moderation.empty.title')}
                        description={t('moderation.empty.description')}
                    />
                ) : (
                    <ul className="divide-y divide-border">
                        {waiting.map((row) => (
                            <li key={row.id} className="space-y-3 py-4">
                                <Item row={row} />
                                {open === row.id ? (
                                    <DecisionForm
                                        row={row}
                                        errors={errors}
                                        onCancel={() => setOpen(null)}
                                        onSave={(d) =>
                                            onDecide(row, d, () =>
                                                setOpen(null),
                                            )
                                        }
                                    />
                                ) : (
                                    <div className="flex flex-wrap gap-3">
                                        <Button
                                            variant="outline"
                                            onClick={() =>
                                                onDecide(
                                                    row,
                                                    {
                                                        decision: 'keep',
                                                        note: '',
                                                    },
                                                    () => undefined,
                                                )
                                            }
                                        >
                                            {t('moderation.keep')}
                                        </Button>
                                        <Button
                                            variant="destructive"
                                            onClick={() => setOpen(row.id)}
                                        >
                                            {t('moderation.remove')}
                                        </Button>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </section>
            {decided.length > 0 ? (
                <section className={card} aria-labelledby="moderation-decided">
                    <h2
                        id="moderation-decided"
                        className="text-lg font-semibold"
                    >
                        {t('moderation.decidedTitle')}
                    </h2>
                    <ul className="divide-y divide-border">
                        {decided.map((row) => (
                            <li key={row.id} className="space-y-2 py-4">
                                <Item row={row} />
                                {row.note ? (
                                    <p className="text-body text-muted-foreground">
                                        {row.note}
                                    </p>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </section>
            ) : null}
        </div>
    );
}

function Item({ row }: { row: ModerationRow }) {
    const { t, i18n } = useTranslation();

    return (
        <div className="space-y-1">
            <div className="flex flex-wrap items-center gap-2">
                <Badge variant="outline">
                    {t(`moderation.kinds.${row.kind}`)}
                </Badge>
                {row.decision ? (
                    <Badge
                        variant={
                            row.decision === 'removed'
                                ? 'destructive'
                                : 'secondary'
                        }
                    >
                        {t(`moderation.decisions.${row.decision}`)}
                    </Badge>
                ) : null}
                <span className="text-body text-muted-foreground">
                    {t('moderation.rating', {
                        rating: row.rating.toLocaleString(i18n.language),
                    })}
                </span>
            </div>
            <p className="font-medium">
                {t('moderation.about', { name: row.about })} ·{' '}
                {t('moderation.by', { name: row.author })}
            </p>
            {row.text ? <p>{row.text}</p> : null}
            {row.reason ? (
                <p className="text-body text-reos-tone-warning-fg">
                    {t('moderation.reason', { reason: row.reason })}
                </p>
            ) : null}
        </div>
    );
}

function DecisionForm({
    row,
    errors,
    onSave,
    onCancel,
}: {
    row: ModerationRow;
    errors: { note?: string; decision?: string };
    onSave: (d: Decision) => void;
    onCancel: () => void;
}) {
    const { t } = useTranslation();
    const id = useId();
    const [note, setNote] = useState('');

    return (
        <form
            className="space-y-3"
            aria-label={t('moderation.remove')}
            onSubmit={(e) => {
                e.preventDefault();
                onSave({ decision: 'remove', note: note.trim() });
            }}
        >
            <Label htmlFor={`${id}-${row.id}`}>{t('moderation.note')}</Label>
            <Textarea
                id={`${id}-${row.id}`}
                value={note}
                required
                maxLength={500}
                aria-describedby={`${id}-hint`}
                onChange={(e) => setNote(e.target.value)}
            />
            <p id={`${id}-hint`} className="text-body text-muted-foreground">
                {t('moderation.noteHint')}
            </p>
            <InputError message={errors.note ?? errors.decision} />
            <div className="flex flex-wrap gap-3">
                <Button type="submit" variant="destructive">
                    {t('moderation.save')}
                </Button>
                <Button type="button" variant="outline" onClick={onCancel}>
                    {t('moderation.cancel')}
                </Button>
            </div>
        </form>
    );
}
