import { Link } from '@inertiajs/react';
import { MessageSquare, Users } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index as messages } from '@/routes/messages';
import type { StudentRow } from './types';

/**
 * Students (A18.3, instructor journey): everyone in the instructor's
 * courses, at risk first, with why, their progress per course, when they
 * were last active and their practice average over 30 days.
 */
export function StudentsList({ students }: { students: StudentRow[] }) {
    const { t, i18n } = useTranslation();
    const [risky, setRisky] = useState(false);
    const atRisk = students.filter((s) => s.at_risk);
    const shown = risky ? atRisk : students;

    if (students.length === 0) {
        return (
            <EmptyState
                icon={Users}
                title={t('teaching.students.empty.title')}
                description={t('teaching.students.empty.description')}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap gap-3" role="group">
                <Button
                    variant={risky ? 'outline' : 'default'}
                    aria-pressed={!risky}
                    onClick={() => setRisky(false)}
                >
                    {t('teaching.students.all', { count: students.length })}
                </Button>
                <Button
                    variant={risky ? 'default' : 'outline'}
                    aria-pressed={risky}
                    onClick={() => setRisky(true)}
                >
                    {t('teaching.students.atRiskOnly', {
                        count: atRisk.length,
                    })}
                </Button>
            </div>
            <ul className="divide-y divide-border rounded-reos-lg border border-border bg-card">
                {shown.map((s) => (
                    <li
                        key={s.id}
                        className="grid gap-3 p-4 md:grid-cols-[1fr_1fr_auto]"
                    >
                        <div className="space-y-1">
                            <p className="font-medium">{s.name}</p>
                            <p className="text-body text-muted-foreground">
                                {t('teaching.students.lastActive')}:{' '}
                                {s.last_active
                                    ? new Date(
                                          s.last_active,
                                      ).toLocaleDateString(i18n.language, {
                                          month: 'short',
                                          day: 'numeric',
                                      })
                                    : t('teaching.students.never')}
                                {' · '}
                                {t('teaching.students.practice')}:{' '}
                                {s.practice === null
                                    ? t('teaching.students.never')
                                    : t('teaching.students.percent', {
                                          percent: s.practice,
                                      })}
                            </p>
                        </div>
                        <ul className="space-y-1 text-body">
                            {s.courses.map((c) => (
                                <li key={c.id}>
                                    {c.title} ·{' '}
                                    {c.completed
                                        ? t('teaching.students.completed')
                                        : t('teaching.students.percent', {
                                              percent: c.percent,
                                          })}
                                </li>
                            ))}
                        </ul>
                        <div className="flex flex-wrap items-start gap-2">
                            {/* Reach a student from here (S23.12, B242). */}
                            <Button asChild variant="outline">
                                <Link
                                    href={`${messages().url}?to=${s.id}`}
                                    aria-label={t(
                                        'teaching.students.messageLabel',
                                        {
                                            name: s.name,
                                        },
                                    )}
                                >
                                    <MessageSquare aria-hidden />
                                    {t('teaching.students.message')}
                                </Link>
                            </Button>
                            {s.at_risk ? (
                                <>
                                    <Badge variant="destructive">
                                        {t('teaching.students.atRisk')}
                                    </Badge>
                                    {s.reasons.map((r) => (
                                        <Badge key={r} variant="outline">
                                            {t(
                                                `teaching.students.reasons.${r}`,
                                            )}
                                        </Badge>
                                    ))}
                                </>
                            ) : (
                                <Badge variant="secondary">
                                    {t('teaching.students.onTrack')}
                                </Badge>
                            )}
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}
