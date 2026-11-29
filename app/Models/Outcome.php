<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A learner's own answer, after a certificate, about work and income. One per learner; they can update it. */
class Outcome extends Model
{
    public const STATUSES = ['employed', 'freelance', 'business', 'studying', 'looking'];

    /** Statuses that count as "working". */
    public const WORKING = ['employed', 'freelance', 'business'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['earned' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
