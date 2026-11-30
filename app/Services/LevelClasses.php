<?php

namespace App\Services;

use App\Enums\CourseStatus;
use App\Models\AiLevel;
use App\Models\Category;
use App\Models\Course;
use App\Models\LevelInterest;

/**
 * Every AI level is a real class. A level without one gets its own class (a published course with the
 * level's title), so a learner who enrols has a class page, a lessons page and a community from day one,
 * and the owner only has to add chapters, lessons and videos to it in Admin → Courses.
 */
class LevelClasses
{
    public function __construct(private EnrollmentService $enrollments) {}

    /** @return int how many classes were created */
    public function ensure(): int
    {
        $category = Category::where('slug', 'ai')->first() ?? Category::query()->orderBy('id')->first();
        if (! $category) {
            return 0;
        }

        $created = 0;
        foreach (AiLevel::active()->with('course')->get() as $level) {
            if (! $level->course) {
                $slug = 'ai-level-'.$level->number;
                $course = Course::withTrashed()->where('slug', $slug)->first();
                if ($course?->trashed()) {
                    continue; // the owner deleted this class on purpose
                }
                $course ??= $this->create($level, $category, $slug);
                $created += (int) $course->wasRecentlyCreated;
                $level->update(['course_id' => $course->id]);
                $level->setRelation('course', $course);
            }
            $this->enrolWaiting($level);
        }

        return $created;
    }

    private function create(AiLevel $level, Category $category, string $slug): Course
    {
        $in = fn (string $field) => trim((string) ($level->content['prs'][$field] ?? $level->content['en'][$field] ?? ''));
        $free = $level->price_afn === 0;

        return Course::create([
            'slug' => $slug,
            'category_id' => $category->id,
            'title' => $in('title') ?: 'AI Level '.$level->number,
            'subtitle' => $in('tagline') ?: null,
            'description' => $in('who') ?: null,
            'outcomes' => array_values(array_filter(array_map('trim', preg_split('/\R/u', $in('learn'))))) ?: null,
            'language' => 'prs',
            'level' => $level->number <= 2 ? 'beginner' : ($level->number <= 4 ? 'intermediate' : 'advanced'),
            'is_free' => $free,
            'price_afn' => $free ? 0 : (int) $level->price_afn, // 0 on a paid class means "Zirak Plus only"
            'price_usd_cents' => 0,
            'certificate_type' => 'achievement',
            'instructor_name' => 'Zirak',
            'status' => CourseStatus::Published,
            'published_at' => now(),
        ]);
    }

    /** People who pressed Enroll while the level had no class: put them in it now, if they may enter. */
    private function enrolWaiting(AiLevel $level): void
    {
        if (! $level->isOpen()) {
            return;
        }
        LevelInterest::where('ai_level_id', $level->id)->with('user')->chunkById(200, function ($rows) use ($level) {
            foreach ($rows as $row) {
                if ($row->user) {
                    $this->enrollments->join($row->user, $level->course); // free, or they have Zirak Plus; others are left alone
                }
            }
        });
    }
}
