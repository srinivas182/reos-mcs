import { BadgeCheck } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import type {
    CertBoard,
    CertLevel,
    CertRow,
    CertRun,
    ReviewStatus,
} from './types';

const card = 'space-y-4 rounded-reos-lg border border-border bg-card p-5';
const select =
    'h-12 w-full rounded-reos-md border border-input bg-background px-3 text-base';
const LEVELS: CertLevel[] = ['simulator', 'sandbox', 'live'];
const STATUSES: ReviewStatus[] = [
    'not_needed',
    'not_started',
    'submitted',
    'in_review',
    'changes_requested',
    'approved',
];
const tone = {
    passed: 'text-reos-tone-success-fg',
    failed: 'font-semibold text-reos-tone-danger-fg',
    skipped: 'text-muted-foreground',
} as const;

export type ReviewValues = CertRow['review'];

/**
 * Integration certification (B18.3, back office from Integrations; ADR
 * 0095): each connector's latest run per level with every step, Run, and
 * the partner review tracked to approval.
 */
export function CertificationBoard({
    board,
    onRun,
    onReview,
}: {
    board: CertBoard;
    onRun: (row: CertRow, level: CertLevel, connection: number | null) => void;
    onReview: (row: CertRow, values: ReviewValues) => void;
}) {
    const { t } = useTranslation();

    if (board.rows.length === 0) {
        return (
            <EmptyState
                icon={BadgeCheck}
                title={t('certification.empty.title')}
                description={t('certification.empty.description')}
            />
        );
    }

    return (
        <div className="space-y-6">
            <p className="text-title font-semibold">
                {t('certification.totals', board.totals)}
            </p>
            <ul className="space-y-6">
                {board.rows.map((row) => (
                    <Integration
                        key={row.id}
                        row={row}
                        onRun={onRun}
                        onReview={onReview}
                    />
                ))}
            </ul>
        </div>
    );
}

function Integration({
    row,
    onRun,
    onReview,
}: {
    row: CertRow;
    onRun: (row: CertRow, level: CertLevel, connection: number | null) => void;
    onReview: (row: CertRow, values: ReviewValues) => void;
}) {
    const { t } = useTranslation();
    const id = useId();

    return (
        <li className={card} aria-labelledby={`${id}-name`}>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 id={`${id}-name`} className="text-lg font-semibold">
                    {row.name}
                </h2>
                <Badge
                    variant={
                        row.certified === 'pilot'
                            ? 'default'
                            : row.certified === 'simulator'
                              ? 'secondary'
                              : 'outline'
                    }
                >
                    {t(`certification.certified.${row.certified ?? 'none'}`)}
                </Badge>
            </div>
            <div className="grid gap-4 lg:grid-cols-3">
                {LEVELS.map((level) => (
                    <Level
                        key={level}
                        row={row}
                        level={level}
                        run={row.runs[level]}
                        onRun={onRun}
                    />
                ))}
            </div>
            <Review row={row} onSave={(v) => onReview(row, v)} />
        </li>
    );
}

function Level({
    row,
    level,
    run,
    onRun,
}: {
    row: CertRow;
    level: CertLevel;
    run: CertRun | null;
    onRun: (row: CertRow, level: CertLevel, connection: number | null) => void;
}) {
    const { t, i18n } = useTranslation();
    const id = useId();
    const pilots = row.pilots.filter((p) => p.mode === level);
    const [pilot, setPilot] = useState<string>(
        pilots[0] ? String(pilots[0].id) : '',
    );
    const levelName = t(`certification.levels.${level}`);

    return (
        <div
            role="group"
            className="space-y-3 rounded-reos-md border border-border p-4"
            aria-labelledby={`${id}-level`}
        >
            <h3 id={`${id}-level`} className="font-semibold">
                {levelName}
            </h3>
            {run ? (
                <>
                    <p className="text-body">
                        {t('certification.lastRun', {
                            status: t(`certification.outcomes.${run.status}`),
                            time: run.at
                                ? new Date(run.at).toLocaleString(
                                      i18n.language,
                                      {
                                          month: 'short',
                                          day: 'numeric',
                                          hour: 'numeric',
                                          minute: '2-digit',
                                      },
                                  )
                                : '',
                            by: run.by ?? t('certification.system'),
                        })}
                    </p>
                    <ol className="space-y-1 text-body">
                        {run.steps.map((s) => (
                            <li key={s.step}>
                                <span className={cn(tone[s.outcome])}>
                                    {t(`certification.steps.${s.step}`)}:{' '}
                                    {t(`certification.outcomes.${s.outcome}`)}
                                </span>
                                {s.detail ? (
                                    <span className="block text-muted-foreground">
                                        {s.detail}
                                    </span>
                                ) : null}
                            </li>
                        ))}
                    </ol>
                </>
            ) : (
                <p className="text-body text-muted-foreground">
                    {t('certification.notRun')}
                </p>
            )}
            {level !== 'simulator' && pilots.length === 0 ? (
                <p className="text-body text-muted-foreground">
                    {t('certification.noPilot', { level: levelName })}
                </p>
            ) : (
                <>
                    {level !== 'simulator' ? (
                        <div className="space-y-2">
                            <Label htmlFor={`${id}-pilot`}>
                                {t('certification.pilotAccount')}
                            </Label>
                            <select
                                id={`${id}-pilot`}
                                className={select}
                                value={pilot}
                                onChange={(e) => setPilot(e.target.value)}
                            >
                                {pilots.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.label ?? p.id}
                                    </option>
                                ))}
                            </select>
                        </div>
                    ) : null}
                    <Button
                        variant="outline"
                        aria-label={t('certification.runFor', {
                            name: row.name,
                            level: levelName,
                        })}
                        onClick={() =>
                            onRun(
                                row,
                                level,
                                level === 'simulator' ? null : Number(pilot),
                            )
                        }
                    >
                        {t('certification.run', { level: levelName })}
                    </Button>
                </>
            )}
        </div>
    );
}

function Review({
    row,
    onSave,
}: {
    row: CertRow;
    onSave: (values: ReviewValues) => void;
}) {
    const { t } = useTranslation();
    const id = useId();
    const [v, setV] = useState<ReviewValues>(row.review);
    const field = (
        key: 'reference' | 'submitted_on' | 'decided_on',
        label: string,
        type = 'text',
    ) => (
        <div className="space-y-2">
            <Label htmlFor={`${id}-${key}`}>{label}</Label>
            <Input
                id={`${id}-${key}`}
                type={type}
                value={v[key] ?? ''}
                onChange={(e) => setV({ ...v, [key]: e.target.value || null })}
            />
        </div>
    );

    return (
        <form
            className="space-y-3"
            aria-label={`${t('certification.review.title')} · ${row.name}`}
            onSubmit={(e) => {
                e.preventDefault();
                onSave(v);
            }}
        >
            <h3 className="font-semibold">{t('certification.review.title')}</h3>
            <div className="grid gap-3 md:grid-cols-4">
                <div className="space-y-2">
                    <Label htmlFor={`${id}-status`}>
                        {t('certification.review.status')}
                    </Label>
                    <select
                        id={`${id}-status`}
                        className={select}
                        value={v.status}
                        onChange={(e) =>
                            setV({
                                ...v,
                                status: e.target.value as ReviewStatus,
                            })
                        }
                    >
                        {STATUSES.map((s) => (
                            <option key={s} value={s}>
                                {t(`certification.review.statuses.${s}`)}
                            </option>
                        ))}
                    </select>
                </div>
                {field('reference', t('certification.review.reference'))}
                {field(
                    'submitted_on',
                    t('certification.review.submitted'),
                    'date',
                )}
                {field('decided_on', t('certification.review.decided'), 'date')}
            </div>
            <div className="space-y-2">
                <Label htmlFor={`${id}-notes`}>
                    {t('certification.review.notes')}
                </Label>
                <Textarea
                    id={`${id}-notes`}
                    value={v.notes ?? ''}
                    maxLength={1000}
                    onChange={(e) =>
                        setV({ ...v, notes: e.target.value || null })
                    }
                />
            </div>
            <Button type="submit" variant="outline">
                {t('certification.review.save')}
            </Button>
        </form>
    );
}
