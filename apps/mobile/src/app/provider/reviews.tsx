import { router, useFocusEffect } from 'expo-router';
import { Star } from 'lucide-react-native';
import { useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { loadMyReviews, reportReview, type MyReview, type MyReviews } from '@/lib/provider-reviews';
import { Button, Callout, EmptyState, Icon, ListRow, Screen, Sheet, Text, TextField, TitleBar } from '@/ui';

/**
 * Reviews on the phone (B18.1a, provider journey): what agents said. Tap
 * one to report it with a reason, or to take a report back while REOS
 * hasn't decided.
 */
export default function ProviderReviewsScreen() {
  const { t, i18n } = useTranslation();
  const [reviews, setReviews] = useState<MyReviews | null>(null);
  const [open, setOpen] = useState<MyReview | null>(null);
  const [reason, setReason] = useState('');
  const [notice, setNotice] = useState<{ tone: 'success' | 'danger'; text: string } | null>(null);

  const load = useCallback(() => {
    void loadMyReviews().then(setReviews);
  }, []);

  useFocusEffect(load);

  const status = (r: MyReview) => (r.decision ? t(`moderation.provider.${r.decision}`) : r.reported ? t('moderation.provider.pending') : null);
  const act = (r: MyReview, why: string | null) =>
    void reportReview(r.id, why)
      .then((next) => {
        setReviews(next);
        setNotice({ tone: 'success', text: why === null ? t('moderation.provider.undo') : t('moderation.provider.reported') });
      })
      .catch((e: Error) => setNotice({ tone: 'danger', text: e.message }))
      .finally(() => setOpen(null));

  return (
    <Screen>
      <TitleBar title={t('moderation.provider.title')} onBack={() => router.back()} />
      <Text tone="muted">{t('moderation.provider.purpose')}</Text>
      {reviews?.average != null ? <Text weight="bold">{t('moderation.provider.average', { average: reviews.average.toLocaleString(i18n.language), count: reviews.count })}</Text> : null}
      {notice ? <Callout tone={notice.tone} title={notice.text} /> : null}
      {reviews && reviews.reviews.length === 0 ? <EmptyState icon={<Icon icon={Star} color="action" size={32} />} title={t('moderation.provider.empty.title')} description={t('moderation.provider.empty.description')} /> : null}
      {reviews?.reviews.map((r) => (
        <ListRow
          key={r.id}
          icon={Star}
          tone={r.decision === 'removed' ? 'neutral' : r.rating >= 4 ? 'success' : 'warning'}
          title={`${r.agent} · ${t('moderation.provider.stars', { count: r.rating })}`}
          subtitle={[r.body, status(r)].filter(Boolean).join(' · ')}
          onPress={
            r.decision
              ? undefined
              : () => {
                  setOpen(r);
                  setReason('');
                }
          }
        />
      ))}

      <Sheet open={open !== null} onClose={() => setOpen(null)} title={open ? t('moderation.provider.reasonLabel', { name: open.agent }) : ''}>
        {open?.body ? <Text>{open.body}</Text> : null}
        {open?.reported ? (
          <Button label={t('moderation.provider.undo')} variant="secondary" onPress={() => open && act(open, null)} />
        ) : (
          <>
            <TextField label={t('moderation.provider.report')} value={reason} maxLength={300} multiline onChangeText={setReason} />
            <Button label={t('moderation.provider.send')} disabled={reason.trim() === ''} onPress={() => open && act(open, reason.trim())} />
          </>
        )}
      </Sheet>
    </Screen>
  );
}
