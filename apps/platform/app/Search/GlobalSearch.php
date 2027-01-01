<?php

declare(strict_types=1);

namespace App\Search;

use App\Authorization\Membership;
use App\Content\Builder\CourseBuilder;
use App\Models\Lesson;
use App\Models\User;

/**
 * The top bar's global search (S23.24): the courses and lessons the person
 * builds, found by title. Pages come from the person's own menu in the
 * browser; people and tenants open their admin lists, which keep their own
 * identity check, so no personal details are listed here.
 */
final readonly class GlobalSearch
{
    private const LIMIT = 6;

    public function __construct(private CourseBuilder $builder) {}

    /**
     * @return array{courses: list<array{id: int, title: string, lessons: int}>, lessons: list<array{id: int, title: string, course_id: int, course: string}>}
     */
    public function find(User $user, ?Membership $membership, string $query): array
    {
        $none = ['courses' => [], 'lessons' => []];
        $words = array_values(array_filter(preg_split('/\s+/', mb_strtolower(trim($query))) ?: [], static fn (string $w): bool => $w !== ''));

        if ($membership === null || $words === [] || ! $this->builder->builds($membership)) {
            return $none;
        }

        $courses = $this->builder->editable($user, $membership);
        $matches = static fn (string $title): bool => array_all($words, static fn (string $w): bool => str_contains(mb_strtolower($title), $w));

        $lessons = Lesson::query()->whereIn('course_id', $courses->pluck('id'))
            ->where(static function ($q) use ($words): void {
                foreach ($words as $word) {
                    $q->whereRaw('lower(title) like ?', ['%'.addcslashes($word, '%_\\').'%']);
                }
            })
            ->orderBy('position')->orderBy('id')->limit(self::LIMIT)->get(['id', 'title', 'course_id']);

        return [
            'courses' => array_values($courses->filter(static fn ($c): bool => $matches($c->title))->take(self::LIMIT)
                ->map(static fn ($c): array => ['id' => $c->id, 'title' => $c->title, 'lessons' => $c->lessons()->count()])->all()),
            'lessons' => array_values($lessons->map(static fn (Lesson $l): array => [
                'id' => $l->id, 'title' => $l->title, 'course_id' => $l->course_id,
                'course' => (string) $courses->firstWhere('id', $l->course_id)?->title,
            ])->all()),
        ];
    }
}
