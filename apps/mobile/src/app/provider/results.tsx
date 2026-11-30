import { router, useFocusEffect } from 'expo-router';
import { ChartColumn } from 'lucide-react-native';
import { useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { loadResults, type ProviderResults, replyParts } from '@/lib/providerResults';
import { Card, EmptyState, Icon, Screen, SectionTitle, Text, TitleBar } from '@/ui';

/**
 * Results on the phone (B21.4, provider journey): how agents answered,
 * connections, reply time and rating, then month by month. Counts only,
 * never referral fees (RESPA).
 */
export default function ProviderResultsScreen() {
  const { t, i18n } = useTranslation();
  const [results, setResults] = useState<ProviderResults | null>(null);

  useFocusEffect(
    useCallback(() => {
      void loadResults().then(setResults);
    }, []),
  );

  const totals = results?.totals;
  const empty = totals !== undefined && totals.sent + totals.connected + totals.connections + totals.files === 0 && results?.rating.count === 0;
  const month = (ym: string) => new Date(`${ym}-15T12:00:00`).toLocaleDateString(i18n.language, { month: 'long', year: 'numeric' });
  const reply = results?.reply_minutes == null ? t('providers.results.replyNone') : t(replyParts(results.reply_minutes).key, { count: replyParts(results.reply_minutes).count });

  return (
    <Screen>
      <TitleBar title={t('providers.results.title')} onBack={() => router.back()} />
      <Text tone="muted">{t('providers.results.purpose')}</Text>
      {empty ? <EmptyState icon={<Icon icon={ChartColumn} color="action" size={32} />} title={t('providers.results.emptyTitle')} description={t('providers.results.empty')} /> : null}
      {results && totals && !empty ? (
        <>
          <Card>
            <Text>{`${t('providers.results.sent')}: ${totals.sent}`}</Text>
            <Text>{`${t('providers.results.accepted')}: ${totals.accepted}`}</Text>
            <Text>{`${t('providers.results.declined')}: ${totals.declined}`}</Text>
            <Text>{`${t('providers.results.noAnswer')}: ${totals.no_answer}`}</Text>
            <Text>{`${t('providers.results.waiting')}: ${totals.waiting}`}</Text>
            <Text weight="semibold">{`${t('providers.results.rate')}: ${results.rate === null ? t('providers.results.rateNone') : t('providers.results.rateValue', { rate: results.rate })}`}</Text>
          </Card>
          <Card>
            <Text>{`${t('providers.results.connected')}: ${totals.connected}`}</Text>
            <Text>{`${t('providers.results.connections')}: ${totals.connections}`}</Text>
            <Text>{`${t('providers.results.files')}: ${totals.files}`}</Text>
          </Card>
          <Card>
            <Text weight="semibold">{`${t('providers.results.reply')}: ${reply}`}</Text>
            <Text tone="muted">{t('providers.results.replyHint')}</Text>
            <Text weight="semibold">
              {`${t('providers.results.rating')}: ${results.rating.average === null ? t('providers.results.ratingNone') : t('providers.results.ratingValue', { average: results.rating.average.toLocaleString(i18n.language, { maximumFractionDigits: 1 }), count: results.rating.count })}`}
            </Text>
          </Card>
          <SectionTitle>{t('providers.results.byMonth')}</SectionTitle>
          {[...results.months].reverse().map((m) => (
            <Text key={m.month}>{`${month(m.month)} · ${t('providers.results.monthSent')} ${m.sent} · ${t('providers.results.monthAccepted')} ${m.accepted} · ${t('providers.results.monthConnected')} ${m.connected}`}</Text>
          ))}
          <Text tone="muted">{t('providers.results.respa')}</Text>
        </>
      ) : null}
    </Screen>
  );
}
