<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LevelInterest extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['notified_at' => 'datetime'];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(AiLevel::class, 'ai_level_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
