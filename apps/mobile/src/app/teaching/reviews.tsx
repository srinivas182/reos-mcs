import { router, useFocusEffect } from 'expo-router';
import { Star } from 'lucide-react-native';
import { useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { loadReviews, reply, type Review, type Reviews } from '@/lib/teaching';
import { Button, Callout, EmptyState, Icon, ListRow, Screen, Sheet, Text, TextField, TitleBar } from '@/ui';

/**
 * Reviews on the phone (A18.3, instructor and mentor journeys): ratings
 * that count, the average, and a reply sheet; the student is told.
 */
export default function ReviewsScreen() {
  const { t, i18n } = useTranslation();
  const [reviews, setReviews] = useState<Reviews | null>(null);
  const [open, setOpen] = useState<Review | null>(null);
  const [text, setText] = useState('');
  const [notice, setNotice] = useState<{ tone: 'success' | 'danger'; text: string } | null>(null);

  const load = useCallback(() => {
    void loadReviews().then(setReviews);
  }, []);

  useFocusEffect(load);

  const save = () => {
    if (!open) {
      return;
    }
    void reply(open.uuid, text.trim())
      .then(() => setNotice({ tone: 'success', text: t('teaching.mobile.saved') }))
      .catch((e: Error) => setNotice({ tone: 'danger', text: e.message }))
      .finally(() => {
        setOpen(null);
        load();
      });
  };

  return (
    <Screen>
      <TitleBar title={t('teaching.reviews.title')} onBack={() => router.back()} />
      <Text tone="muted">{t('teaching.reviews.purpose')}</Text>
      {reviews?.average != null ? <Text weight="bold">{t('teaching.reviews.average', { average: reviews.average.toLocaleString(i18n.language), count: reviews.count })}</Text> : null}
      {notice ? <Callout tone={notice.tone} title={notice.text} /> : null}
      {reviews && reviews.reviews.length === 0 ? <EmptyState icon={<Icon icon={Star} color="action" size={32} />} title={t('teaching.reviews.empty.title')} description={t('teaching.reviews.empty.description')} /> : null}
      {reviews?.reviews.map((r) => (
        <ListRow
          key={r.uuid}
          icon={Star}
          tone={r.rating >= 4 ? 'success' : 'warning'}
          title={`${r.student} · ${t('teaching.reviews.stars', { count: r.rating })}`}
          subtitle={[r.comment, r.reply ? `${t('teaching.reviews.yourReply')}: ${r.reply}` : t('teaching.reviews.reply')].filter(Boolean).join(' · ')}
          onPress={() => {
            setOpen(r);
            setText(r.reply ?? '');
          }}
        />
      ))}

      <Sheet open={open !== null} onClose={() => setOpen(null)} title={open ? t('teaching.reviews.replyLabel', { name: open.student }) : ''}>
        {open?.comment ? <Text>{open.comment}</Text> : null}
        <TextField label={t('teaching.reviews.yourReply')} value={text} maxLength={1000} multiline onChangeText={setText} />
        <Button label={t('teaching.reviews.save')} disabled={text.trim() === ''} onPress={save} />
      </Sheet>
    </Screen>
  );
}
