import { usePathname } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import type { PickedFile } from '@/lib/messages';
import { type ProblemKind, reportProblem, screenBefore } from '@/lib/problems';
import { usePreferences, useUndoToast } from '@/ui';

/**
 * "Report a problem" for any screen that offers it (Me, Help): the sheet's
 * open state, and sending with where the person came from (B19.4).
 */
export function useProblemReporter() {
  const { t, i18n } = useTranslation();
  const pathname = usePathname();
  const preferences = usePreferences();
  const showToast = useUndoToast();
  const [open, setOpen] = useState(false);

  const send = async (kind: ProblemKind, body: string, screenshot: PickedFile | null): Promise<boolean> => {
    try {
      await reportProblem(kind, body, screenshot, { path: screenBefore(pathname), locale: i18n.language, textSize: preferences.textSize });
    } catch {
      return false;
    }
    setOpen(false);
    showToast({ message: t('problems.sent') });

    return true;
  };

  return { open, setOpen, send };
}
