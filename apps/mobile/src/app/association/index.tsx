import { router, useFocusEffect } from 'expo-router';
import { CalendarDays, GraduationCap, Landmark } from 'lucide-react-native';
import { Fragment, useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Linking } from 'react-native';

import { hasSeats, loadMyAssociations, priceKeys, setEnrolment, setRegistration, type AssociationEvent, type MyAssociation } from '@/lib/association';
import { Callout, EmptyState, Icon, ListRow, Screen, SectionTitle, Text, TitleBar } from '@/ui';

/**
 * My association on the phone (A18.1b): events with the CE they count for
 * (tap to register, or to join online once registered) and programs.
 * Paid events (C21.7): the price is on the row, and a paid seat opens
 * checkout in the browser.
 */
export default function MyAssociationScreen() {
  const { t, i18n } = useTranslation();
  const [list, setList] = useState<MyAssociation[] | null>(null);
  const [notice, setNotice] = useState<{ tone: 'success' | 'danger'; text: string } | null>(null);

  const load = useCallback(() => {
    void loadMyAssociations().then(setList);
  }, []);

  useFocusEffect(load);

  const when = (iso: string, minutes: number) => t('associations.events.when', { date: new Date(iso).toLocaleString(i18n.language, { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }), minutes });
  const ce = (e: AssociationEvent) => (e.ce === null ? t('associations.events.notCe') : t('associations.events.ceNote', { hours: e.ce.hours, course: e.ce.course_number }));
  const money = (cents: number) => new Intl.NumberFormat(i18n.language, { style: 'currency', currency: 'USD', minimumFractionDigits: cents % 100 === 0 ? 0 : 2 }).format(cents / 100);
  const prices = (e: AssociationEvent) => priceKeys(e)?.map((p) => t(p.key, { price: p.price === undefined ? '' : money(p.price) })).join(' · ');
  const register = (e: AssociationEvent) =>
    void setRegistration(e.id, true)
      .then((r) => (r.status === 'held' && r.checkout_url ? Linking.openURL(r.checkout_url) : setNotice({ tone: 'success', text: t('associations.mine.registered') })))
      .catch((err: Error) => setNotice({ tone: 'danger', text: err.message }))
      .finally(load);
  const act = (work: Promise<unknown>, text: string) =>
    void work
      .then(() => setNotice({ tone: 'success', text }))
      .catch((e: Error) => setNotice({ tone: 'danger', text: e.message }))
      .finally(load);

  return (
    <Screen>
      <TitleBar title={list?.[0]?.name ?? t('associations.mine.title')} onBack={() => router.back()} />
      <Text tone="muted">{t('associations.mine.purpose')}</Text>
      {notice ? <Callout tone={notice.tone} title={notice.text} /> : null}
      {list && list.length === 0 ? <EmptyState icon={<Icon icon={Landmark} color="action" size={32} />} title={t('associations.mine.empty')} description={t('associations.mine.emptyHint')} /> : null}
      {list?.map((a) => (
        <Fragment key={a.id}>
          <Text tone="muted">{`${a.name} · ${t('associations.mine.nrds', { id: a.nrds_id })}`}</Text>
          <SectionTitle>{t('associations.mine.events')}</SectionTitle>
          {a.events.length === 0 ? <Text tone="muted">{t('associations.mine.noEvents')}</Text> : null}
          {a.events.map((e) => (
            <ListRow
              key={e.id}
              icon={CalendarDays}
              tone={e.mine === 'going' ? 'success' : 'info'}
              title={e.title}
              subtitle={[
                when(e.starts_at, e.minutes),
                e.place,
                ce(e),
                prices(e),
                e.mine === 'going'
                  ? e.join_url
                    ? t('associations.mine.join')
                    : t('associations.mine.registered')
                  : e.mine === 'held'
                    ? t('associations.events.prices.finishPaying', { price: money(e.my_price ?? 0) })
                    : !hasSeats(e)
                      ? t('associations.mine.full')
                      : (e.my_price ?? 0) > 0
                        ? t('associations.events.prices.registerFor', { price: money(e.my_price ?? 0) })
                        : t('associations.mine.register'),
              ]
                .filter(Boolean)
                .join(' · ')}
              onPress={
                e.mine === 'going'
                  ? e.join_url
                    ? () => void Linking.openURL(e.join_url ?? '')
                    : () => act(setRegistration(e.id, false), t('associations.mine.unregistered'))
                  : e.mine === 'held' && e.checkout_url
                    ? () => void Linking.openURL(e.checkout_url ?? '')
                    : hasSeats(e)
                      ? () => register(e)
                      : undefined
              }
            />
          ))}
          <SectionTitle>{t('associations.mine.programs')}</SectionTitle>
          {a.programs.length === 0 ? <Text tone="muted">{t('associations.mine.noPrograms')}</Text> : null}
          {a.programs.map((p) => (
            <ListRow
              key={p.id}
              icon={GraduationCap}
              tone={p.mine === 'completed' ? 'success' : 'info'}
              title={p.title}
              subtitle={p.mine === 'completed' ? t('associations.mine.completed') : p.mine === 'enrolled' ? t('associations.mine.leave') : t('associations.mine.enrol')}
              onPress={p.mine === 'completed' ? undefined : () => act(setEnrolment(p.id, p.mine !== 'enrolled'), p.mine === 'enrolled' ? t('associations.mine.left') : t('associations.mine.enrolled'))}
            />
          ))}
        </Fragment>
      ))}
    </Screen>
  );
}
