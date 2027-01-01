<?php

declare(strict_types=1);

namespace App\Content\Learning;

use App\Authorization\Role;
use App\Billing\Entitlements;
use App\Content\CourseStatus;
use App\Content\CourseType;
use App\Content\Extraction\Captions;
use App\Content\Knowledge\KnowledgeSearch;
use App\Content\Knowledge\SearchHit;
use App\Content\MediaKind;
use App\Content\MediaStatus;
use App\Content\Video\VideoHosts;
use App\Enums\Locale;
use App\Models\Course;
use App\Models\CourseProgress;
use App\Models\Lesson;
use App\Models\LessonMedia;
use App\Models\LessonProgress;
use App\Models\LessonVersion;
use App\Models\User;
use App\Services\Authorization\ActiveRole;
use App\Services\Content\LessonFiles;
use App\Services\States\PersonStates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * What a learner sees (A5.3b; web Learn, phone Learn screen 8): live courses
 * for their current state, search inside them, and a lesson opened at the
 * heading, page or second a search result points to. Each course's first
 * lesson is free; the rest need its feature (`learn.<course type>`) from a
 * purchase, subscription or sponsored seat (B5.1).
 */
final readonly class Learning
{
    /** Signed media links last this long; the page asks again after. */
    private const LINK_MINUTES = 120;

    public function __construct(private PersonStates $states, private KnowledgeSearch $search, private VideoHosts $videos, private Entitlements $entitlements, private ActiveRole $roles) {}

    /**
     * The kinds of course Learn lists for the person's role now (S23.4,
     * B035): a candidate learns for the exam, a licensed agent for CE and
     * after. A lesson someone was sent to still opens.
     *
     * @return list<string>|null null: every kind
     */
    public function kinds(User $user): ?array
    {
        return match ($this->roles->for($user)?->role) {
            Role::Candidate => [CourseType::Qualifying->value, CourseType::TestPrep->value],
            Role::Agent, Role::Broker, Role::Mentor => [CourseType::Ce->value, CourseType::PostLicence->value, CourseType::Elective->value],
            default => null,
        };
    }

    public function state(User $user): string
    {
        return $this->states->current($user);
    }

    /**
     * Live courses in the person's state, with their lessons.
     *
     * CE and qualifying courses carry their label (`credit`) only with an
     * approval in force in the state for the way they're delivered (A7.1).
     *
     * Each course has the person's progress (A8.2): the share done and whether it's complete; each lesson whether it's done.
     *
     * @return list<array{id: int, title: string, type: string, hours: float|null, credit: array{number: string, hours: float|null}|null, unlocked: bool, progress: array{percent: int, completed: bool}, lessons: list<array{id: int, title: string, minutes: int|null, language: string, locked: bool, done: bool}>}>
     */
    public function courses(User $user, bool $forRole = false): array
    {
        $state = $this->state($user);
        $features = $this->entitlements->features($user, $state);
        $courseProgress = CourseProgress::query()->where('user_id', $user->id)->get()->keyBy('course_id');
        $done = LessonProgress::query()->where('user_id', $user->id)->whereNotNull('completed_at')->pluck('lesson_id')->all();

        $language = self::language($user);

        return array_values(Course::query()
            ->where('status', CourseStatus::Live)
            ->forStates([$this->state($user)])
            ->when($forRole ? $this->kinds($user) : null, static fn (Builder $q, array $kinds) => $q->whereIn('type', $kinds))
            ->with(['approvals', 'lessons' => static fn ($q) => $q->learnable()->select(['id', 'course_id', 'title', 'minutes', 'language', 'position'])])
            ->orderBy('title')
            ->get()
            // An English learner isn't shown a course that is only in Spanish,
            // unless they've started it (S23.8, B121). Spanish learners see
            // every course: many are in English only.
            ->filter(static fn (Course $course): bool => $language === 'es' || $course->lessons->isEmpty()
                || $course->lessons->contains(static fn (Lesson $l): bool => $l->language === $language)
                || $courseProgress->has($course->id))
            ->map(static function (Course $course) use ($features, $state, $courseProgress, $done): array {
                $unlocked = in_array(Entitlements::courseFeature($course->type), $features, true);
                $approval = $course->type->needsApproval() ? $course->approvalIn($state) : null;

                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'type' => $course->type->value,
                    'hours' => $course->hours === null ? null : (float) $course->hours,
                    'credit' => $approval === null ? null : ['number' => (string) $approval->number, 'hours' => $approval->hours === null ? null : (float) $approval->hours],
                    'unlocked' => $unlocked,
                    'progress' => ['percent' => (int) ($courseProgress->get($course->id)->percent ?? 0), 'completed' => $courseProgress->get($course->id)?->completed_at !== null],
                    'lessons' => array_values($course->lessons->values()->map(static fn (Lesson $lesson, int $index): array => [
                        'id' => $lesson->id,
                        'title' => $lesson->title,
                        'minutes' => $lesson->minutes,
                        'language' => $lesson->language,
                        'locked' => ! $unlocked && $index > 0,
                        'done' => in_array($lesson->id, $done, true),
                    ])->all()),
                ];
            })
            ->all());
    }

    /**
     * The course around a lesson, for the player's outline (S23.23): each
     * unit with its lessons in order, which are done, locked and current,
     * and how far the learner is.
     *
     * @return array{course: array{id: int, title: string}, percent: int, units: list<array{id: int|null, title: string|null, lessons: list<array{id: int, title: string, minutes: int|null, done: bool, locked: bool, current: bool}>}>}
     */
    public function outline(User $user, Lesson $lesson): array
    {
        $course = $lesson->course;
        $unlocked = $this->entitlements->has($user, Entitlements::courseFeature($course->type), $this->state($user));
        $lessons = Lesson::query()->learnable()->where('course_id', $course->id)->orderBy('position')->orderBy('id')
            ->get(['id', 'course_id', 'course_module_id', 'title', 'minutes', 'position']);
        $done = LessonProgress::query()->where('user_id', $user->id)->whereIn('lesson_id', $lessons->pluck('id'))->whereNotNull('completed_at')->pluck('lesson_id')->all();
        $first = $lessons->first()?->id;
        $modules = $course->modules()->orderBy('position')->get(['id', 'title'])->keyBy('id');

        $units = [];
        foreach ($lessons->groupBy(static fn (Lesson $l): int => $l->course_module_id ?? 0) as $moduleId => $group) {
            $units[] = [
                'id' => $moduleId === 0 ? null : (int) $moduleId,
                'title' => $modules->get($moduleId)?->title,
                'position' => $moduleId === 0 ? PHP_INT_MAX : ($group->first()->position ?? 0),
                'lessons' => array_values($group->map(static fn (Lesson $l): array => [
                    'id' => $l->id, 'title' => $l->title, 'minutes' => $l->minutes,
                    'done' => in_array($l->id, $done, true),
                    'locked' => ! $unlocked && $l->id !== $first,
                    'current' => $l->id === $lesson->id,
                ])->all()),
            ];
        }
        usort($units, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        return [
            'course' => ['id' => $course->id, 'title' => $course->title],
            'percent' => $lessons->isEmpty() ? 0 : (int) round(100 * count($done) / $lessons->count()),
            'units' => array_map(static fn (array $u): array => ['id' => $u['id'], 'title' => $u['title'], 'lessons' => $u['lessons']], $units),
        ];
    }

    /** The learner's language: Spanish when they chose it, otherwise English. */
    private static function language(User $user): string
    {
        return $user->locale === Locale::Spanish ? 'es' : 'en';
    }

    /** @return list<SearchHit> */
    public function search(User $user, string $query, ?string $language = null): array
    {
        $kinds = $this->kinds($user);
        $hits = $this->search->search($query, [$this->state($user)], $language, $kinds === null ? 15 : 40);

        if ($kinds === null) {
            return $hits;
        }

        // Only the courses this role learns from: an agent searching "agency"
        // doesn't get a pre-license course (S23.11, Usha 18).
        $allowed = Course::query()->whereIn('id', array_unique(array_map(static fn (SearchHit $h): int => $h->courseId, $hits)))->whereIn('type', $kinds)->pluck('id')->all();

        return array_slice(array_values(array_filter($hits, static fn (SearchHit $h): bool => in_array($h->courseId, $allowed, true))), 0, 15);
    }

    /** A lesson the person may open: in a live course for their state. */
    public function find(User $user, int $id): ?Lesson
    {
        return Lesson::query()
            ->learnable()
            ->whereKey($id)
            ->whereHas('course', fn (Builder $course) => $course->where('status', CourseStatus::Live)->whereNull('deleted_at')->forStates([$this->state($user)]))
            ->first();
    }

    /** The course's first lesson is free; the rest need the course's feature in the person's state. */
    public function canOpen(User $user, Lesson $lesson): bool
    {
        $first = Lesson::query()->learnable()->where('course_id', $lesson->course_id)->orderBy('position')->orderBy('id')->value('id');

        return $first === $lesson->id || $this->entitlements->has($user, Entitlements::courseFeature($lesson->course->type), $this->state($user));
    }

    /**
     * The lesson to read and watch: its text by heading, slides and documents
     * page by page, the video (Mux with a signed token, or the original file)
     * and its captions with timings. An AI lesson (A7.3) has a video in each
     * language: the learner gets theirs, with captions in their language.
     *
     * @return array<string, mixed>
     */
    public function lesson(Lesson $lesson, string $language = 'en'): array
    {
        $media = $this->published($lesson);
        $video = self::pick($media, $language);
        $captions = $media->first(static fn (LessonMedia $m): bool => $m->kind === MediaKind::Captions);
        $vtt = $video?->captions[$language] ?? ($captions !== null ? $captions->transcript : $video?->transcript);
        $siblings = array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, Lesson::query()->learnable()->where('course_id', $lesson->course_id)->orderBy('position')->orderBy('id')->pluck('id')->all()));
        $at = array_search($lesson->id, $siblings, true);

        return [
            'id' => $lesson->id,
            'title' => $lesson->title,
            'language' => $lesson->language,
            'minutes' => $lesson->minutes,
            'course' => ['id' => $lesson->course->id, 'title' => $lesson->course->title],
            'sections' => self::sections((string) $lesson->body),
            'documents' => array_values($media
                ->filter(static fn (LessonMedia $m): bool => $m->kind === MediaKind::Slides || $m->kind === MediaKind::Document)
                ->map(fn (LessonMedia $m): array => [
                    'id' => $m->id,
                    'kind' => $m->kind->value,
                    'name' => $m->original_name,
                    'url' => $this->link($m),
                    'pages' => array_values(array_filter($m->sections ?? [], static fn (array $s): bool => $s['page'] !== null)),
                ])->all()),
            'video' => $video === null ? null : $this->video($video),
            'transcript' => $vtt === null ? [] : Captions::cues($vtt),
            // An AI lesson's captions in both languages (A8.2), to switch between.
            'captions' => $video?->captions === null ? null : array_map(static fn (string $v): array => Captions::cues($v), $video->captions),
            'previous' => $at === false || $at === 0 ? null : $siblings[$at - 1],
            'next' => $at === false ? null : ($siblings[$at + 1] ?? null),
        ];
    }

    /** Words a minute the phone reads a lesson aloud at, to estimate its length. */
    public const LISTEN_WPM = 150;

    /**
     * The lesson to listen to (A14.2, ADR 0062): its text by heading, or the
     * video's words when it has no text, with how long it takes to read.
     *
     * @return array{sections: list<array{heading: string|null, text: string}>, words: int, seconds: int}
     */
    public function listen(Lesson $lesson, string $language = 'en'): array
    {
        $view = $this->lesson($lesson, $language);
        $sections = array_values(array_filter(self::sections((string) $lesson->body), static fn (array $s): bool => trim($s['text']) !== ''));

        if ($sections === []) {
            $cues = is_array($view['transcript'] ?? null) ? $view['transcript'] : [];
            $text = trim(implode(' ', array_map(static fn (mixed $c): string => is_array($c) && is_string($c['text'] ?? null) ? $c['text'] : '', $cues)));
            $sections = $text === '' ? [] : [['heading' => null, 'text' => $text]];
        }

        $words = array_sum(array_map(static fn (array $s): int => count(preg_split('/\s+/u', trim(($s['heading'] ?? '').' '.$s['text']), -1, PREG_SPLIT_NO_EMPTY) ?: []), $sections));

        return ['sections' => $sections, 'words' => $words, 'seconds' => (int) ceil($words / self::LISTEN_WPM * 60)];
    }

    /** The learner's video: in their language, else the lesson's first (A7.3). */
    public function videoFor(Lesson $lesson, string $language): ?LessonMedia
    {
        return self::pick($this->published($lesson), $language);
    }

    /**
     * The lesson's ready files learners may see: a newer AI video waiting for
     * review stays out until it's published (S23.23).
     *
     * @return Collection<int, LessonMedia>
     */
    private function published(Lesson $lesson): Collection
    {
        $versions = $lesson->versions()->with('renders')->get();
        $pending = $versions->contains(static fn (LessonVersion $v): bool => $v->review_state === 'approved')
            ? $versions->filter(static fn (LessonVersion $v): bool => $v->review_state !== 'approved')->flatMap(static fn (LessonVersion $v) => $v->renders->pluck('lesson_media_id'))->filter()->all()
            : [];

        return $lesson->media()->where('status', MediaStatus::Ready)->whereNotIn('id', $pending)->get();
    }

    /** @param  Collection<int, LessonMedia>  $media */
    private static function pick(Collection $media, string $language): ?LessonMedia
    {
        $videos = $media->filter(static fn (LessonMedia $m): bool => $m->kind === MediaKind::Video);

        return $videos->first(static fn (LessonMedia $m): bool => $m->language === $language) ?? $videos->first();
    }

    /**
     * Lesson text split at its headings (lines starting with "#").
     *
     * @return list<array{heading: string|null, text: string}>
     */
    public static function sections(string $body): array
    {
        $sections = [];
        $heading = null;
        $lines = [];

        foreach (explode("\n", str_replace("\r\n", "\n", $body)) as $line) {
            if (preg_match('/^#{1,6}\s+(.+)$/', $line, $match) === 1) {
                if (trim(implode("\n", $lines)) !== '' || $heading !== null) {
                    $sections[] = ['heading' => $heading, 'text' => trim(implode("\n", $lines))];
                }

                $heading = trim($match[1]);
                $lines = [];

                continue;
            }

            $lines[] = $line;
        }

        if (trim(implode("\n", $lines)) !== '' || $heading !== null) {
            $sections[] = ['heading' => $heading, 'text' => trim(implode("\n", $lines))];
        }

        return $sections;
    }

    /** Caps the phone can choose (screen 26): lower ones save mobile data. */
    public const QUALITIES = ['720p', '540p', '360p'];

    /**
     * The stream (adaptive), plus the same stream capped at each quality for
     * the phone's playback settings (screen 26, Sprint 8 wrap-up).
     *
     * @return array{type: 'hls'|'file', url: string, duration: int|null, poster: string|null, qualities: array<string, string>}
     */
    private function video(LessonMedia $video): array
    {
        $id = $video->mux_playback_id;
        $mux = $id === null ? null : $this->videos->mux();

        if ($mux !== null) {
            $qualities = [];
            foreach (self::QUALITIES as $quality) {
                $qualities[$quality] = "https://stream.mux.com/{$id}.m3u8?token=".$mux->token($id, 'v', self::LINK_MINUTES, ['max_resolution' => $quality]);
            }

            return [
                'type' => 'hls',
                'url' => "https://stream.mux.com/{$id}.m3u8?token=".$mux->token($id, 'v', self::LINK_MINUTES),
                'duration' => $video->duration_seconds,
                'poster' => "https://image.mux.com/{$id}/thumbnail.webp?token=".$mux->token($id, 't', self::LINK_MINUTES),
                'qualities' => $qualities,
            ];
        }

        return ['type' => 'file', 'url' => $this->link($video), 'duration' => $video->duration_seconds, 'poster' => null, 'qualities' => []];
    }

    private function link(LessonMedia $media): string
    {
        return LessonFiles::playableUrl($media, self::LINK_MINUTES);
    }
}
