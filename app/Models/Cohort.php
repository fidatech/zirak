<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/** A sponsored group: a partner pays, learners join with one code and get the cohort's courses. */
class Cohort extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Cohort $cohort) {
            $cohort->code = strtoupper(trim($cohort->code ?: Str::random(8)));
            $cohort->report_token = $cohort->report_token ?: Str::random(48);
        });
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('joined_at');
    }

    public function isOpen(): bool
    {
        return $this->is_active && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function seatsLeft(): ?int
    {
        return $this->seats === null ? null : max(0, $this->seats - $this->users()->count());
    }

    public function reportUrl(): string
    {
        return route('partners.report', $this->report_token);
    }
}
