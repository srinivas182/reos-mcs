import * as DocumentPicker from 'expo-document-picker';
import { ImagePlus } from 'lucide-react-native';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import type { PickedFile } from '@/lib/messages';
import type { ProblemKind } from '@/lib/problems';
import { Button, Callout, PillGroup, Sheet, Text, TextField } from '@/ui';

/**
 * "Report a problem" on the phone (B19.4): a sheet from Me, like the
 * screen's other sheets. What kind, what happened, an optional screenshot,
 * and what else goes with it.
 */
export function ReportProblemSheet({ open, onClose, onSend }: { open: boolean; onClose: () => void; onSend: (kind: ProblemKind, body: string, screenshot: PickedFile | null) => Promise<boolean> }) {
  const { t } = useTranslation();
  const [kind, setKind] = useState<ProblemKind>('broken');
  const [body, setBody] = useState('');
  const [screenshot, setScreenshot] = useState<PickedFile | null>(null);
  const [busy, setBusy] = useState(false);
  const [failed, setFailed] = useState(false);

  const reset = () => {
    setKind('broken');
    setBody('');
    setScreenshot(null);
    setFailed(false);
  };

  const pick = async () => {
    const picked = await DocumentPicker.getDocumentAsync({ type: ['image/png', 'image/jpeg', 'image/webp'], copyToCacheDirectory: true });
    const file = picked.canceled ? undefined : picked.assets[0];
    if (file) setScreenshot({ uri: file.uri, name: file.name, type: file.mimeType ?? 'image/png' });
  };

  const send = async () => {
    setBusy(true);
    setFailed(false);
    const sent = await onSend(kind, body.trim(), screenshot);
    setBusy(false);
    if (sent) {
      reset();
    } else {
      setFailed(true);
    }
  };

  return (
    <Sheet open={open} onClose={onClose} title={t('problems.title')}>
      <Text tone="muted">{t('problems.intro')}</Text>
      <PillGroup<ProblemKind>
        label={t('problems.kind')}
        value={kind}
        onChange={setKind}
        options={(['broken', 'hard', 'idea'] as const).map((value) => ({ value, label: t(`problems.kinds.${value}`) }))}
      />
      <TextField label={t('problems.body')} hint={t('problems.bodyHint')} value={body} maxLength={4000} multiline onChangeText={setBody} />
      <Button variant="secondary" icon={ImagePlus} label={screenshot ? screenshot.name : t('problems.screenshot')} onPress={() => void pick()} />
      <Callout title={t('problems.sentWith')} body={t('problems.sentWithPhone')} />
      {failed ? <Callout tone="danger" title={t('problems.errors.failed')} live /> : null}
      <Button label={busy ? t('problems.sending') : t('problems.send')} loading={busy} disabled={body.trim().length < 3} onPress={() => void send()} />
    </Sheet>
  );
}
