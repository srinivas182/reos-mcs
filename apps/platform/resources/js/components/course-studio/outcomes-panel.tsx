import { router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, Target, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { outcomes as saveOutcomes } from '@/routes/builder/studio';
import type { BlueprintUnit } from './types';

/**
 * The course's outcomes and, for exam prep, its blueprint (course studio,
 * S23.23): what a learner will be able to do, edited in place, and how the
 * exam's scored questions spread across the units.
 */
export function OutcomesPanel({
    courseId,
    outcomes,
    blueprint,
}: {
    courseId: number;
    outcomes: string[];
    blueprint: BlueprintUnit[];
}) {
    const { t } = useTranslation();
    const [items, setItems] = useState<string[]>(outcomes);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [saving, setSaving] = useState(false);
    const changed = JSON.stringify(items) !== JSON.stringify(outcomes);
    const most = Math.max(1, ...blueprint.map((u) => u.questions));
    const portions = ['national', 'state'].map((portion) => ({
        portion,
        units: blueprint.filter((u) => u.portion === portion),
    }));

    const move = (i: number, by: number) =>
        setItems((prev) => {
            const next = [...prev];
            const [item] = next.splice(i, 1);
            next.splice(i + by, 0, item);

            return next;
        });

    return (
        <div className="grid items-start gap-6 xl:grid-cols-2">
            <section
                aria-labelledby="studio-outcomes"
                className="space-y-4 rounded-reos-lg border border-border bg-card p-6"
            >
                <div>
                    <h2 id="studio-outcomes" className="text-xl font-semibold">
                        {t('courseStudio.outcomes.title')}
                    </h2>
                    <p className="mt-1 text-muted-foreground">
                        {t('courseStudio.outcomes.body')}
                    </p>
                </div>
                {items.length === 0 ? (
                    <EmptyState
                        icon={Target}
                        title={t('courseStudio.outcomes.emptyTitle')}
                        description={t('courseStudio.outcomes.empty')}
                    />
                ) : (
                    <ol className="space-y-2">
                        {items.map((item, i) => (
                            <li key={i} className="flex items-start gap-2">
                                <span
                                    aria-hidden
                                    className="mt-2.5 inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-reos-action-tint text-sm font-bold text-reos-action-pressed"
                                >
                                    {i + 1}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <Input
                                        value={item}
                                        maxLength={200}
                                        aria-label={t(
                                            'courseStudio.outcomes.item',
                                            { n: i + 1 },
                                        )}
                                        aria-invalid={
                                            errors[`outcomes.${i}`]
                                                ? true
                                                : undefined
                                        }
                                        onChange={(e) =>
                                            setItems((prev) =>
                                                prev.map((p, j) =>
                                                    j === i
                                                        ? e.target.value
                                                        : p,
                                                ),
                                            )
                                        }
                                    />
                                    <InputError
                                        message={errors[`outcomes.${i}`]}
                                    />
                                </div>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    disabled={i === 0}
                                    onClick={() => move(i, -1)}
                                    aria-label={t('courseStudio.outcomes.up', {
                                        n: i + 1,
                                    })}
                                >
                                    <ArrowUp aria-hidden />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    disabled={i === items.length - 1}
                                    onClick={() => move(i, 1)}
                                    aria-label={t(
                                        'courseStudio.outcomes.down',
                                        { n: i + 1 },
                                    )}
                                >
                                    <ArrowDown aria-hidden />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    onClick={() =>
                                        setItems((prev) =>
                                            prev.filter((_, j) => j !== i),
                                        )
                                    }
                                    aria-label={t(
                                        'courseStudio.outcomes.remove',
                                        { n: i + 1 },
                                    )}
                                >
                                    <Trash2 aria-hidden />
                                </Button>
                            </li>
                        ))}
                    </ol>
                )}
                <div className="flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        disabled={items.length >= 12}
                        onClick={() => setItems((prev) => [...prev, ''])}
                    >
                        <Plus aria-hidden />
                        {t('courseStudio.outcomes.add')}
                    </Button>
                    <Button
                        disabled={!changed || saving}
                        onClick={() => {
                            setSaving(true);
                            router.put(
                                saveOutcomes(courseId).url,
                                {
                                    outcomes: items.filter(
                                        (o) => o.trim() !== '',
                                    ),
                                },
                                {
                                    preserveScroll: true,
                                    onSuccess: () => setErrors({}),
                                    onError: (e) => setErrors(e),
                                    onFinish: () => setSaving(false),
                                },
                            );
                        }}
                    >
                        {t('courseStudio.outcomes.save')}
                    </Button>
                </div>
            </section>

            {blueprint.length > 0 ? (
                <section
                    aria-labelledby="studio-blueprint"
                    className="space-y-5 rounded-reos-lg border border-border bg-card p-6"
                >
                    <div>
                        <h2
                            id="studio-blueprint"
                            className="text-xl font-semibold"
                        >
                            {t('courseStudio.blueprint.title')}
                        </h2>
                        <p className="mt-1 text-muted-foreground">
                            {t('courseStudio.blueprint.body')}
                        </p>
                    </div>
                    {portions.map(({ portion, units }) =>
                        units.length === 0 ? null : (
                            <div key={portion} className="space-y-3">
                                <h3 className="font-semibold">
                                    {t(
                                        `courseStudio.blueprint.${portion as 'national'}`,
                                        {
                                            count: units.reduce(
                                                (s, u) => s + u.questions,
                                                0,
                                            ),
                                        },
                                    )}
                                </h3>
                                <ul className="space-y-2">
                                    {units.map((unit) => (
                                        <li
                                            key={unit.key}
                                            className="grid grid-cols-[minmax(0,1fr)_7rem] items-center gap-3"
                                        >
                                            <span className="min-w-0">
                                                <span className="block truncate font-medium">
                                                    {unit.title}
                                                </span>
                                                <span className="text-sm text-muted-foreground">
                                                    {unit.key} ·{' '}
                                                    {t(
                                                        'courseStudio.blueprint.lessons',
                                                        { count: unit.lessons },
                                                    )}
                                                </span>
                                            </span>
                                            <span className="flex items-center gap-2">
                                                <span
                                                    aria-hidden
                                                    className="h-2 flex-1 overflow-hidden rounded-reos-pill bg-reos-surface-muted"
                                                >
                                                    <span
                                                        className="block h-full rounded-reos-pill bg-reos-action"
                                                        style={{
                                                            width: `${(unit.questions / most) * 100}%`,
                                                        }}
                                                    />
                                                </span>
                                                <span className="w-8 text-right font-semibold tabular-nums">
                                                    {unit.questions}
                                                </span>
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ),
                    )}
                </section>
            ) : null}
        </div>
    );
}
