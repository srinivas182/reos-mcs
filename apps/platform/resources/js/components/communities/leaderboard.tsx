import { Trophy } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { putJson } from '@/lib/content';
import { cn } from '@/lib/utils';
import type { CommunityLeaderboard } from './types';

/**
 * A community's leaderboard (B21.5): points for posts and for coming to
 * sessions, this month and all time. Members can leave it and still earn.
 * The points are a score only, never money or REOS points.
 */
export function LeaderboardCard({
    leaderboard,
    url,
    onChanged,
    className,
}: {
    leaderboard: CommunityLeaderboard;
    /** Where Show me on the leaderboard goes. */
    url: string;
    onChanged: () => void;
    className?: string;
}) {
    const { t, i18n } = useTranslation();
    const ids = useId();
    const [period, setPeriod] = useState<'month' | 'all_time'>('month');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const rows = leaderboard[period];
    const me = leaderboard.me;
    const number = new Intl.NumberFormat(i18n.language);

    const show = async (on: boolean) => {
        setBusy(true);
        setError(null);
        try {
            await putJson(url, { on });
            onChanged();
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));
        } finally {
            setBusy(false);
        }
    };

    return (
        <section
            aria-labelledby={`${ids}-board`}
            className={cn('space-y-4', className)}
        >
            <div className="space-y-1">
                <h2
                    id={`${ids}-board`}
                    className="flex items-center gap-2 text-lg font-semibold"
                >
                    <Trophy aria-hidden className="size-5" />
                    {t('communities.leaderboard.title')}
                </h2>
                <p className="text-body text-muted-foreground">
                    {t('communities.leaderboard.purpose', {
                        post: leaderboard.rules.post,
                        posts: leaderboard.rules.posts_a_day,
                        attended: leaderboard.rules.attended,
                    })}
                </p>
            </div>
            <div
                role="group"
                aria-label={t('communities.leaderboard.period')}
                className="flex gap-2"
            >
                {(['month', 'all_time'] as const).map((p) => (
                    <Button
                        key={p}
                        type="button"
                        variant={period === p ? 'default' : 'outline'}
                        aria-pressed={period === p}
                        onClick={() => setPeriod(p)}
                    >
                        {t(`communities.leaderboard.${p}`)}
                    </Button>
                ))}
            </div>
            {rows.length === 0 ? (
                <EmptyState
                    icon={Trophy}
                    title={t('communities.leaderboard.empty')}
                    description={t('communities.leaderboard.emptyHint')}
                />
            ) : (
                <ol
                    className="space-y-1"
                    aria-label={t(`communities.leaderboard.${period}`)}
                >
                    {rows.map((row) => (
                        <li
                            key={`${row.rank}-${row.name}`}
                            className={cn(
                                'flex min-h-12 items-center justify-between gap-3 rounded-reos-md px-3 py-2',
                                row.me ? 'bg-muted font-semibold' : '',
                            )}
                        >
                            <span className="flex items-center gap-3">
                                <span className="w-6 text-right text-muted-foreground tabular-nums">
                                    {row.rank}
                                </span>
                                <span>
                                    {row.me
                                        ? t('communities.leaderboard.you', {
                                              name: row.name,
                                          })
                                        : row.name}
                                </span>
                            </span>
                            <span className="tabular-nums">
                                {t('communities.leaderboard.points', {
                                    count: row.points,
                                    points: number.format(row.points),
                                })}
                            </span>
                        </li>
                    ))}
                </ol>
            )}
            {me ? (
                <div className="space-y-3 border-t border-border pt-4">
                    <p className="text-body">
                        {me.rank !== null
                            ? t('communities.leaderboard.mine', {
                                  rank: me.rank,
                                  month: number.format(me.month),
                                  total: number.format(me.all_time),
                              })
                            : t('communities.leaderboard.mineUnranked', {
                                  month: number.format(me.month),
                                  total: number.format(me.all_time),
                              })}
                    </p>
                    <div className="flex items-center gap-3">
                        <Switch
                            id={`${ids}-show`}
                            checked={me.on_leaderboard}
                            disabled={busy}
                            onCheckedChange={(on) => void show(on)}
                        />
                        <Label htmlFor={`${ids}-show`}>
                            {t('communities.leaderboard.showMe')}
                        </Label>
                    </div>
                    <InputError message={error ?? undefined} />
                </div>
            ) : null}
            <p className="text-sm text-muted-foreground">
                {t('communities.leaderboard.notMoney')}
            </p>
        </section>
    );
}
