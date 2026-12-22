<?php

declare(strict_types=1);

namespace App\Ask;

use App\Content\Knowledge\KnowledgeSearch;
use App\Content\Knowledge\SearchHit;
use App\Content\Learning\Learning;
use App\Content\Player\SimulatedInstructor;
use App\Models\AskMessage;
use App\Models\AskThread;
use App\Models\InstructorQuestion;
use App\Models\KbPassage;
use App\Models\User;
use App\Practice\MathLab\MathLab;
use App\Services\Ai\AiCredits;
use App\Services\Ai\AiSettings;
use App\Services\Ai\Claude;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Ask, the study mate (A10.1, candidate screen 13, f02, k11; ADR 0039).
 *
 * The answer order (decision 1):
 * 1. **Course content:** the knowledge base across every live course in the
 *    person's state, with the lesson and second to watch. Free.
 * 2. **Beyond the course:** a general answer from Claude, paid for (decided
 *    23 November 2026): a candidate's free monthly credits first (1,000 by
 *    default, set on screen 69), then their sponsor's pool (school,
 *    brokerage or association), then credits they bought; an agent's own
 *    credits.
 * 3. **Otherwise:** say so plainly and offer their instructor (A10.1b) or a
 *    session (A10.2).
 *
 * @phpstan-type Source array{lesson_id: int, lesson: string, seconds: int|null, page: int|null, heading: string|null, text: string}
 * @phpstan-type Quiz array{prompt: string, options: list<string>, correct: int, explanation: string}
 * @phpstan-type Reply array{answer: string, sources: list<Source>, quiz: Quiz|null, covered: bool}
 * @phpstan-type MessageRow array{id: int, role: string, body: string, tier: string|null, mode: string|null, sources: list<Source>, quiz: Quiz|null, math_kind: string|null, sponsor: string|null, created_at: string|null}
 * @phpstan-type ThreadRow array{uuid: string, title: string, updated_at: string|null, instructor: string|null, messages: list<MessageRow>}
 */
final readonly class Ask
{
    public const FEATURE = 'ask';

    public const GENERAL_FEATURE = 'ask_general';

    public const MODES = ['ask', 'simpler', 'spanish', 'quiz'];

    /** Question words that say nothing about the topic. */
    /** Words that make a question about real estate, the exam or studying (English and Spanish stems). */
    private const TOPIC_WORDS = '/\\b(real estate|realt|propert|propied|home|house|casa|vivienda|agent|agente|broker|corredor|licen|exam|examen|trec|contract|contrato|deed|escritura|title|t[ií]tulo|mortgage|hipoteca|loan|pr[eé]stamo|lease|arrend|rent|alquil|tenant|inquilin|landlord|escrow|closing|cierre|apprais|tasaci|commission|comisi|listing|buyer|comprador|seller|vendedor|zoning|zonific|tax|impuest|interest|inter[eé]s|math|matem|square|acre|lot|land|terreno|easement|servidumbre|lien|grav|agency|agencia|disclos|divulg|fair housing|vivienda justa|financ|appraisal|equity|capital gain|depreci|study|estudi|lesson|lecci|quiz|flashcard|course|curso|option period|earnest|inspection|inspecci|survey|hoa|condo|homestead)/iu';

    private const STOP = ['what', 'when', 'where', 'which', 'who', 'why', 'how', 'does', 'the', 'and', 'for', 'can', 'are', 'you', 'que', 'qué', 'cuándo', 'cuando', 'cómo', 'como', 'por', 'para', 'una', 'los', 'las', 'del',
        // Everyday words that say nothing about the subject (S23.13, Usha 19).
        'today', 'tonight', 'tomorrow', 'yesterday', 'now', 'best', 'good', 'tell', 'about', 'with', 'that', 'this', 'there', 'have', 'into', 'from', 'your', 'mean', 'hoy', 'mañana', 'mejor'];

    public function __construct(private KnowledgeSearch $search, private Claude $claude, private AiCredits $credits, private Learning $learning, private AiSettings $settings) {}

    /**
     * A new question (mode `ask`), or a follow-up on the thread's last
     * answer: simpler, in Spanish, or quiz me.
     *
     * @throws ValidationException
     */
    public function ask(User $user, string $question, string $mode, ?AskThread $thread): AskThread
    {
        $previous = null;

        if ($mode !== 'ask') {
            $last = $thread?->messages()->where('role', 'question')->latest('id')->first();
            $answer = $thread?->messages()->where('role', 'answer')->latest('id')->first();
            if ($thread === null || $last === null) {
                throw ValidationException::withMessages(['mode' => __('ask.errors.nothingYet')]);
            }
            $question = $last->body;
            $previous = $answer?->body;
        }

        if (! $this->credits->withinHourlyLimit($user)) {
            throw new HttpException(429, __('crm.insight.limit'));
        }

        $state = $this->learning->state($user);
        $language = $mode === 'spanish' ? 'es' : $user->locale->value;
        $thread ??= AskThread::query()->create(['uuid' => (string) Str::uuid(), 'user_id' => $user->id, 'title' => Str::limit(trim($question), 117, '…', preserveWords: true), 'state_code' => $state]);

        if ($mode === 'ask') {
            AskMessage::query()->create(['ask_thread_id' => $thread->id, 'role' => 'question', 'body' => $question]);
        }

        // Each Quiz me in a thread asks something new (S23.13, B281).
        $seed = $mode === 'quiz' ? $thread->messages()->where('mode', 'quiz')->count() : 0;
        [$reply, $tier, $sponsor] = $this->reply($user, $question, $mode, $previous, $state, $language, $seed);

        DB::transaction(function () use ($thread, $reply, $tier, $sponsor, $mode, $question): void {
            AskMessage::query()->create([
                'ask_thread_id' => $thread->id, 'role' => 'answer', 'body' => $reply['answer'], 'tier' => $tier, 'mode' => $mode,
                'sources' => $reply['sources'], 'quiz' => $reply['quiz'], 'math_kind' => MathLab::kindForText($question), 'sponsor' => $sponsor,
            ]);
            $thread->touch();
        });

        return $thread->refresh();
    }

    /**
     * Content first; beyond it only if someone pays; otherwise a plain "not
     * in your course" with the best passage there is.
     *
     * @return array{0: Reply, 1: string, 2: string|null} the reply, its tier and who paid
     */
    private function reply(User $user, string $question, string $mode, ?string $previous, string $state, string $language, int $seed = 0): array
    {
        $words = array_filter(KnowledgeSearch::words($question), static fn (string $w): bool => mb_strlen($w) >= 3 && ! in_array($w, self::STOP, true));
        $passages = $this->passages($this->search->search($words === [] ? $question : implode(' or ', $words), [$state], null, 5, true));
        // A match on "Texas" alone isn't an answer: the passage must share a word
        // that says what the question is about (S23.11: "What is the capital of Texas?").
        $passages = self::onTopic($passages, $words);
        $claude = $this->claude->client(30);

        if ($passages !== []) {
            $reply = null;
            if ($claude !== null) {
                try {
                    $reply = (new ClaudeTutor($claude['client'], $claude['model']))->answer($question, $passages, $mode, $previous, $language, $state);
                } catch (Throwable $e) {
                    Log::warning('ask.failed', ['error' => $e->getMessage()]);
                }
            }
            $spanish = $reply === null && $mode === 'spanish' ? self::inSpanish($passages[0]) : null;
            $reply ??= $spanish === null ? self::fromSimulator($passages, $mode, $previous, $language, $seed)
                : ['answer' => $spanish['text'], 'sources' => [$spanish], 'quiz' => null, 'covered' => true];
            $this->credits->logFree($user, self::FEATURE, $claude === null ? 'simulator' : 'ai');

            if ($reply['covered']) {
                return [$reply, 'content', null];
            }
        }

        // Not about real estate or the exam at all (S23.4, B017): a polite note, never a paid answer.
        if ($passages === [] && ! self::aboutRealEstate($question)) {
            return [['answer' => self::text('ask.offTopic', [], $language), 'sources' => [], 'quiz' => null, 'covered' => false], 'limited', null];
        }

        // Beyond the course: paid for by the candidate's free monthly credits, then their sponsor, then their own; an agent's own credits.
        $cost = max(0, $this->settings->cost('general_answer'));
        $candidate = $this->credits->forCandidate($user);
        $payer = $candidate ? $this->credits->candidatePayer($user, $cost) : ($this->credits->canSpend($user, $cost) ? 'own' : null);
        $sponsor = $payer === 'sponsor' ? $this->credits->sponsorFor($user, $cost)?->name : null;

        if ($payer !== null) {
            $reply = null;
            if ($claude !== null) {
                try {
                    $reply = (new ClaudeTutor($claude['client'], $claude['model']))->answer($question, [], $mode, $previous, $language, $state);
                } catch (Throwable $e) {
                    Log::warning('ask.general_failed', ['error' => $e->getMessage()]);
                }
            }
            // The demo answer (no Bedrock keys) is charged too, so demos show the credits going down.
            $reply ??= $claude === null ? ['answer' => self::text('ask.sim.general', ['state' => $state], $language), 'sources' => [], 'quiz' => null, 'covered' => true] : null;

            if ($reply !== null) {
                $engine = $claude === null ? 'simulator' : 'ai';
                $candidate ? $this->credits->chargeCandidate($user, $payer, self::GENERAL_FEATURE, $engine, $cost) : $this->credits->charge($user, self::GENERAL_FEATURE, $engine, $cost);

                return [$reply, 'sponsored', $sponsor];
            }
        }

        if ($candidate && $payer === null) {
            return [['answer' => self::text('ask.limitedNoCredits', ['state' => $state], $language), 'sources' => array_slice($passages, 0, 1), 'quiz' => null, 'covered' => false], 'limited', null];
        }

        return [['answer' => self::text('ask.limited', ['state' => $state], $language), 'sources' => array_slice($passages, 0, 1), 'quiz' => null, 'covered' => false], 'limited', null];
    }

    /**
     * The demo study mate (no Bedrock keys): the best passage, word for word.
     *
     * @param  list<Source>  $passages
     * @return Reply
     */
    private static function fromSimulator(array $passages, string $mode, ?string $previous, string $language, int $seed = 0): array
    {
        $answer = SimulatedInstructor::answer($passages, $mode, $previous, $language, $seed);

        return ['answer' => $answer['answer'], 'sources' => $answer['sources'], 'quiz' => $answer['quiz'], 'covered' => true];
    }

    /**
     * @param  list<SearchHit>  $hits
     * @return list<Source>
     */
    private function passages(array $hits): array
    {
        $rows = KbPassage::query()->whereIn('id', array_map(static fn (SearchHit $h): int => $h->passageId, $hits))->get()->keyBy('id');
        $list = [];

        foreach ($hits as $hit) {
            $row = $rows->get($hit->passageId);
            if ($row instanceof KbPassage) {
                $list[] = ['lesson_id' => $hit->lessonId, 'lesson' => $hit->lessonTitle, 'seconds' => $hit->seconds, 'page' => $hit->page, 'heading' => $hit->heading, 'text' => mb_substr(trim($row->content), 0, 1200)];
            }
        }

        return $list;
    }

    /** @return Quiz|null */
    public static function quiz(mixed $quiz): ?array
    {
        if (! is_array($quiz) || ! is_string($quiz['prompt'] ?? null) || ! is_array($quiz['options'] ?? null) || ! is_int($quiz['correct'] ?? null)) {
            return null;
        }

        $options = array_values(array_filter(array_map(static fn (mixed $o): ?string => is_string($o) ? mb_substr(trim($o), 0, 300) : null, $quiz['options']), static fn (?string $o): bool => $o !== null && $o !== ''));

        if (count($options) < 2 || ! isset($options[$quiz['correct']])) {
            return null;
        }

        return ['prompt' => mb_substr($quiz['prompt'], 0, 400), 'options' => array_slice($options, 0, 4), 'correct' => $quiz['correct'] < 4 ? $quiz['correct'] : 0, 'explanation' => is_string($quiz['explanation'] ?? null) ? mb_substr($quiz['explanation'], 0, 600) : ''];
    }

    /** @return ThreadRow */
    public static function thread(AskThread $thread): array
    {
        return [
            'uuid' => $thread->uuid, 'title' => $thread->title, 'updated_at' => $thread->updated_at?->toIso8601String(),
            // A10.1b: whether the last question went to the instructor, and whether they've answered.
            'instructor' => self::instructorStatus($thread),
            'messages' => array_values($thread->messages()->get()->map(self::message(...))->all()),
        ];
    }

    private static function instructorStatus(AskThread $thread): ?string
    {
        $status = InstructorQuestion::query()->where('ask_thread_id', $thread->id)->latest('id')->value('status');

        return is_string($status) ? $status : null;
    }

    /** @return MessageRow */
    public static function message(AskMessage $m): array
    {
        return [
            'id' => $m->id, 'role' => $m->role, 'body' => $m->body, 'tier' => $m->tier, 'mode' => $m->mode, 'sources' => $m->sources ?? [], 'quiz' => $m->quiz,
            'math_kind' => $m->math_kind, 'sponsor' => $m->sponsor, 'created_at' => $m->created_at?->toIso8601String(),
        ];
    }

    /** @param  array<string, string>  $replace */
    private static function text(string $key, array $replace, string $language): string
    {
        $text = __($key, $replace, $language);

        return is_string($text) ? $text : $key;
    }

    /** Words that say where, not what: a passage matching only these doesn't answer the question. */
    private const PLACE_WORDS = ['texas', 'state', 'states', 'estado', 'trec', 'real', 'estate', 'course', 'curso', 'lesson', 'exam', 'examen'];

    /**
     * Passages that share at least one of the question's subject words (the
     * first five letters, so "disclose" finds "disclosure"). When the question
     * has none (only "Texas", say), every passage stays.
     *
     * @param  list<Source>  $passages
     * @param  array<int, string>  $words
     * @return list<Source>
     */
    private static function onTopic(array $passages, array $words): array
    {
        $subject = array_values(array_filter($words, static fn (string $w): bool => ! in_array(mb_strtolower($w), self::PLACE_WORDS, true)));

        if ($subject === []) {
            return $passages;
        }

        // Most of the subject words must be in the passage, not just one of them: "an agency in
        // the CIA" shares "agency" with the agency lesson but isn't about it (S23.13, Usha 19).
        $needed = count($subject) <= 2 ? count($subject) : (int) ceil(count($subject) / 2);

        return array_values(array_filter($passages, static function (array $p) use ($subject, $needed): bool {
            // A greeting line ("Welcome back…") is never the source of an answer.
            if (preg_match('/^\s*(welcome|hi|hello|bienvenid|hola)\b/iu', $p['text']) === 1) {
                return false;
            }

            $text = mb_strtolower($p['text'].' '.$p['lesson'].' '.($p['heading'] ?? ''));
            $hits = count(array_filter($subject, static fn (string $word): bool => str_contains($text, mb_substr(mb_strtolower($word), 0, 5))));

            return $hits >= $needed;
        }));
    }

    /**
     * Without the AI service, the Spanish follow-up uses the lesson's own
     * Spanish text when the lesson has one (S23.11), instead of the English again.
     *
     * @param  Source  $first
     * @return Source|null
     */
    private static function inSpanish(array $first): ?array
    {
        $spanish = KbPassage::query()->where('lesson_id', $first['lesson_id'])->where('language', 'es')->orderBy('position')->get(['content', 'seconds', 'page']);
        $match = $spanish->first(static fn (KbPassage $p): bool => $first['seconds'] !== null && $p->seconds === $first['seconds'])
            ?? $spanish->first(static fn (KbPassage $p): bool => $first['page'] !== null && $p->page === $first['page'])
            ?? ($spanish->count() === 1 ? $spanish->first() : null);

        if (! $match instanceof KbPassage) {
            return null;
        }

        return [...$first, 'text' => mb_substr(trim($match->content), 0, 1200)];
    }

    /** Whether a question is about real estate, the exam or studying, by its words. */
    public static function aboutRealEstate(string $question): bool
    {
        return preg_match(self::TOPIC_WORDS, $question) === 1;
    }
}
