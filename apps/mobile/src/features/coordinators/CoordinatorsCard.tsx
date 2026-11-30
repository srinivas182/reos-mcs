import { UserCheck } from 'lucide-react-native';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import {
  DEFAULT_SWITCHES,
  type DealCoordinators,
  loadCoordinators,
  PARTS,
  removeShare,
  setSwitches,
  shareByEmail,
  shareWith,
  splitShares,
  type Switches,
} from '@/lib/coordinators';
import { Button, Callout, Card, ChoiceRow, EmptyState, Icon, SectionTitle, SwitchRow, Text, TextField, useUndoToast } from '@/ui';

/**
 * Transaction coordinators on the phone's deal screen (B17.1, A21.2): who
 * the deal is shared with and what they see, sharing with a connected
 * coordinator or one outside REOS by email, and removing access.
 */
export function CoordinatorsCard({ deal, closed }: { deal: string; closed: boolean }) {
  const { t } = useTranslation();
  const toast = useUndoToast();
  const [view, setView] = useState<DealCoordinators | null>(null);
  const [chosen, setChosen] = useState<number | null>(null);
  const [parts, setParts] = useState<Switches>(DEFAULT_SWITCHES);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [spanish, setSpanish] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const load = () => loadCoordinators(deal).then(setView);
  useEffect(() => {
    void loadCoordinators(deal).then(setView);
  }, [deal]);

  const run = async (work: () => Promise<void>) => {
    setBusy(true);
    setError(null);
    try {
      await work();
      await load();
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  };
  const label = (part: (typeof PARTS)[number]) => t(`coordinators.share.parts.${part}`);
  const done = (status: 'pending' | 'active', who: string) =>
    toast({ message: status === 'pending' ? t('coordinators.share.requested', { name: who }) : t('coordinators.share.shared', { name: who }) });

  if (view === null) {
    return null;
  }

  const { open, ended } = splitShares(view.shares);
  const available = view.coordinators.filter((c) => !open.some((s) => !s.guest && s.coordinator === c.name));

  return (
    <>
      <SectionTitle>{t('coordinators.share.title')}</SectionTitle>
      <Text tone="muted">{t('coordinators.share.purpose')}</Text>
      {error ? <Callout tone="danger" title={error} /> : null}
      {open.map((share) => (
        <Card key={share.id}>
          <Text weight="semibold">{share.guest ? `${share.coordinator} · ${t('coordinators.share.byEmail.byEmail')}` : share.coordinator}</Text>
          <Text tone="muted">{share.status === 'pending' ? t('coordinators.share.pending') : t('coordinators.share.active')}</Text>
          {PARTS.map((part) => (
            <SwitchRow
              key={part}
              label={label(part)}
              value={share.switches[part]}
              disabled={busy || (share.guest && part === 'messages')}
              onValueChange={(on) => void run(() => setSwitches(share.id, { ...share.switches, [part]: on }))}
            />
          ))}
          <Button
            variant="ghost"
            label={t('coordinators.share.remove', { name: share.coordinator })}
            disabled={busy}
            onPress={() =>
              void run(async () => {
                await removeShare(share.id);
                toast({ message: t('coordinators.share.removed', { name: share.coordinator }) });
              })
            }
          />
        </Card>
      ))}
      {closed ? (
        <Text tone="muted">{t('coordinators.share.closedNote')}</Text>
      ) : (
        <>
          {view.approval ? <Text tone="muted">{t('coordinators.share.approvalNote')}</Text> : null}
          {view.coordinators.length === 0 ? (
            <EmptyState icon={<Icon icon={UserCheck} color="action" size={32} />} title={t('coordinators.share.none')} description={t('coordinators.share.noneHint')} />
          ) : null}
          {available.length > 0 ? (
            <Card>
              {available.map((c) => (
                <ChoiceRow key={c.id} title={c.name} detail={c.business === c.name ? undefined : c.business} selected={chosen === c.id} onPress={() => setChosen(c.id)} />
              ))}
              {PARTS.map((part) => (
                <SwitchRow key={part} label={label(part)} value={parts[part]} onValueChange={(on) => setParts({ ...parts, [part]: on })} />
              ))}
              <Button
                label={t('coordinators.share.share')}
                loading={busy}
                disabled={chosen === null}
                onPress={() =>
                  void run(async () => {
                    const who = available.find((c) => c.id === chosen);
                    if (who === undefined) return;
                    done(await shareWith(deal, who.id, parts), who.name);
                    setChosen(null);
                    setParts(DEFAULT_SWITCHES);
                  })
                }
              />
            </Card>
          ) : null}
          <Card>
            <Text weight="semibold">{t('coordinators.share.byEmail.title')}</Text>
            <Text tone="muted">{t('coordinators.share.byEmail.hint')}</Text>
            <TextField label={t('coordinators.share.byEmail.name')} value={name} maxLength={120} onChangeText={setName} />
            <TextField label={t('coordinators.share.byEmail.email')} value={email} maxLength={255} keyboardType="email-address" autoCapitalize="none" onChangeText={setEmail} />
            <SwitchRow label={t('portal.panel.es')} value={spanish} onValueChange={setSpanish} />
            <Button
              variant="secondary"
              label={t('coordinators.share.byEmail.share')}
              loading={busy}
              disabled={name.trim() === '' || email.trim() === ''}
              onPress={() =>
                void run(async () => {
                  const status = await shareByEmail(deal, name.trim(), email.trim(), spanish ? 'es' : 'en', parts);
                  toast({ message: status === 'pending' ? t('coordinators.share.requested', { name: name.trim() }) : t('coordinators.share.byEmail.shared', { name: name.trim() }) });
                  setName('');
                  setEmail('');
                })
              }
            />
          </Card>
        </>
      )}
      {ended.map((share) => (
        <Text key={share.id} tone="muted">
          {[share.coordinator, t(`coordinators.share.ended.${(share.end_reason ?? 'closed') as 'closed'}`), share.note ? t('coordinators.share.note', { note: share.note }) : null].filter(Boolean).join(' · ')}
        </Text>
      ))}
    </>
  );
}
