<?php

declare(strict_types=1);

namespace App\Content\Player;

/**
 * The instructor without Bedrock keys (demo and tests): answers with the
 * best passage from the course, word for word, and quizzes from the
 * passages. It never makes anything up.
 *
 * @phpstan-import-type Source from AskInstructor
 * @phpstan-import-type Answer from AskInstructor
 */
final class SimulatedInstructor
{
    /**
     * @param  list<Source>  $passages
     * @return Answer
     */
    public static function answer(array $passages, string $mode, ?string $previous, string $language, ?int $seed = null): array
    {
        $seed ??= random_int(0, 9999);
        $best = $passages[0];
        $text = self::sentences($best['text'], 3);
        $answer = match ($mode) {
            'simpler' => self::text('learn.ask.sim.simpler', ['text' => self::sentences($previous ?? $best['text'], 1)], $language),
            'spanish' => self::text('learn.ask.sim.spanish', ['text' => $text], 'es'),
            default => $text,
        };

        return ['answer' => $answer, 'sources' => [$best], 'quiz' => $mode === 'quiz' ? self::quiz($passages, $language, $seed) : null, 'engine' => 'simulator', 'found' => true];
    }

    /**
     * Which of these is from the lesson: a line from the lesson's passages
     * (which one, and where it sits, change with the seed), against first
     * sentences of other lessons (or "None of these").
     *
     * @param  list<Source>  $passages
     * @return array{prompt: string, options: list<string>, correct: int, explanation: string}
     */
    private static function quiz(array $passages, string $language, int $seed = 0): array
    {
        // A different line from the lesson each time, in a different place (S23.13, B281).
        $lines = [];

        foreach ($passages as $passage) {
            if ($passage['lesson'] !== $passages[0]['lesson']) {
                continue;
            }
            foreach (preg_split('/(?<=[.!?])\s+/u', trim((string) preg_replace('/\s+/u', ' ', $passage['text']))) ?: [] as $line) {
                if (mb_strlen($line) >= 20 && ! in_array($line, $lines, true) && preg_match('/^\s*(welcome|hi|hello|bienvenid|hola|next|up next|coming up|siguiente|a continuación)\b/iu', $line) !== 1) {
                    $lines[] = $line;
                }
            }
        }

        $right = $lines === [] ? self::sentences($passages[0]['text'], 1) : $lines[$seed % count($lines)];
        $others = [];

        foreach (array_slice($passages, 1) as $passage) {
            // Only other lessons' lines: another line from this lesson would be
            // a second right answer marked wrong (S23.8, B138).
            if ($passage['lesson'] === $passages[0]['lesson']) {
                continue;
            }
            $sentence = self::sentences($passage['text'], 1);
            if ($sentence !== $right && ! in_array($sentence, $others, true) && count($others) < 2) {
                $others[] = $sentence;
            }
        }

        $correct = $seed % (count($others) + 1);
        $options = $others;
        array_splice($options, $correct, 0, [$right]);
        $options[] = self::text('learn.ask.sim.none', [], $language);

        return [
            'prompt' => self::text('learn.ask.sim.quizPrompt', ['lesson' => $passages[0]['lesson']], $language),
            'options' => $options,
            'correct' => $correct,
            'explanation' => self::text('learn.ask.sim.quizWhy', ['lesson' => $passages[0]['lesson']], $language),
        ];
    }

    private static function sentences(string $text, int $count): string
    {
        $parts = preg_split('/(?<=[.!?])\s+/u', trim((string) preg_replace('/\s+/u', ' ', $text))) ?: [];

        return trim(implode(' ', array_slice($parts, 0, $count)));
    }

    /** @param  array<string, string>  $replace */
    private static function text(string $key, array $replace, string $language): string
    {
        $text = __($key, $replace, $language);

        return is_string($text) ? $text : $key;
    }
}
