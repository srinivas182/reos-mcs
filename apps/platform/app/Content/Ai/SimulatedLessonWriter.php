<?php

declare(strict_types=1);

namespace App\Content\Ai;

use App\Content\Builder\CourseBuilder;
use App\Enums\QuizTopic;

/**
 * The lesson writer when Claude isn't set up (demos, tests, the preview):
 * the lesson is the sources' own sentences in order, each citing its
 * passage; questions and flashcards blank out each line's key word, and
 * the "Spanish" is the English marked [ES], which can't be published.
 * Never shown as real AI.
 *
 * @phpstan-import-type Brief from LessonWriter
 * @phpstan-import-type Draft from LessonWriter
 */
final class SimulatedLessonWriter implements LessonWriter
{
    public function engine(): string
    {
        return 'simulated';
    }

    public function write(array $brief): array
    {
        $budget = max(1, $brief['minutes']) * CourseBuilder::WORDS_PER_MINUTE;
        $every = max(1, $brief['checkin_minutes']) * CourseBuilder::WORDS_PER_MINUTE;
        $lines = [];
        $checkins = [];
        $words = 0;
        $sinceCheckin = 0;

        foreach ($brief['passages'] as $n => $passage) {
            foreach (self::sentences($passage['text']) as $sentence) {
                if ($words >= $budget) {
                    break 2;
                }

                $lines[] = ['text' => $sentence, 'source' => $n];
                $count = str_word_count($sentence);
                $words += $count;
                $sinceCheckin += $count;

                if ($sinceCheckin >= $every) {
                    $checkins[] = ['after_line' => count($lines) - 1, 'prompt' => 'Still with us? Tap Continue to keep your seat time.'];
                    $sinceCheckin = 0;
                }
            }
        }

        $questions = [];
        $flashcards = [];
        // Key words from the whole lesson: each question's wrong answers are
        // other lines' key words, so the options are real terms (B070).
        $keys = array_map(static fn (array $l): ?string => self::keyWord($l['text']), $lines);
        $pool = array_values(array_unique([...array_filter($keys, static fn (?string $k): bool => $k !== null), ...array_filter(self::longWords(implode(' ', array_column($lines, 'text'))), static fn (string $w): bool => ! in_array(mb_strtolower($w), self::PLAIN, true))]));

        // The lesson's topic from its title and words, not always Texas rules (S23.15, B353).
        $topic = self::topicOf($brief['title'].' '.implode(' ', array_column($lines, 'text')));

        foreach ($lines as $i => $line) {
            $key = $keys[$i];

            // Signposts ("Welcome back. Today we talk about…", "Next: …") teach nothing to test.
            if ($key === null || preg_match('/^\s*(welcome|hi|hello|today we|in this lesson|next|up next|coming up)\b/iu', $line['text']) === 1) {
                continue;
            }

            $blanked = self::blank($line['text'], $key);
            $others = array_values(array_filter($pool, static fn (string $k): bool => mb_strtolower($k) !== mb_strtolower($key)));

            if (count($questions) < CourseBuilder::QUESTIONS_PER_LESSON && $i % 2 === 0 && count($others) >= 3) {
                $wrong = array_slice([...array_slice($others, $i % count($others)), ...$others], 0, 3);
                $correct = $i % 4;
                $options = $wrong;
                array_splice($options, $correct, 0, [$key]);
                $questions[] = [
                    'prompt' => 'Which word completes the sentence? '.mb_substr($blanked, 0, 220),
                    'options' => $options,
                    'correct' => $correct,
                    'explanation' => 'The lesson says: '.mb_substr($line['text'], 0, 220),
                    'source' => $line['source'],
                    'topic' => $topic,
                ];
            }

            if (count($flashcards) < CourseBuilder::FLASHCARDS_PER_LESSON) {
                $flashcards[] = ['front' => mb_substr($blanked, 0, 220), 'back' => $key, 'source' => $line['source']];
            }
        }

        return Drafts::clean(['title' => $brief['title'], 'lines' => $lines, 'checkins' => $checkins, 'questions' => $questions, 'flashcards' => $flashcards], count($brief['passages']), $brief['title']);
    }

    public function translate(array $texts): array
    {
        return array_map(static fn (string $text): string => self::PLACEHOLDER.$text, $texts);
    }

    /** Spanish written by the simulator: the English with this mark in front. Never published (B067). */
    public const PLACEHOLDER = '[ES] ';

    public static function isPlaceholder(?string $text): bool
    {
        return $text !== null && str_starts_with($text, self::PLACEHOLDER);
    }

    /** The exam topic a lesson is about, by the words it uses most; Texas rules when none stands out. */
    private static function topicOf(string $text): string
    {
        $text = mb_strtolower($text);
        $words = [
            QuizTopic::Agency->value => ['agency', 'agent', 'intermediary', 'fiduciary', 'represent', 'iabs', 'disclos'],
            QuizTopic::Contracts->value => ['contract', 'option period', 'earnest', 'addend', 'amendment', 'closing date'],
            QuizTopic::Finance->value => ['loan', 'mortgage', 'lender', 'interest rate', 'financing', 'appraisal'],
            QuizTopic::Ownership->value => ['title', 'deed', 'easement', 'ownership', 'homestead', 'lien'],
        ];
        $best = QuizTopic::StateRules->value;
        $bestCount = 1;

        foreach ($words as $topic => $terms) {
            $count = array_sum(array_map(static fn (string $t): int => substr_count($text, $t), $terms));

            if ($count > $bestCount) {
                [$best, $bestCount] = [$topic, $count];
            }
        }

        return $best;
    }

    /** Long words that say nothing about the subject, so they're never the blank (S23.13, B292). */
    private const PLAIN = ['before', 'after', 'always', 'should', 'during', 'within', 'without', 'another', 'because', 'around', 'through', 'between',
        'people', 'really', 'little', 'something', 'anything', 'everything', 'nothing', 'someone', 'anyone', 'everyone', 'whether', 'either', 'neither',
        'though', 'although', 'therefore', 'however', 'instead', 'already', 'usually', 'often', 'things', 'thing', 'others', 'their', 'there', 'these', 'those',
        'today', 'welcome', 'remember', 'important', 'example', 'talk', 'about', 'which', 'where', 'would', 'could'];

    /**
     * The sentence's key word: its longest subject word of 6 letters or more,
     * or null. Not an everyday word, and not part of a name ("Information About
     * Brokerage Services"), where a blank tests nothing (S23.13, B292).
     */
    private static function keyWord(string $sentence): ?string
    {
        $first = preg_match('/^\P{L}*(\p{L}+)/u', $sentence, $m) === 1 ? $m[1] : '';

        foreach (self::longWords($sentence) as $word) {
            $capital = mb_strtoupper(mb_substr($word, 0, 1)) === mb_substr($word, 0, 1);

            if (in_array(mb_strtolower($word), self::PLAIN, true) || ($capital && $word !== $first)) {
                continue;
            }

            return $word;
        }

        return null;
    }

    /**
     * Words of 6 letters or more, longest first.
     *
     * @return list<string>
     */
    private static function longWords(string $text): array
    {
        preg_match_all('/\p{L}[\p{L}\'’-]{5,}/u', $text, $m);
        $words = $m[0];
        usort($words, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        return $words;
    }

    /** The sentence with its key word replaced by a blank. */
    private static function blank(string $sentence, string $key): string
    {
        return preg_replace('/(?<!\p{L})'.preg_quote($key, '/').'(?!\p{L})/u', '_____', $sentence, 1) ?? $sentence;
    }

    /** @return list<string> */
    private static function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?])\s+/u', trim(preg_replace('/\s+/u', ' ', $text) ?? ''));

        return array_values(array_filter(array_map(trim(...), $parts === false ? [] : $parts), static fn (string $s): bool => str_word_count($s) >= 3));
    }
}
