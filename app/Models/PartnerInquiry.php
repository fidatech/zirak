<?php

namespace App\Models;

class PartnerInquiry extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }
}
