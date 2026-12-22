import { Bug, CheckCircle2, ExternalLink, Image } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { dateTime } from '@/lib/when';
import type { Membership } from '@/types/auth';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import type {
    FixListSummary,
    ProblemRow,
    ProblemSeverity,
    ProblemStatus,
    Triage,
} from './types';
import { SEVERITIES, STATUSES } from './types';

const card = 'space-y-4 rounded-reos-lg border border-border bg-card p-5';
const NONE = 'none';

type Filter = { day: string | null; status: string | null };

/**
 * The beta fix list (B19.4, back office). The closed beta's done-when sits on
 * top: open blockers and the top ease-of-use issues fixed. Below it is every
 * report, worst first, each with what the person sent and where they were,
 * and its triage.
 */
export function FixList({
    summary,
    reports,
    filter,
    assignees,
    screenshotUrl,
    onFilter,
    onTriage,
    errors = {},
}: {
    summary: FixListSummary;
    reports: ProblemRow[];
    filter: Filter;
    assignees: { id: number; name: string | null }[];
    screenshotUrl: (row: ProblemRow) => string;
    onFilter: (filter: Filter) => void;
    onTriage: (row: ProblemRow, triage: Triage, done: () => void) => void;
    errors?: Partial<Record<keyof Triage, string>>;
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState<string | null>(null);
    const done =
        summary.open_blockers === 0 &&
        summary.ease.total > 0 &&
        summary.ease.fixed === summary.ease.total;

    return (
        <div className="space-y-6">
            <section className={card} aria-labelledby="fix-list-done-when">
                <h2 id="fix-list-done-when" className="sr-only">
                    {t('problems.board.summaryTitle')}
                </h2>
                <dl className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Stat
                        label={t('problems.board.openBlockers')}
                        value={String(summary.open_blockers)}
                        tone={summary.open_blockers > 0 ? 'danger' : 'success'}
                    />
                    <Stat
                        label={t('problems.board.ease')}
                        value={
                            // Nothing reported yet reads "None reported", not "0 of 0" (S23.15, B379).
                            summary.ease.total === 0
                                ? t('problems.board.easeNone')
                                : t('problems.board.easeValue', {
                                      fixed: summary.ease.fixed,
                                      total: summary.ease.total,
                                  })
                        }
                    />
                    <Stat
                        label={t('problems.board.open')}
                        value={String(summary.open)}
                    />
                    <Stat
                        label={t('problems.board.newToday')}
                        value={String(summary.new_today)}
                    />
                </dl>
                <p
                    className={
                        done
                            ? 'flex items-center gap-2 font-semibold text-reos-tone-success-fg'
                            : 'text-body text-muted-foreground'
                    }
                >
                    {done ? (
                        <CheckCircle2 aria-hidden className="size-5" />
                    ) : null}
                    {done
                        ? t('problems.board.done')
                        : t('problems.board.doneWhen')}
                </p>
            </section>

            {summary.top.length > 0 ? (
                <section className={card} aria-labelledby="fix-list-top">
                    <h2 id="fix-list-top" className="text-lg font-semibold">
                        {t('problems.board.topTitle')}
                    </h2>
                    <ol className="space-y-2">
                        {summary.top.map((item) => (
                            <li
                                key={item.id}
                                className="flex flex-wrap items-center gap-2"
                            >
                                <StatusBadge status={item.status} />
                                <span className="min-w-0 flex-1">
                                    {item.body}
                                </span>
                                <span className="text-body text-muted-foreground">
                                    {t('problems.board.topCount', {
                                        count: item.count,
                                    })}
                                </span>
                            </li>
                        ))}
                    </ol>
                </section>
            ) : null}

            <section className={card} aria-labelledby="fix-list-reports">
                <h2 id="fix-list-reports" className="sr-only">
                    {t('problems.board.title')}
                </h2>
                <Filters filter={filter} onFilter={onFilter} />
                {reports.length === 0 ? (
                    <EmptyState
                        icon={Bug}
                        title={t('problems.board.empty.title')}
                        description={t('problems.board.empty.description')}
                    />
                ) : (
                    <ul className="divide-y divide-border">
                        {reports.map((row) => (
                            <li key={row.id} className="space-y-3 py-4">
                                <Report
                                    row={row}
                                    screenshotUrl={screenshotUrl(row)}
                                />
                                {open === row.id ? (
                                    <TriageForm
                                        row={row}
                                        assignees={assignees}
                                        errors={errors}
                                        onCancel={() => setOpen(null)}
                                        onSave={(triage) =>
                                            onTriage(row, triage, () =>
                                                setOpen(null),
                                            )
                                        }
                                    />
                                ) : (
                                    <Button
                                        variant="outline"
                                        aria-label={t(
                                            'problems.board.triageTitle',
                                            { id: row.id.slice(-6) },
                                        )}
                                        onClick={() => setOpen(row.id)}
                                    >
                                        {t('problems.board.triage')}
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </div>
    );
}

function Stat({
    label,
    value,
    tone,
}: {
    label: string;
    value: string;
    tone?: 'danger' | 'success';
}) {
    return (
        <div className="space-y-1 rounded-reos-md bg-muted p-4">
            <dt className="text-body text-muted-foreground">{label}</dt>
            <dd
                className={
                    tone === 'danger'
                        ? 'text-title font-semibold text-reos-tone-danger-fg'
                        : tone === 'success'
                          ? 'text-title font-semibold text-reos-tone-success-fg'
                          : 'text-title font-semibold'
                }
            >
                {value}
            </dd>
        </div>
    );
}

function StatusBadge({ status }: { status: ProblemStatus }) {
    const { t } = useTranslation();

    return (
        <Badge variant={status === 'fixed' ? 'secondary' : 'outline'}>
            {t(`problems.board.statuses.${status}`)}
        </Badge>
    );
}

function Filters({
    filter,
    onFilter,
}: {
    filter: Filter;
    onFilter: (filter: Filter) => void;
}) {
    const { t } = useTranslation();
    const id = useId();
    const show = filter.status ?? 'all';

    return (
        <div className="flex flex-wrap items-end gap-4">
            <div className="space-y-1">
                <Label htmlFor={`${id}-day`}>{t('problems.board.day')}</Label>
                <Input
                    id={`${id}-day`}
                    type="date"
                    className="w-48"
                    value={filter.day ?? ''}
                    onChange={(e) =>
                        onFilter({
                            day: e.target.value === '' ? null : e.target.value,
                            status: e.target.value === '' ? 'open' : null,
                        })
                    }
                />
            </div>
            <div className="space-y-1">
                <span
                    id={`${id}-show`}
                    className="block text-base leading-snug font-medium"
                >
                    {t('problems.board.show')}
                </span>
                <Select
                    value={show}
                    onValueChange={(v) =>
                        onFilter({ ...filter, status: v === 'all' ? null : v })
                    }
                >
                    <SelectTrigger
                        aria-labelledby={`${id}-show`}
                        className="w-56"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="open">
                            {t('problems.board.showOpen')}
                        </SelectItem>
                        {filter.day !== null ? (
                            <SelectItem value="all">
                                {t('problems.board.showAll')}
                            </SelectItem>
                        ) : null}
                        {STATUSES.map((s) => (
                            <SelectItem key={s} value={s}>
                                {t(`problems.board.statuses.${s}`)}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
            {filter.day !== null ? (
                <Button
                    variant="ghost"
                    onClick={() => onFilter({ day: null, status: 'open' })}
                >
                    {t('problems.board.clearDay')}
                </Button>
            ) : null}
        </div>
    );
}

function Report({
    row,
    screenshotUrl,
}: {
    row: ProblemRow;
    screenshotUrl: string;
}) {
    const { t, i18n } = useTranslation();
    const c = row.context;
    const details: [string, string | undefined][] = [
        [t('problems.board.where'), c.path ?? c.title],
        // The role's name, not its key ("Candidate", not "candidate"; S23.13, B318).
        [
            t('problems.board.role'),
            c.role === undefined
                ? undefined
                : t(`roles.names.${c.role as Membership['role']}`, {
                      defaultValue: c.role,
                  }),
        ],
        [t('problems.board.organization'), c.organisation?.name],
        [
            t('problems.board.device'),
            [c.device, c.os, c.platform, c.viewport]
                .filter(Boolean)
                .join(' · ') || c.browser,
        ],
        [
            t('problems.board.app'),
            [c.app_version, c.build].filter(Boolean).join(' · ') || undefined,
        ],
        [
            t('problems.board.language'),
            [c.locale, c.text_size].filter(Boolean).join(' · ') || undefined,
        ],
    ];

    return (
        <article
            className="space-y-2"
            aria-label={t('problems.board.reportId', { id: row.id.slice(-6) })}
        >
            <div className="flex flex-wrap items-center gap-2">
                {row.severity ? (
                    <Badge
                        variant={
                            row.severity === 'blocker'
                                ? 'destructive'
                                : 'outline'
                        }
                    >
                        {t(`problems.board.severities.${row.severity}`)}
                    </Badge>
                ) : null}
                <StatusBadge status={row.status} />
                <Badge variant="outline">
                    {t(`problems.kinds.${row.kind}`)}
                </Badge>
                {c.surface ? (
                    <Badge variant="outline">
                        {t(`problems.board.surfaces.${c.surface}`)}
                    </Badge>
                ) : null}
                <span className="text-body text-muted-foreground">
                    {t('problems.board.from', {
                        name: row.reporter.name ?? row.reporter.email ?? '',
                    })}{' '}
                    · {dateTime(row.created_at, i18n.language)}
                </span>
            </div>
            <p className="whitespace-pre-line">{row.body}</p>
            <dl className="grid gap-x-6 gap-y-1 text-body sm:grid-cols-[max-content_1fr]">
                {details
                    .filter((d): d is [string, string] => Boolean(d[1]))
                    .map(([label, value]) => (
                        <div key={label} className="contents">
                            <dt className="font-medium text-muted-foreground">
                                {label}
                            </dt>
                            <dd className="min-w-0 break-words">{value}</dd>
                        </div>
                    ))}
            </dl>
            {c.errors && c.errors.length > 0 ? (
                <details>
                    <summary className="cursor-pointer font-medium">
                        {t('problems.board.recentErrors')}
                    </summary>
                    <ul className="mt-2 space-y-1 font-mono text-body break-words">
                        {c.errors.map((e, i) => (
                            <li key={i}>{e}</li>
                        ))}
                    </ul>
                </details>
            ) : null}
            <div className="flex flex-wrap gap-x-4 gap-y-1 text-body">
                {row.screenshot ? (
                    <a
                        href={screenshotUrl}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-1 underline"
                    >
                        <Image aria-hidden className="size-4" />
                        {t('problems.board.screenshot')}
                    </a>
                ) : null}
                {row.issue_url ? (
                    <a
                        href={row.issue_url}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-1 underline"
                    >
                        <ExternalLink aria-hidden className="size-4" />
                        {t('problems.board.issue')}
                    </a>
                ) : null}
                {row.duplicates > 0 ? (
                    <span>
                        {t('problems.board.duplicates', {
                            count: row.duplicates,
                        })}
                    </span>
                ) : null}
                {row.duplicate_of ? (
                    <span>
                        {t('problems.board.duplicateOf', {
                            id: row.duplicate_of.slice(-6),
                        })}
                    </span>
                ) : null}
                {row.assignee ? (
                    <span>
                        {t('problems.board.assignedTo', {
                            name: row.assignee.name ?? '',
                        })}
                    </span>
                ) : null}
            </div>
            {row.triage_note ? (
                <p className="text-body text-muted-foreground">
                    {row.triage_note}
                </p>
            ) : null}
        </article>
    );
}

function TriageForm({
    row,
    assignees,
    errors,
    onSave,
    onCancel,
}: {
    row: ProblemRow;
    assignees: { id: number; name: string | null }[];
    errors: Partial<Record<keyof Triage, string>>;
    onSave: (triage: Triage) => void;
    onCancel: () => void;
}) {
    const { t } = useTranslation();
    const id = useId();
    const [triage, setTriage] = useState<Triage>({
        severity: row.severity,
        status: row.status === 'new' ? 'triaged' : row.status,
        ease_of_use: row.ease_of_use,
        duplicate_of: row.duplicate_of,
        assignee_id: row.assignee?.id ?? null,
        issue_url: row.issue_url,
        triage_note: row.triage_note,
    });
    const set = (patch: Partial<Triage>) => setTriage({ ...triage, ...patch });

    return (
        <form
            className="space-y-4 rounded-reos-md bg-muted p-4"
            aria-label={t('problems.board.triageTitle', {
                id: row.id.slice(-6),
            })}
            onSubmit={(e) => {
                e.preventDefault();
                onSave(triage);
            }}
        >
            <div className="grid gap-4 sm:grid-cols-2">
                <Choose
                    id={`${id}-severity`}
                    label={t('problems.board.fields.severity')}
                    value={triage.severity ?? NONE}
                    options={[
                        { value: NONE, label: t('problems.board.noSeverity') },
                        ...SEVERITIES.map((s) => ({
                            value: s,
                            label: t(`problems.board.severities.${s}`),
                        })),
                    ]}
                    onChange={(v) =>
                        set({
                            severity:
                                v === NONE ? null : (v as ProblemSeverity),
                        })
                    }
                    error={errors.severity}
                />
                <Choose
                    id={`${id}-status`}
                    label={t('problems.board.fields.status')}
                    value={triage.status}
                    options={STATUSES.filter((s) => s !== 'new').map((s) => ({
                        value: s,
                        label: t(`problems.board.statuses.${s}`),
                    }))}
                    onChange={(v) => set({ status: v as ProblemStatus })}
                    error={errors.status}
                />
                <Choose
                    id={`${id}-assignee`}
                    label={t('problems.board.fields.assignee')}
                    value={
                        triage.assignee_id === null
                            ? NONE
                            : String(triage.assignee_id)
                    }
                    options={[
                        {
                            value: NONE,
                            label: t('problems.board.fields.nobody'),
                        },
                        ...assignees.map((a) => ({
                            value: String(a.id),
                            label: a.name ?? String(a.id),
                        })),
                    ]}
                    onChange={(v) =>
                        set({ assignee_id: v === NONE ? null : Number(v) })
                    }
                    error={errors.assignee_id}
                />
                {triage.status === 'duplicate' ? (
                    <div className="space-y-1">
                        <Label htmlFor={`${id}-dup`}>
                            {t('problems.board.fields.duplicateOf')}
                        </Label>
                        <Input
                            id={`${id}-dup`}
                            value={triage.duplicate_of ?? ''}
                            required
                            onChange={(e) =>
                                set({
                                    duplicate_of: e.target.value.trim() || null,
                                })
                            }
                        />
                        <InputError message={errors.duplicate_of} />
                    </div>
                ) : null}
                <div className="space-y-1">
                    <Label htmlFor={`${id}-issue`}>
                        {t('problems.board.fields.issueUrl')}
                    </Label>
                    <Input
                        id={`${id}-issue`}
                        type="url"
                        inputMode="url"
                        value={triage.issue_url ?? ''}
                        onChange={(e) =>
                            set({ issue_url: e.target.value.trim() || null })
                        }
                    />
                    <InputError message={errors.issue_url} />
                </div>
            </div>
            <div className="flex items-start gap-3">
                <Checkbox
                    id={`${id}-ease`}
                    checked={triage.ease_of_use}
                    aria-describedby={`${id}-ease-hint`}
                    onCheckedChange={(v) => set({ ease_of_use: v === true })}
                />
                <div className="space-y-1">
                    <Label htmlFor={`${id}-ease`}>
                        {t('problems.board.fields.easeOfUse')}
                    </Label>
                    <p
                        id={`${id}-ease-hint`}
                        className="text-body text-muted-foreground"
                    >
                        {t('problems.board.fields.easeOfUseHint')}
                    </p>
                </div>
            </div>
            <div className="space-y-1">
                <Label htmlFor={`${id}-note`}>
                    {t('problems.board.fields.note')}
                </Label>
                <Textarea
                    id={`${id}-note`}
                    value={triage.triage_note ?? ''}
                    maxLength={1000}
                    onChange={(e) =>
                        set({ triage_note: e.target.value || null })
                    }
                />
                <InputError message={errors.triage_note} />
            </div>
            <div className="flex flex-wrap gap-3">
                <Button type="submit">{t('problems.board.save')}</Button>
                <Button type="button" variant="ghost" onClick={onCancel}>
                    {t('problems.board.cancel')}
                </Button>
            </div>
        </form>
    );
}

function Choose({
    id,
    label,
    value,
    options,
    onChange,
    error,
}: {
    id: string;
    label: string;
    value: string;
    options: { value: string; label: string }[];
    onChange: (value: string) => void;
    error?: string;
}) {
    return (
        <div className="space-y-1">
            <span id={id} className="block text-base leading-snug font-medium">
                {label}
            </span>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger aria-labelledby={id} className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {options.map((o) => (
                        <SelectItem key={o.value} value={o.value}>
                            {o.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError message={error} />
        </div>
    );
}
