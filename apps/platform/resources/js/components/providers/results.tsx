import { ChartColumn } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import type { ProviderResults } from './types';

const card = 'rounded-reos-lg border border-border bg-card p-4';

/**
 * A provider's results (B21.4): requests and how agents answered,
 * connections, reply time and rating, then month by month. Counts only:
 * never referral fees or closings (RESPA).
 */
export function ProviderResultsView({ results }: { results: ProviderResults }) {
    const { t, i18n } = useTranslation();
    const { totals } = results;
    const nothing =
        totals.sent + totals.connected + totals.connections + totals.files ===
        0;

    if (nothing && results.rating.count === 0) {
        return (
            <EmptyState
                icon={ChartColumn}
                title={t('providers.results.emptyTitle')}
                description={t('providers.results.empty')}
            />
        );
    }

    const reply =
        results.reply_minutes === null
            ? t('providers.results.replyNone')
            : results.reply_minutes < 120
              ? t('providers.results.replyValue', {
                    count: results.reply_minutes,
                })
              : t('providers.results.replyHours', {
                    count: Math.round(results.reply_minutes / 60),
                });
    const tiles: [string, string][] = [
        [t('providers.results.sent'), String(totals.sent)],
        [t('providers.results.accepted'), String(totals.accepted)],
        [t('providers.results.declined'), String(totals.declined)],
        [t('providers.results.noAnswer'), String(totals.no_answer)],
        [t('providers.results.waiting'), String(totals.waiting)],
        [
            t('providers.results.rate'),
            results.rate === null
                ? t('providers.results.rateNone')
                : t('providers.results.rateValue', { rate: results.rate }),
        ],
        [t('providers.results.connected'), String(totals.connected)],
        [t('providers.results.connections'), String(totals.connections)],
        [t('providers.results.files'), String(totals.files)],
    ];
    const monthName = (ym: string) =>
        new Date(`${ym}-15T12:00:00`).toLocaleDateString(i18n.language, {
            month: 'long',
            year: 'numeric',
        });

    return (
        <div className="space-y-6">
            <ul className="grid gap-3 sm:grid-cols-3">
                {tiles.map(([label, value]) => (
                    <li key={label} className={card}>
                        <p className="text-body text-muted-foreground">
                            {label}
                        </p>
                        <p className="text-2xl font-semibold">{value}</p>
                    </li>
                ))}
            </ul>

            <div className="grid gap-3 sm:grid-cols-2">
                <section className={card} aria-labelledby="results-reply">
                    <h2
                        id="results-reply"
                        className="text-body text-muted-foreground"
                    >
                        {t('providers.results.reply')}
                    </h2>
                    <p className="text-2xl font-semibold">{reply}</p>
                    <p className="text-sm text-muted-foreground">
                        {t('providers.results.replyHint')}
                    </p>
                </section>
                <section className={card} aria-labelledby="results-rating">
                    <h2
                        id="results-rating"
                        className="text-body text-muted-foreground"
                    >
                        {t('providers.results.rating')}
                    </h2>
                    <p className="text-2xl font-semibold">
                        {results.rating.average === null
                            ? t('providers.results.ratingNone')
                            : t('providers.results.ratingValue', {
                                  average:
                                      results.rating.average.toLocaleString(
                                          i18n.language,
                                          { maximumFractionDigits: 1 },
                                      ),
                                  count: results.rating.count,
                              })}
                    </p>
                </section>
            </div>

            <section aria-labelledby="results-months" className="space-y-3">
                <h2 id="results-months" className="text-lg font-semibold">
                    {t('providers.results.byMonth')}
                </h2>
                <div className="overflow-x-auto rounded-reos-lg border border-border">
                    <table className="w-full text-left text-base">
                        <thead className="bg-muted">
                            <tr>
                                <th scope="col" className="p-3 font-medium">
                                    {t('providers.results.month')}
                                </th>
                                <th scope="col" className="p-3 font-medium">
                                    {t('providers.results.monthSent')}
                                </th>
                                <th scope="col" className="p-3 font-medium">
                                    {t('providers.results.monthAccepted')}
                                </th>
                                <th scope="col" className="p-3 font-medium">
                                    {t('providers.results.monthConnected')}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {[...results.months].reverse().map((m) => (
                                <tr
                                    key={m.month}
                                    className="border-t border-border"
                                >
                                    <th
                                        scope="row"
                                        className="p-3 font-medium capitalize"
                                    >
                                        {monthName(m.month)}
                                    </th>
                                    <td className="p-3">{m.sent}</td>
                                    <td className="p-3">{m.accepted}</td>
                                    <td className="p-3">{m.connected}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>

            <p className="text-sm text-muted-foreground">
                {t('providers.results.respa')}
            </p>
        </div>
    );
}
