<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A student's story (text, optionally a video). Shown publicly only after an admin approves it. */
class Testimonial extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function videoEmbedUrl(): ?string
    {
        return $this->video_id ? 'https://iframe.mediadelivery.net/embed/'.config('services.bunny.library_id').'/'.$this->video_id.'?autoplay=false&preload=false' : null;
    }
}
