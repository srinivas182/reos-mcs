import { Form } from '@inertiajs/react';
import { ReceiptText } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { paid } from '@/routes/tenants/points-statements';
import type {
    PointsStatementRow,
    PointsStatements,
    StatementLine,
} from './types';

function useFormats() {
    const { i18n } = useTranslation();
    const number = new Intl.NumberFormat(i18n.language);
    const money = new Intl.NumberFormat(i18n.language, {
        style: 'currency',
        currency: 'USD',
    });
    const month = (m: string) =>
        new Intl.DateTimeFormat(i18n.language, {
            month: 'long',
            year: 'numeric',
            timeZone: 'UTC',
        }).format(new Date(`${m}-15T12:00:00Z`));
    const day = (iso: string) =>
        new Intl.DateTimeFormat(i18n.language, {
            month: 'long',
            day: 'numeric',
        }).format(new Date(iso));

    return {
        points: (n: number) => number.format(n),
        // 1 point = 1 cent inside REOS.
        dollars: (n: number) => money.format(n / 100),
        month,
        day,
    };
}

/** The lines of a month: each campaign, then each mentor's sessions. */
function StatementLines({
    lines,
    caption,
}: {
    lines: StatementLine[];
    caption: string;
}) {
    const { t } = useTranslation();
    const f = useFormats();

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left text-base">
                <caption className="sr-only">{caption}</caption>
                <thead className="text-sm text-muted-foreground">
                    <tr>
                        <th scope="col" className="py-2 pr-4 font-medium">
                            {t('rewards.statements.what')}
                        </th>
                        <th scope="col" className="py-2 pr-4 font-medium">
                            {t('rewards.statements.count')}
                        </th>
                        <th scope="col" className="py-2 text-right font-medium">
                            {t('rewards.statements.points')}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {lines.map((line, i) => (
                        <tr
                            key={`${line.kind}-${line.label}-${i}`}
                            className="border-t border-border"
                        >
                            <td className="py-2 pr-4">
                                <span className="block">
                                    {line.kind === 'sessions'
                                        ? t('rewards.statements.sessionsWith', {
                                              mentor: line.label,
                                          })
                                        : line.label}
                                </span>
                                {line.team ? (
                                    <span className="block text-sm text-muted-foreground">
                                        {t('rewards.campaignsAdmin.teamOnly', {
                                            team: line.team,
                                        })}
                                    </span>
                                ) : null}
                            </td>
                            <td className="py-2 pr-4 tabular-nums">
                                {line.kind === 'sessions'
                                    ? t('rewards.statements.sessions', {
                                          count: line.count,
                                      })
                                    : t('rewards.statements.agents', {
                                          count: line.count,
                                      })}
                            </td>
                            <td className="py-2 text-right tabular-nums">
                                {f.points(line.points)}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function StatusBadge({ statement }: { statement: PointsStatementRow }) {
    const { t } = useTranslation();
    const f = useFormats();

    return (
        <Badge variant={statement.status === 'paid' ? 'outline' : 'secondary'}>
            {statement.status === 'paid' && statement.paid_at
                ? t('rewards.statements.paidOn', {
                      date: f.day(statement.paid_at),
                  })
                : t('rewards.statements.due')}
        </Badge>
    );
}

/**
 * The brokerage's points statement on Goals and rewards (B21.5): what it
 * owes REOS for its campaigns' bonus points and its agents' sessions with
 * its mentors, this month so far and each closed month.
 */
export function PointsStatementCard({
    statements,
}: {
    statements: PointsStatements;
}) {
    const { t } = useTranslation();
    const f = useFormats();
    const { current } = statements;

    return (
        <section aria-labelledby="statement-title" className="space-y-4">
            <div className="space-y-1">
                <h2 id="statement-title" className="text-lg font-semibold">
                    {t('rewards.statements.title')}
                </h2>
                <p className="text-base text-muted-foreground">
                    {t('rewards.statements.purpose')}
                </p>
            </div>
            {statements.owed > 0 ? (
                <p className="rounded-reos-md border border-border bg-card p-4 text-base">
                    {t('rewards.statements.owed', {
                        points: f.points(statements.owed),
                        dollars: f.dollars(statements.owed),
                    })}
                </p>
            ) : null}
            {current.lines.length === 0 &&
            statements.statements.length === 0 ? (
                <EmptyState
                    icon={ReceiptText}
                    title={t('rewards.statements.none')}
                    description={t('rewards.statements.noneHint')}
                />
            ) : (
                <>
                    <div className="space-y-3 rounded-reos-lg border border-border bg-card p-5">
                        <div className="flex flex-wrap items-baseline justify-between gap-2">
                            <h3 className="text-base font-semibold">
                                {t('rewards.statements.soFar', {
                                    month: f.month(current.month),
                                })}
                            </h3>
                            <p className="text-base tabular-nums">
                                {t('rewards.statements.total', {
                                    points: f.points(current.total_points),
                                    dollars: f.dollars(current.total_points),
                                })}
                            </p>
                        </div>
                        {current.lines.length === 0 ? (
                            <p className="text-base text-muted-foreground">
                                {t('rewards.statements.nothingYet')}
                            </p>
                        ) : (
                            <StatementLines
                                lines={current.lines}
                                caption={t('rewards.statements.soFar', {
                                    month: f.month(current.month),
                                })}
                            />
                        )}
                    </div>
                    {statements.statements.length > 0 ? (
                        <ul className="space-y-2">
                            {statements.statements.map((s) => (
                                <li
                                    key={s.id}
                                    className="rounded-reos-md border border-border bg-card p-4"
                                >
                                    <details>
                                        <summary className="flex min-h-12 cursor-pointer flex-wrap items-center justify-between gap-3">
                                            <span className="text-base font-semibold">
                                                {f.month(s.month)}
                                            </span>
                                            <span className="flex items-center gap-3">
                                                <span className="text-base tabular-nums">
                                                    {t(
                                                        'rewards.statements.total',
                                                        {
                                                            points: f.points(
                                                                s.total_points,
                                                            ),
                                                            dollars: f.dollars(
                                                                s.total_points,
                                                            ),
                                                        },
                                                    )}
                                                </span>
                                                <StatusBadge statement={s} />
                                            </span>
                                        </summary>
                                        <div className="pt-3">
                                            <StatementLines
                                                lines={s.lines}
                                                caption={f.month(s.month)}
                                            />
                                        </div>
                                    </details>
                                </li>
                            ))}
                        </ul>
                    ) : null}
                </>
            )}
        </section>
    );
}

/**
 * A brokerage's points statements on its Plan tab (B21.5, screen 60): REOS
 * marks one paid when its invoice is paid, with a note.
 */
export function StatementsAdminCard({
    tenantId,
    statements,
}: {
    tenantId: number;
    statements: PointsStatements;
}) {
    const { t } = useTranslation();
    const f = useFormats();

    return (
        <section
            className="max-w-3xl space-y-4 rounded-reos-lg border border-border bg-card p-5"
            aria-labelledby="points-statements-title"
        >
            <div className="space-y-1">
                <h2
                    id="points-statements-title"
                    className="text-title font-semibold"
                >
                    {t('rewards.statements.adminTitle')}
                </h2>
                <p className="text-body text-muted-foreground">
                    {t('rewards.statements.adminPurpose', {
                        points: f.points(statements.owed),
                        dollars: f.dollars(statements.owed),
                    })}
                </p>
            </div>
            {statements.statements.length === 0 ? (
                <EmptyState
                    icon={ReceiptText}
                    title={t('rewards.statements.adminNone')}
                    description={t('rewards.statements.adminNoneHint')}
                />
            ) : (
                <ul className="space-y-3">
                    {statements.statements.map((s) => (
                        <li
                            key={s.id}
                            className="space-y-3 rounded-reos-md border border-border p-4"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <span className="text-base font-semibold">
                                    {f.month(s.month)}
                                </span>
                                <span className="flex items-center gap-3">
                                    <span className="tabular-nums">
                                        {t('rewards.statements.total', {
                                            points: f.points(s.total_points),
                                            dollars: f.dollars(s.total_points),
                                        })}
                                    </span>
                                    <StatusBadge statement={s} />
                                </span>
                            </div>
                            {s.status === 'paid' ? (
                                s.payment_note ? (
                                    <p className="text-sm text-muted-foreground">
                                        {s.payment_note}
                                    </p>
                                ) : null
                            ) : (
                                <Form
                                    {...paid.form({
                                        tenant: tenantId,
                                        statement: s.id,
                                    })}
                                    options={{ preserveScroll: true }}
                                    className="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`paid-note-${s.id}`}
                                                >
                                                    {t(
                                                        'rewards.statements.paymentNote',
                                                    )}
                                                </Label>
                                                <Input
                                                    id={`paid-note-${s.id}`}
                                                    name="note"
                                                    required
                                                    minLength={3}
                                                    maxLength={200}
                                                    placeholder={t(
                                                        'rewards.statements.paymentNotePlaceholder',
                                                    )}
                                                />
                                            </div>
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                {t(
                                                    'rewards.statements.markPaid',
                                                )}
                                            </Button>
                                            <InputError
                                                className="sm:col-span-2"
                                                message={errors.note}
                                            />
                                        </>
                                    )}
                                </Form>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
