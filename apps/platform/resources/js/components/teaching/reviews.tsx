import { Star } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { ReviewRow, Reviews } from './types';

/**
 * Reviews (A18.3, instructor and mentor journeys): session ratings that
 * count, the average, and a reply to each, which the student is told about.
 */
export function ReviewsList({
    reviews,
    onReply,
    errors = {},
}: {
    reviews: Reviews;
    onReply: (row: ReviewRow, reply: string, done: () => void) => void;
    errors?: { reply?: string };
}) {
    const { t, i18n } = useTranslation();
    const [open, setOpen] = useState<string | null>(null);

    if (reviews.reviews.length === 0) {
        return (
            <EmptyState
                icon={Star}
                title={t('teaching.reviews.empty.title')}
                description={t('teaching.reviews.empty.description')}
            />
        );
    }

    return (
        <div className="space-y-4">
            {reviews.average !== null ? (
                <p className="text-lg font-semibold">
                    {t('teaching.reviews.average', {
                        average: reviews.average.toLocaleString(i18n.language),
                        count: reviews.count,
                    })}
                </p>
            ) : null}
            <ul className="divide-y divide-border rounded-reos-lg border border-border bg-card">
                {reviews.reviews.map((r) => (
                    <li key={r.uuid} className="space-y-3 p-4">
                        <div className="flex flex-wrap items-baseline justify-between gap-2">
                            <p className="font-medium">{r.student}</p>
                            <p
                                role="img"
                                className="flex items-center gap-1 text-body"
                                aria-label={t('teaching.reviews.stars', {
                                    count: r.rating,
                                })}
                            >
                                {Array.from({ length: 5 }, (_, i) => (
                                    <Star
                                        key={i}
                                        aria-hidden
                                        className={
                                            i < r.rating
                                                ? 'size-5 fill-current text-reos-tone-warning-fg'
                                                : 'size-5 text-muted-foreground'
                                        }
                                    />
                                ))}
                            </p>
                        </div>
                        <p className="text-body text-muted-foreground">
                            {t('teaching.reviews.topic', { topic: r.topic })}
                            {r.rated_at
                                ? ` · ${new Date(r.rated_at).toLocaleDateString(
                                      i18n.language,
                                      { month: 'short', day: 'numeric' },
                                  )}`
                                : ''}
                        </p>
                        {r.comment ? (
                            <p>{r.comment}</p>
                        ) : (
                            <p className="text-muted-foreground italic">
                                {t('teaching.reviews.noComment')}
                            </p>
                        )}
                        {open === r.uuid ? (
                            <ReplyForm
                                row={r}
                                error={errors.reply}
                                onCancel={() => setOpen(null)}
                                onSave={(text) =>
                                    onReply(r, text, () => setOpen(null))
                                }
                            />
                        ) : (
                            <>
                                {r.reply ? (
                                    <div className="rounded-reos-md bg-muted p-3">
                                        <p className="text-body font-medium">
                                            {t('teaching.reviews.yourReply')}
                                        </p>
                                        <p>{r.reply}</p>
                                    </div>
                                ) : null}
                                <Button
                                    variant="outline"
                                    onClick={() => setOpen(r.uuid)}
                                >
                                    {r.reply
                                        ? t('teaching.reviews.edit')
                                        : t('teaching.reviews.reply')}
                                </Button>
                            </>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}

function ReplyForm({
    row,
    error,
    onSave,
    onCancel,
}: {
    row: ReviewRow;
    error?: string;
    onSave: (text: string) => void;
    onCancel: () => void;
}) {
    const { t } = useTranslation();
    const id = useId();
    const [text, setText] = useState(row.reply ?? '');
    const [empty, setEmpty] = useState(false);

    return (
        <form
            className="space-y-3"
            onSubmit={(e) => {
                e.preventDefault();
                // An empty reply says so instead of doing nothing (S23.12, B241).
                if (text.trim() === '') {
                    setEmpty(true);

                    return;
                }
                onSave(text.trim());
            }}
        >
            <Label htmlFor={id}>
                {t('teaching.reviews.replyLabel', { name: row.student })}
            </Label>
            <Textarea
                id={id}
                value={text}
                maxLength={1000}
                aria-invalid={empty || error ? true : undefined}
                onChange={(e) => {
                    setText(e.target.value);
                    setEmpty(false);
                }}
            />
            <InputError
                message={empty ? t('teaching.reviews.replyNeeded') : error}
            />
            <div className="flex flex-wrap gap-3">
                <Button type="submit">{t('teaching.reviews.save')}</Button>
                <Button type="button" variant="outline" onClick={onCancel}>
                    {t('teaching.reviews.cancel')}
                </Button>
            </div>
        </form>
    );
}
