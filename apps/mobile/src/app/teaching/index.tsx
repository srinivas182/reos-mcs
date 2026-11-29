import { router, useFocusEffect } from 'expo-router';
import { ChartColumn, Star, Users } from 'lucide-react-native';
import { useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { loadInsights, loadStudents, missRate, nudge, type Insights, type Student, type TopicRow } from '@/lib/teaching';
import { Button, Callout, EmptyState, Icon, ListRow, OptionGroup, Screen, SectionTitle, Sheet, Text, TextField, TitleBar } from '@/ui';

/**
 * Insights on the phone (A18.3, instructor journey): the topics students
 * missed most in 30 days (tap one to nudge the students who missed it, with
 * the lesson to review), and the students at risk.
 */
export default function TeachingScreen() {
  const { t } = useTranslation();
  const [insights, setInsights] = useState<Insights | null>(null);
  const [students, setStudents] = useState<Student[]>([]);
  const [open, setOpen] = useState<TopicRow | null>(null);
  const [lesson, setLesson] = useState<string>('none');
  const [note, setNote] = useState('');
  const [notice, setNotice] = useState<{ tone: 'success' | 'danger'; text: string } | null>(null);

  const load = useCallback(() => {
    void loadInsights().then(setInsights);
    void loadStudents().then(setStudents);
  }, []);

  useFocusEffect(load);

  const atRisk = students.filter((s) => s.at_risk);
  const topic = (key: TopicRow['topic']) => t(`practice.topics.${key}`);
  const choose = (row: TopicRow) => {
    setOpen(row);
    setLesson(row.lesson ? String(row.lesson.id) : 'none');
    setNote('');
  };
  const send = () => {
    if (!open) {
      return;
    }
    void nudge(open.topic, lesson === 'none' ? null : Number(lesson), note)
      .then((sent) => setNotice({ tone: 'success', text: t('teaching.mobile.sent', { count: sent }) }))
      .catch((e: Error) => setNotice({ tone: 'danger', text: e.message }))
      .finally(() => setOpen(null));
  };

  return (
    <Screen>
      <TitleBar title={t('teaching.insights.title')} onBack={() => router.back()} />
      <Text tone="muted">{t('teaching.insights.purpose')}</Text>
      {insights && insights.answers > 0 ? <Text tone="muted">{t('teaching.insights.summary', { answers: insights.answers, students: insights.students })}</Text> : null}
      {notice ? <Callout tone={notice.tone} title={notice.text} /> : null}

      <SectionTitle>{t('teaching.insights.topics')}</SectionTitle>
      {insights && insights.topics.length === 0 ? <EmptyState icon={<Icon icon={ChartColumn} color="action" size={32} />} title={t('teaching.insights.empty.title')} description={t('teaching.insights.empty.description')} /> : null}
      {insights?.topics.map((row) => (
        <ListRow
          key={row.topic}
          icon={ChartColumn}
          tone={missRate(row) >= 0.3 ? 'danger' : 'warning'}
          title={topic(row.topic)}
          subtitle={[t('teaching.insights.topicLine', { missed: row.missed, answered: row.answered, students: row.students }), row.lesson ? t('teaching.insights.lesson', { lesson: row.lesson.title }) : null].filter(Boolean).join(' · ')}
          onPress={() => choose(row)}
        />
      ))}

      <SectionTitle>{t('teaching.mobile.atRisk', { count: atRisk.length })}</SectionTitle>
      {students.length === 0 ? <EmptyState icon={<Icon icon={Users} color="action" size={32} />} title={t('teaching.students.empty.title')} description={t('teaching.students.empty.description')} /> : null}
      {atRisk.map((s) => (
        <ListRow key={s.id} icon={Users} tone="danger" title={s.name} subtitle={s.reasons.map((r) => t(`teaching.students.reasons.${r}`)).join(' · ')} />
      ))}

      <ListRow icon={Star} tone="info" title={t('teaching.reviews.title')} subtitle={t('teaching.reviews.purpose')} onPress={() => router.push('/teaching/reviews')} />

      <Sheet open={open !== null} onClose={() => setOpen(null)} title={open ? t('teaching.nudge.title', { topic: topic(open.topic) }) : ''}>
        <Text tone="muted">{t('teaching.nudge.hint')}</Text>
        <OptionGroup
          label={t('teaching.nudge.lesson')}
          options={[{ value: 'none', label: t('teaching.nudge.noLesson') }, ...(insights?.lessons ?? []).map((l) => ({ value: String(l.id), label: l.title, description: l.course }))]}
          value={lesson}
          onChange={setLesson}
        />
        <TextField label={t('teaching.nudge.note')} value={note} maxLength={500} multiline onChangeText={setNote} />
        <Button label={t('teaching.nudge.send')} onPress={send} />
      </Sheet>
    </Screen>
  );
}
