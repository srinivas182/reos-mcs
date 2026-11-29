import { router, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { View } from 'react-native';
import { StyleSheet } from 'react-native-unistyles';

import { type HelpArticle, loadArticle } from '@/lib/help';
import { Callout, Eyebrow, MenuGroup, MenuRow, Screen, Text, TitleBar } from '@/ui';

type Block = HelpArticle['blocks'][number];
type Runs = Extract<Block, { type: 'paragraph' }>['runs'];

function Line({ runs }: { runs: Runs }) {
  return (
    <Text>
      {runs.map((run, i) => (
        <Text key={i} weight={run.bold ? 'semibold' : undefined}>
          {run.text}
        </Text>
      ))}
    </Text>
  );
}

/** A help article (B20.2a): its summary, then headings, paragraphs and steps. */
export default function HelpArticleScreen() {
  const { t } = useTranslation();
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const [article, setArticle] = useState<HelpArticle | null>(null);
  const [failed, setFailed] = useState(false);

  useFocusEffect(
    useCallback(() => {
      void loadArticle(slug)
        .then((loaded) => {
          setFailed(loaded === null);
          setArticle(loaded);
        })
        .catch(() => setFailed(true));
    }, [slug]),
  );

  return (
    <Screen>
      <TitleBar title={article?.title ?? t('help.title')} onBack={() => router.back()} />
      {failed ? <Callout tone="danger" title={t('problems.errors.failed')} live /> : null}
      {article ? (
        <>
          <Text tone="muted">{article.summary}</Text>
          {article.blocks.map((block, i) =>
            block.type === 'heading' ? (
              <Text key={i} variant="headline">
                {block.text}
              </Text>
            ) : block.type === 'paragraph' ? (
              <Line key={i} runs={block.runs} />
            ) : (
              <View key={i} accessibilityRole="list" style={styles.list}>
                {block.items.map((runs, n) => (
                  <View key={n} style={styles.item}>
                    <Text accessibilityElementsHidden importantForAccessibility="no">
                      {block.ordered ? `${n + 1}.` : '•'}
                    </Text>
                    <View style={styles.itemText}>
                      <Line runs={runs} />
                    </View>
                  </View>
                ))}
              </View>
            ),
          )}
          {article.related.length > 0 ? (
            <>
              <Eyebrow>{t('help.related')}</Eyebrow>
              <MenuGroup>
                {article.related.map((a) => (
                  <MenuRow key={a.slug} title={a.title} onPress={() => router.replace({ pathname: '/help/[slug]', params: { slug: a.slug } })} />
                ))}
              </MenuGroup>
            </>
          ) : null}
        </>
      ) : null}
    </Screen>
  );
}

const styles = StyleSheet.create((theme) => ({
  list: { gap: theme.space.sm },
  item: { flexDirection: 'row', gap: theme.space.sm },
  itemText: { flex: 1 },
}));
