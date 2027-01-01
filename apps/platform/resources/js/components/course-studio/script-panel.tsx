import { router } from '@inertiajs/react';
import { CheckCheck, Wand2 } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EditLineDialog } from '@/components/review/edit-line-dialog';
import { LineCard } from '@/components/review/line-card';
import type { ReviewLine } from '@/components/review/types';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { regenerate } from '@/routes/builder/lessons';
import { approveAll } from '@/routes/builder/studio';
import type { StudioLesson } from './types';

/**
 * The lesson's script (course studio, S23.23): how much is approved, one
 * click to approve every clean line, and each line in English and Spanish
 * with its source, flags, comments, edit and re-record.
 */
export function ScriptPanel({
    data,
    locked,
}: {
    data: StudioLesson;
    locked: boolean;
}) {
    const { t } = useTranslation();
    const [editing, setEditing] = useState<ReviewLine | null>(null);
    const [remarks, setRemarks] = useState('');
    const [drafting, setDrafting] = useState(false);
    const [onlyOpen, setOnlyOpen] = useState(false);
    const approved = data.lines.filter((l) => l.status === 'approved').length;
    const total = data.lines.length;
    const clean = data.lines.filter(
        (l) => l.status !== 'approved' && l.flags.length === 0,
    ).length;
    const percent = total === 0 ? 0 : Math.round((approved / total) * 100);
    const shown = onlyOpen
        ? data.lines.filter((l) => l.status !== 'approved')
        : data.lines;

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center gap-4 rounded-reos-lg border border-border bg-card p-4">
                <div className="min-w-48 flex-1">
                    <p className="font-semibold">
                        {t('courseStudio.script.approved', {
                            done: approved,
                            total,
                        })}
                    </p>
                    <div
                        role="progressbar"
                        aria-valuenow={percent}
                        aria-valuemin={0}
                        aria-valuemax={100}
                        aria-label={t('courseStudio.script.progress')}
                        className="mt-2 h-2 overflow-hidden rounded-reos-pill bg-reos-surface-muted"
                    >
                        <div
                            className="h-full rounded-reos-pill bg-reos-success"
                            style={{ width: `${percent}%` }}
                        />
                    </div>
                </div>
                <div className="flex items-center gap-2">
                    <Switch
                        id="studio-only-open"
                        checked={onlyOpen}
                        onCheckedChange={setOnlyOpen}
                    />
                    <Label htmlFor="studio-only-open">
                        {t('courseStudio.script.onlyOpen')}
                    </Label>
                </div>
                {!locked && clean > 0 ? (
                    <Button
                        onClick={() =>
                            router.post(
                                approveAll(data.lesson.id).url,
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <CheckCheck aria-hidden />
                        {t('courseStudio.script.approveAll', { count: clean })}
                    </Button>
                ) : null}
            </div>

            <details className="group rounded-reos-lg border border-border bg-card">
                <summary className="flex min-h-touch cursor-pointer list-none items-center gap-3 p-4 font-semibold">
                    <Wand2 aria-hidden className="size-5 text-reos-action" />
                    {t('courseStudio.remarks.title')}
                    <span className="ml-auto text-sm font-normal text-muted-foreground group-open:hidden">
                        {t('courseStudio.remarks.hint')}
                    </span>
                </summary>
                <form
                    className="space-y-3 border-t border-border p-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        setDrafting(true);
                        router.post(
                            regenerate(data.lesson.id).url,
                            { remarks },
                            {
                                preserveScroll: true,
                                onSuccess: () => setRemarks(''),
                                onFinish: () => setDrafting(false),
                            },
                        );
                    }}
                >
                    <Label htmlFor="studio-remarks">
                        {t('courseStudio.remarks.label')}
                    </Label>
                    <Textarea
                        id="studio-remarks"
                        value={remarks}
                        maxLength={2000}
                        rows={4}
                        placeholder={t('courseStudio.remarks.placeholder')}
                        onChange={(e) => setRemarks(e.target.value)}
                    />
                    <p className="text-sm text-muted-foreground">
                        {t('courseStudio.remarks.note')}
                    </p>
                    <Button type="submit" variant="outline" disabled={drafting}>
                        <Wand2 aria-hidden />
                        {t('courseStudio.remarks.go')}
                    </Button>
                </form>
            </details>

            {shown.length === 0 ? (
                <p className="rounded-reos-lg border border-border bg-card p-5 text-muted-foreground">
                    {t('courseStudio.script.allDone')}
                </p>
            ) : (
                <ol className="space-y-3">
                    {shown.map((line) => (
                        <li key={line.n}>
                            <LineCard
                                lessonId={data.lesson.id}
                                line={line}
                                locked={locked}
                                onEdit={setEditing}
                            />
                        </li>
                    ))}
                </ol>
            )}

            <EditLineDialog
                lessonId={data.lesson.id}
                line={editing}
                onClose={() => setEditing(null)}
            />
        </div>
    );
}
