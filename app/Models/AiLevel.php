<?php

namespace App\Models;

use App\Enums\CourseStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** One step of the Zirak AI path (Level 1 → 5), described in Dari, Pashto and English. */
class AiLevel extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['content' => 'array', 'is_active' => 'boolean'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('number');
    }

    /** The active levels for menus and the footer: one query per request, however many places show them. */
    public static function forMenu(): Collection
    {
        $request = request();
        if (! $request->attributes->has('zirak.levels')) {
            $request->attributes->set('zirak.levels', static::active()->with('course:id,slug,status,is_free,price_afn')->get());
        }

        return $request->attributes->get('zirak.levels');
    }

    /** Text in the current language, falling back to Dari, then English. */
    public function text(string $field): string
    {
        $content = $this->content ?? [];
        foreach ([app()->getLocale(), 'prs', 'en'] as $locale) {
            if (filled($value = $content[$locale][$field] ?? null)) {
                return trim((string) $value);
            }
        }

        return '';
    }

    /** @return list<string> */
    public function learnList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $this->text('learn')))));
    }

    /** "Free", a price, or null when there is nothing to show yet. Uses the linked course when there is one. */
    public function priceLabel(): ?string
    {
        if ($this->course && $this->course->status === CourseStatus::Published) {
            return $this->course->is_free ? __('app.levels.free') : $this->course->priceLabel();
        }

        return match (true) {
            $this->price_afn === null => null,
            $this->price_afn === 0 => __('app.levels.free'),
            default => afn($this->price_afn),
        };
    }

    public function interests(): HasMany
    {
        return $this->hasMany(LevelInterest::class);
    }

    /** Open = its course is published, so people can start learning now. */
    public function isOpen(): bool
    {
        return $this->course !== null && $this->course->status === CourseStatus::Published;
    }

    /** Is this person in the level? Open level: they can open its class. Closed level: they asked to be told when it opens. */
    public function joinedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->isOpen() ? in_array($this->course_id, $user->openCourseIds(), true) : in_array($this->id, $user->levelIds(), true);
    }

    /** The level's own page: what it covers, and how to start or wait for it. */
    public function url(): string
    {
        return route('levels.show', $this->number);
    }

    /** For someone already in the level: straight to the lesson where they stopped. */
    public function continueUrl(): string
    {
        return $this->isOpen() ? route('courses.continue', $this->course) : $this->url();
    }

    /** Where "Start" goes: straight to the course when the level is open, otherwise the level's page. */
    public function startUrl(): string
    {
        return $this->isOpen() ? route('courses.show', $this->course) : $this->url();
    }
}
