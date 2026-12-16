import { Plus, SendHorizontal, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { postJson } from '@/lib/content';
import { wrapUp } from '@/routes/bookings';
import { send } from '@/routes/bookings/tasks';

type Task = { title: string; due_date: string };

/**
 * Session wrap-up (A13.1b; mentor screen 27, S23.5 B094): the summary and
 * action items drafted from the shared notes, edited by the mentor and sent
 * to the mentee's to-dos with reminders.
 */
export function WrapUpDialog({
    booking,
    mentee,
    topic,
    onClose,
    onSent,
}: {
    booking: string;
    mentee: string;
    topic: string;
    onClose: () => void;
    onSent: () => void;
}) {
    const { t } = useTranslation();
    const [summary, setSummary] = useState('');
    const [tasks, setTasks] = useState<Task[]>([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        void fetch(wrapUp(booking).url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then(
                (r) =>
                    r.json() as Promise<{
                        data: {
                            summary: string;
                            tasks: { title: string; due_date: string | null }[];
                        };
                    }>,
            )
            .then(({ data }) => {
                setSummary(data.summary);
                setTasks(
                    (data.tasks.length > 0
                        ? data.tasks
                        : [{ title: '', due_date: null }]
                    ).map((x) => ({
                        title: x.title,
                        due_date: x.due_date ?? '',
                    })),
                );
            })
            .catch(() => setTasks([{ title: '', due_date: '' }]))
            .finally(() => setLoading(false));
    }, [booking]);

    const ready = tasks.filter((x) => x.title.trim().length >= 2);

    const submit = async () => {
        try {
            await postJson(send(booking).url, {
                summary: summary.trim() || null,
                tasks: ready.map((x) => ({
                    title: x.title.trim(),
                    due_date: x.due_date || null,
                })),
            });
            onSent();
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));
        }
    };

    const change = (i: number, patch: Partial<Task>) =>
        setTasks(tasks.map((x, j) => (j === i ? { ...x, ...patch } : x)));

    return (
        <Dialog open onOpenChange={(open) => (open ? null : onClose())}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {`${t('mentoring.workspace.wrapUpTitle')}: ${mentee}`}
                    </DialogTitle>
                    <DialogDescription>{topic}</DialogDescription>
                </DialogHeader>
                <div className="space-y-1">
                    <Label htmlFor="wrap-up-summary">
                        {t('mentoring.workspace.summary')}
                    </Label>
                    <Textarea
                        id="wrap-up-summary"
                        value={summary}
                        maxLength={2000}
                        disabled={loading}
                        onChange={(e) => setSummary(e.target.value)}
                    />
                </div>
                <fieldset className="space-y-2">
                    <legend className="font-medium">
                        {t('mentoring.workspace.actions')}
                    </legend>
                    <ul className="space-y-2">
                        {tasks.map((task, i) => (
                            <li key={i} className="flex items-center gap-2">
                                <Input
                                    aria-label={t('bookings.tasks.label', {
                                        n: i + 1,
                                    })}
                                    value={task.title}
                                    maxLength={200}
                                    onChange={(e) =>
                                        change(i, { title: e.target.value })
                                    }
                                />
                                <Input
                                    type="date"
                                    className="w-44"
                                    aria-label={t('bookings.tasks.due', {
                                        n: i + 1,
                                    })}
                                    value={task.due_date}
                                    onChange={(e) =>
                                        change(i, { due_date: e.target.value })
                                    }
                                />
                                <Button
                                    variant="ghost"
                                    aria-label={t('bookings.tasks.remove', {
                                        n: i + 1,
                                    })}
                                    onClick={() =>
                                        setTasks(
                                            tasks.filter((_, j) => j !== i),
                                        )
                                    }
                                >
                                    <X aria-hidden />
                                </Button>
                            </li>
                        ))}
                    </ul>
                    <Button
                        variant="outline"
                        disabled={tasks.length >= 10}
                        onClick={() =>
                            setTasks([...tasks, { title: '', due_date: '' }])
                        }
                    >
                        <Plus aria-hidden />
                        {t('bookings.tasks.add')}
                    </Button>
                </fieldset>
                {error ? <InputError message={error} /> : null}
                <DialogFooter>
                    <Button
                        disabled={loading || ready.length === 0}
                        onClick={() => void submit()}
                    >
                        <SendHorizontal aria-hidden />
                        {t('mentoring.workspace.send')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
