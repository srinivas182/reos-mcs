import { useTranslation } from 'react-i18next';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { StudioVideoSettings } from './types';
import { duration } from './types';

/**
 * Before any video is paid for (course studio, S23.23): how many videos,
 * how many minutes, and what they cost at the price set in Integrations.
 */
export function CostDialog({
    open,
    title,
    lessons,
    seconds,
    settings,
    busy,
    onCancel,
    onConfirm,
}: {
    open: boolean;
    title: string;
    lessons: number;
    seconds: number;
    settings: StudioVideoSettings;
    busy: boolean;
    onCancel: () => void;
    onConfirm: () => void;
}) {
    const { t, i18n } = useTranslation();
    const videos = lessons * settings.languages;
    const cost =
        settings.cost_per_minute === null
            ? null
            : new Intl.NumberFormat(i18n.language, {
                  style: 'currency',
                  currency: 'USD',
                  maximumFractionDigits: 2,
              }).format((seconds / 60) * settings.cost_per_minute);

    return (
        <Dialog open={open} onOpenChange={(o) => (o ? null : onCancel())}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        {t('courseStudio.cost.body', {
                            vendor:
                                settings.vendor === 'heygen'
                                    ? 'HeyGen'
                                    : 'Synthesia',
                        })}
                    </DialogDescription>
                </DialogHeader>
                <dl className="grid grid-cols-3 gap-3">
                    {[
                        [t('courseStudio.cost.videos'), String(videos)],
                        [t('courseStudio.cost.minutes'), duration(seconds)],
                        [
                            t('courseStudio.cost.estimate'),
                            cost ?? t('courseStudio.cost.noPrice'),
                        ],
                    ].map(([label, value]) => (
                        <div
                            key={label}
                            className="rounded-reos-md border border-border p-3"
                        >
                            <dt className="text-sm text-muted-foreground">
                                {label}
                            </dt>
                            <dd className="mt-1 text-xl font-semibold tabular-nums">
                                {value}
                            </dd>
                        </div>
                    ))}
                </dl>
                <p className="text-sm text-muted-foreground">
                    {cost === null
                        ? t('courseStudio.cost.setPrice')
                        : t('courseStudio.cost.note')}
                </p>
                <DialogFooter>
                    <Button variant="outline" onClick={onCancel}>
                        {t('courseStudio.cost.cancel')}
                    </Button>
                    <Button onClick={onConfirm} disabled={busy}>
                        {t('courseStudio.cost.confirm', { count: videos })}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
