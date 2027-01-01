<?php

declare(strict_types=1);

namespace App\Content\Studio;

use App\Content\Ai\LessonPipeline;
use App\Content\Avatars\AvatarVideos;
use App\Content\Builder\CourseBuilder;
use App\Content\Builder\LessonReview;
use App\Content\MediaKind;
use App\Content\Review\LegalRule;
use App\Content\Review\LessonReviews;
use App\Content\TexasExamPrep;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\LessonMedia;
use App\Models\LessonRender;
use App\Models\LessonVersion;
use App\Models\ReviewItem;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Content\LessonFiles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The course studio (S23.23): one workspace where the course lead or an
 * instructor sees the whole course at a glance, makes or re-makes lesson
 * videos without a demo reset, reviews a lesson's script, quiz and cards,
 * and publishes it.
 *
 * Video states, for the outline and the lesson's Video tab:
 * none (no script yet), placeholder (a stand-in video, nothing paid),
 * making, review (a new video waiting for approval while learners keep the
 * published one), ready, failed.
 *
 * @phpstan-type VideoState array{state: 'none'|'placeholder'|'making'|'review'|'ready'|'failed', seconds: int|null, estimate: int}
 */
final readonly class CourseStudio
{
    /** RealPod's title and closing cards add about six seconds to each video. */
    public const CARD_SECONDS = 6;

    public function __construct(
        private LessonPipeline $pipeline,
        private LessonReviews $reviews,
        private CourseBuilder $builder,
        private AvatarVideos $videos,
        private AuditLogger $audit,
    ) {}

    /**
     * The course outline: each unit with its lessons, their status, video,
     * what's left to review and the estimated video length.
     *
     * Expects `modules.lessons.versions.renders` and `modules.lessons.media` loaded.
     *
     * @return list<array<string, mixed>>
     */
    public function outline(Course $course): array
    {
        $versionIds = array_values(array_filter($course->modules->flatMap(static fn (CourseModule $m) => $m->lessons->map(static fn (Lesson $l): ?int => $l->versions->sortByDesc('version')->first()?->id))->all(), is_int(...)));
        $pending = self::pendingItems($versionIds);
        $counts = self::itemCounts($versionIds);
        $languages = count($this->pipeline->languages($course));

        return array_values($course->modules->map(fn (CourseModule $m): array => [
            'id' => $m->id,
            'title' => $m->title,
            // The unit check after its lessons: their questions and flashcards together.
            'checkpoint' => self::checkpoint($m, $counts),
            'lessons' => $m->lessons->sortBy([['position', 'asc'], ['id', 'asc']])->values()->map(function (Lesson $l) use ($pending, $languages): array {
                $version = $l->versions->sortByDesc('version')->first();
                $lines = $version->lines ?? [];
                $approved = $version === null ? 0 : count(array_filter(array_keys($lines), static fn (int $n): bool => $version->review($n)['status'] === 'approved'));

                return [
                    'id' => $l->id,
                    'title' => $l->title,
                    'status' => $l->review_status === null ? 'approved' : $l->review_status->value,
                    'ai' => $version !== null,
                    'flags' => $version === null ? 0 : count($version->flags ?? []),
                    'lines' => ['approved' => $approved, 'total' => count($lines)],
                    'to_review' => $version === null ? 0 : ($pending[$version->id] ?? 0),
                    'video' => self::video($l, $version, $languages),
                ];
            })->all(),
        ])->all());
    }

    /**
     * Everything the lesson panel shows: the review of the latest version
     * (lines, videos, check-ins, flashcards, blockers), its questions and
     * its video state.
     *
     * @return array<string, mixed>|null
     */
    public function panel(Lesson $lesson): ?array
    {
        $version = $this->reviews->latest($lesson);

        if ($version === null) {
            return null;
        }

        $version->load('renders');
        $videos = $lesson->media()->where('kind', MediaKind::Video->value)->whereNotNull('language')->where('status', 'ready')->get()->keyBy('id');
        $flags = collect($version->flags ?? []);
        $items = ReviewItem::query()->where('lesson_version_id', $version->id)->orderBy('kind')->orderBy('id')->get();

        return [
            'lesson' => ['id' => $lesson->id, 'title' => $lesson->title, 'status' => $lesson->review_status === null ? 'approved' : $lesson->review_status->value, 'course' => ['id' => $lesson->course_id, 'title' => $lesson->course->title]],
            'version' => [
                'id' => $version->id, 'version' => $version->version, 'status' => $version->status, 'review_state' => $version->review_state, 'review_note' => $version->review_note,
                'vendor' => $version->vendor, 'credits' => $version->credits,
            ],
            'versions' => $lesson->versions()->reorder('version', 'desc')->get(['version', 'status', 'review_state', 'created_at'])
                ->map(static fn (LessonVersion $v): array => ['version' => $v->version, 'status' => $v->status, 'review_state' => $v->review_state, 'created_at' => $v->created_at?->toIso8601String()])->all(),
            'lines' => array_map(static function (array $line) use ($version, $flags): array {
                $review = $version->review($line['n']);

                return [
                    ...$line,
                    'status' => $review['status'],
                    'rerecord' => $review['rerecord'],
                    'suggestion' => $review['suggestion'],
                    'comments' => $review['comments'],
                    'flags' => $flags->where('line', $line['n'])->map(static fn (array $f): array => [
                        'rule' => $f['rule'], 'language' => $f['language'], 'source' => LegalRule::tryFrom($f['rule'])?->source(),
                    ])->values()->all(),
                ];
            }, $version->lines ?? []),
            'videos' => $version->renders->map(static function (LessonRender $r) use ($videos): array {
                $media = $r->lesson_media_id === null ? null : $videos->get($r->lesson_media_id);

                return [
                    'language' => $r->language, 'status' => $r->status, 'simulated' => $r->simulated, 'seconds' => $r->seconds,
                    'url' => $media instanceof LessonMedia ? LessonFiles::playableUrl($media, 60) : null,
                    // What the vendor said when it failed (S23.24).
                    'failure' => $r->status === LessonRender::FAILED ? $r->failure_detail : null,
                ];
            })->values()->all(),
            'items' => $items->whereIn('kind', ['checkin', 'flashcard'])->values()
                ->map(static fn (ReviewItem $i): array => ['id' => $i->id, 'kind' => $i->kind, 'after_line' => $i->after_line, 'status' => $i->status, 'content' => $i->content])->all(),
            'questions' => $items->where('kind', 'question')->values()->map(static fn (ReviewItem $i): array => [
                'id' => $i->id, 'course' => $lesson->course->title, 'lesson' => $lesson->title, 'topic' => $i->topic,
                'difficulty' => $i->difficulty, 'portion' => $i->portion, 'status' => $i->status, 'reject_reason' => $i->reject_reason,
                'source' => trim((is_string($i->content['source'] ?? null) ? $i->content['source'] : '').(is_int($i->content['page'] ?? null) ? ', p. '.$i->content['page'] : '')),
                'en' => $i->content['en'] ?? null, 'es' => $i->content['es'] ?? null, 'correct' => $i->content['correct'] ?? 0,
            ])->all(),
            'blockers' => array_map(static fn (array $b): array => ['text' => trans_choice($b['key'], $b['count'], ['count' => $b['count']])], $this->reviews->blockers($version)),
            'pending_rerecord' => count($this->reviews->pendingRerecord($version)),
            'video' => self::video($lesson->load('media'), $version, count($this->pipeline->languages($lesson->course))),
        ];
    }

    /**
     * What the studio needs to estimate and make videos: the vendor, whether
     * it's connected (otherwise videos are placeholders) and its price.
     *
     * @return array{vendor: string, live: bool, cost_per_minute: float|null, languages: int}
     */
    public function videoSettings(Course $course): array
    {
        $vendor = $this->builder->settings($course)['vendor'];

        return [
            'vendor' => $vendor,
            'live' => ! $this->videos->for($vendor)->simulated(),
            'cost_per_minute' => $this->videos->costPerMinute($vendor),
            'languages' => count($this->pipeline->languages($course)),
        ];
    }

    /**
     * Makes the real videos of the chosen lessons. Lessons already with a
     * real video, or one being made, are skipped, and so are lessons whose
     * script isn't ready (no script, or a legal flag to fix first).
     *
     * @param  list<int>  $lessonIds
     * @return array{started: int, skipped: int}
     */
    public function make(Course $course, array $lessonIds, User $actor): array
    {
        $started = 0;
        $skipped = 0;
        $lessons = Lesson::query()->where('course_id', $course->id)->whereIn('id', $lessonIds)->with(['versions.renders', 'media'])->get();
        $languages = count($this->pipeline->languages($course));

        foreach ($lessons as $lesson) {
            $version = $lesson->versions->sortByDesc('version')->first();
            $state = self::video($lesson, $version, $languages)['state'];

            if ($version === null || ! self::renderable($version) || in_array($state, ['making', 'review', 'ready'], true)) {
                $skipped++;

                continue;
            }

            $this->pipeline->rerender($version, $actor);
            $started++;
        }

        return ['started' => $started, 'skipped' => $skipped];
    }

    /** Makes one lesson's video again, in every language: a new version, the earlier ones kept. */
    public function remake(Lesson $lesson, User $actor): LessonVersion
    {
        $version = $this->reviews->latest($lesson);

        if ($version === null || ! self::renderable($version)) {
            throw ValidationException::withMessages(['lesson' => __('courseStudio.errors.notRenderable')]);
        }

        if ($version->renders()->whereIn('status', [LessonRender::QUEUED, LessonRender::RENDERING])->exists()) {
            throw ValidationException::withMessages(['lesson' => __('courseStudio.errors.alreadyMaking')]);
        }

        return $this->pipeline->rerender($version, $actor);
    }

    /**
     * A lesson's video state, its length and the estimated length of a new video.
     *
     * @return VideoState
     */
    public static function video(Lesson $lesson, ?LessonVersion $version, int $languages = 2): array
    {
        $estimate = $version === null ? 0 : self::estimateSeconds($version, $languages);

        if ($version === null) {
            $uploaded = $lesson->media->first(static fn (LessonMedia $m): bool => $m->kind === MediaKind::Video);

            return ['state' => $uploaded === null ? 'none' : 'ready', 'seconds' => $uploaded?->duration_seconds, 'estimate' => 0];
        }

        $renders = $version->renders;
        $seconds = $renders->max('seconds');
        $seconds = is_numeric($seconds) ? (int) $seconds : null;

        $state = match (true) {
            // Videos being sent to the vendor in the background count as being made (S23.25).
            $renders->isEmpty() => match ($version->status) {
                LessonVersion::FAILED => 'failed',
                LessonVersion::RENDERING => 'making',
                default => 'none',
            },
            $renders->contains(static fn (LessonRender $r): bool => in_array($r->status, [LessonRender::QUEUED, LessonRender::RENDERING], true)) => 'making',
            $renders->contains(static fn (LessonRender $r): bool => $r->status === LessonRender::FAILED) => 'failed',
            $renders->contains(static fn (LessonRender $r): bool => $r->simulated) => 'placeholder',
            $lesson->review_status === LessonReview::Approved && $version->review_state !== 'approved' => 'review',
            default => 'ready',
        };

        return ['state' => $state, 'seconds' => $seconds, 'estimate' => $estimate];
    }

    /** Seconds of video a new render of this version makes, in all its languages, cards included. */
    public static function estimateSeconds(LessonVersion $version, int $languages = 2): int
    {
        $total = 0;

        foreach (array_slice(['en', 'es'], 0, max(1, $languages)) as $language) {
            $words = array_sum(array_map(static fn (array $l): int => str_word_count($l[$language]), $version->lines ?? []));
            $total += (int) ceil($words * 60 / CourseBuilder::WORDS_PER_MINUTE) + self::CARD_SECONDS;
        }

        return $total;
    }

    /**
     * The exam blueprint for RealPod's Texas exam prep and its library:
     * each unit with its portion, scored questions and lessons. Empty for
     * other courses.
     *
     * @return list<array{key: string, title: string, portion: string, questions: int, lessons: int}>
     */
    public function blueprint(Course $course): array
    {
        if (! in_array($course->slug, [TexasExamPrep::SLUG, TexasExamPrep::LIBRARY_SLUG], true)) {
            return [];
        }

        return array_map(static fn (array $u): array => [
            'key' => $u['key'], 'title' => $u['title']['en'], 'portion' => $u['portion'], 'questions' => $u['questions'], 'lessons' => count($u['lessons']),
        ], TexasExamPrep::outline()['units']);
    }

    /** @param  list<string>  $outcomes */
    public function saveOutcomes(Course $course, array $outcomes, User $actor): void
    {
        $clean = array_values(array_filter(array_map(static fn (string $o): string => trim($o), $outcomes), static fn (string $o): bool => $o !== ''));
        $course->forceFill(['outcomes' => $clean])->save();
        $this->audit->record('course.outcomes_saved', 'course', (string) $course->id, ['count' => count($clean)], $actor, $course->organisation_id);
    }

    /**
     * @param  array<int, array<string, array<string, int>>>  $counts
     * @return array{questions: int, approved: int, flashcards: int}
     */
    private static function checkpoint(CourseModule $module, array $counts): array
    {
        $sum = ['questions' => 0, 'approved' => 0, 'flashcards' => 0];

        foreach ($module->lessons as $lesson) {
            $version = $lesson->versions->sortByDesc('version')->first();
            $c = $version === null ? [] : ($counts[$version->id] ?? []);
            $sum['questions'] += array_sum($c['question'] ?? []);
            $sum['approved'] += $c['question']['approved'] ?? 0;
            $sum['flashcards'] += array_sum($c['flashcard'] ?? []) - ($c['flashcard']['rejected'] ?? 0);
        }

        return $sum;
    }

    /**
     * Review items per version, kind and status.
     *
     * @param  list<int>  $versionIds
     * @return array<int, array<string, array<string, int>>>
     */
    private static function itemCounts(array $versionIds): array
    {
        if ($versionIds === []) {
            return [];
        }

        $counts = [];
        foreach (DB::table('review_items')->whereIn('lesson_version_id', $versionIds)->groupBy('lesson_version_id', 'kind', 'status')
            ->selectRaw('lesson_version_id, kind, status, count(*) as n')->get() as $row) {
            $counts[(int) $row->lesson_version_id][(string) $row->kind][(string) $row->status] = (int) $row->n;
        }

        return $counts;
    }

    /** A version whose script is complete and clean enough to record. */
    private static function renderable(LessonVersion $version): bool
    {
        return ($version->lines ?? []) !== [] && ($version->flags ?? []) === []
            && ! in_array($version->status, [LessonVersion::DRAFTING, LessonVersion::FLAGGED], true);
    }

    /**
     * Check-ins, flashcards and questions still to review, per version.
     *
     * @param  list<int>  $versionIds
     * @return array<int, int>
     */
    private static function pendingItems(array $versionIds): array
    {
        if ($versionIds === []) {
            return [];
        }

        /** @var Collection<int, object{lesson_version_id: int, n: int}> $rows */
        $rows = DB::table('review_items')->whereIn('lesson_version_id', $versionIds)->where('status', 'to_review')
            ->groupBy('lesson_version_id')->selectRaw('lesson_version_id, count(*) as n')->get();

        $pending = [];
        foreach ($rows as $row) {
            $pending[(int) $row->lesson_version_id] = (int) $row->n;
        }

        return $pending;
    }
}
