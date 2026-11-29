import { router } from 'expo-router';
import { LifeBuoy, Search } from 'lucide-react-native';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ReportProblemSheet } from '@/features/problems/ReportProblemSheet';
import { useProblemReporter } from '@/features/problems/useProblemReporter';
import { type HelpSummary, useHelp } from '@/lib/help';
import { Button, Callout, EmptyState, Eyebrow, Icon, MenuGroup, MenuRow, Screen, Text, TextField, TitleBar } from '@/ui';

/**
 * Help (B20.2a): Me › Help. Search, the role's articles first, then the
 * rest, and "Report a problem" when nothing answers it.
 */
export default function HelpScreen() {
  const { t } = useTranslation();
  const [text, setText] = useState('');
  const [query, setQuery] = useState('');
  const problem = useProblemReporter();

  const { help, failed } = useHelp(query);

  const list = (articles: HelpSummary[]) => (
    <MenuGroup>
      {articles.map((a) => (
        <MenuRow key={a.slug} title={a.title} onPress={() => router.push({ pathname: '/help/[slug]', params: { slug: a.slug } })} />
      ))}
    </MenuGroup>
  );

  return (
    <Screen>
      <TitleBar title={t('help.title')} onBack={() => router.back()} />
      <Text tone="muted">{t('help.purpose')}</Text>
      <TextField
        label={t('help.search')}
        placeholder={t('help.searchHint')}
        value={text}
        maxLength={100}
        returnKeyType="search"
        onChangeText={setText}
        onSubmitEditing={() => setQuery(text.trim())}
      />
      {failed ? <Callout tone="danger" title={t('problems.errors.failed')} live /> : null}

      {help?.results ? (
        <>
          <Eyebrow>{t('help.resultsFor', { query })}</Eyebrow>
          {help.results.length === 0 ? <EmptyState icon={<Icon icon={Search} />} title={t('help.noResults')} description={t('help.noResultsHint')} /> : list(help.results)}
        </>
      ) : null}

      {help ? (
        <>
          <Eyebrow>{t('help.forYou')}</Eyebrow>
          {list(help.mine)}
          {help.others.length > 0 ? (
            <>
              <Eyebrow>{t('help.everything')}</Eyebrow>
              {list(help.others)}
            </>
          ) : null}
        </>
      ) : null}

      <Text tone="muted">{t('help.stillStuck')}</Text>
      <Button variant="secondary" icon={LifeBuoy} label={t('problems.menu')} onPress={() => problem.setOpen(true)} />
      <ReportProblemSheet open={problem.open} onClose={() => problem.setOpen(false)} onSend={problem.send} />
    </Screen>
  );
}
