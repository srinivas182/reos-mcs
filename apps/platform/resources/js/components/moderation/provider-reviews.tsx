import { Star } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { ProviderReviewRow, ProviderReviews } from './types';

/**
 * A provider's reviews (B18.1a, provider journey): the average, every
 * review, and Report with a reason. A report can be taken back until REOS
 * decides.
 */
export function ProviderReviewsList({
    reviews,
    onReport,
    onUndo,
    error,
}: {
    reviews: ProviderReviews;
    onReport: (
        row: ProviderReviewRow,
        reason: string,
        done: () => void,
    ) => void;
    onUndo: (row: ProviderReviewRow) => void;
    error?: string;
}) {
    const { t, i18n } = useTranslation();
    const id = useId();
    const [open, setOpen] = useState<string | null>(null);
    const [reason, setReason] = useState('');

    if (reviews.reviews.length === 0) {
        return (
            <EmptyState
                icon={Star}
                title={t('moderation.provider.empty.title')}
                description={t('moderation.provider.empty.description')}
            />
        );
    }

    return (
        <div className="space-y-4">
            {reviews.average !== null ? (
                <p className="text-lg font-semibold">
                    {t('moderation.provider.average', {
                        average: reviews.average.toLocaleString(i18n.language),
                        count: reviews.count,
                    })}
                </p>
            ) : null}
            <ul className="divide-y divide-border rounded-reos-lg border border-border bg-card">
                {reviews.reviews.map((r) => (
                    <li key={r.id} className="space-y-3 p-4">
                        <div className="flex flex-wrap items-baseline justify-between gap-2">
                            <p className="font-medium">{r.agent}</p>
                            <p className="text-body text-muted-foreground">
                                {t('moderation.provider.stars', {
                                    count: r.rating,
                                })}
                            </p>
                        </div>
                        {r.body ? <p>{r.body}</p> : null}
                        {r.decision ? (
                            <p className="text-body text-muted-foreground">
                                {t(`moderation.provider.${r.decision}`)}
                            </p>
                        ) : r.reported ? (
                            <div className="flex flex-wrap items-center gap-3">
                                <span className="text-body text-reos-tone-warning-fg">
                                    {t('moderation.provider.pending')}
                                </span>
                                <Button
                                    variant="outline"
                                    onClick={() => onUndo(r)}
                                >
                                    {t('moderation.provider.undo')}
                                </Button>
                            </div>
                        ) : open === r.id ? (
                            <form
                                className="space-y-3"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    onReport(r, reason.trim(), () => {
                                        setOpen(null);
                                        setReason('');
                                    });
                                }}
                            >
                                <Label htmlFor={`${id}-${r.id}`}>
                                    {t('moderation.provider.reasonLabel', {
                                        name: r.agent,
                                    })}
                                </Label>
                                <Textarea
                                    id={`${id}-${r.id}`}
                                    value={reason}
                                    required
                                    maxLength={300}
                                    onChange={(e) => setReason(e.target.value)}
                                />
                                <InputError message={error} />
                                <div className="flex flex-wrap gap-3">
                                    <Button type="submit">
                                        {t('moderation.provider.send')}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setOpen(null)}
                                    >
                                        {t('moderation.provider.cancel')}
                                    </Button>
                                </div>
                            </form>
                        ) : (
                            <Button
                                variant="outline"
                                onClick={() => setOpen(r.id)}
                            >
                                {t('moderation.provider.report')}
                            </Button>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}
