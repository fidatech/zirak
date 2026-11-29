<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Affiliate marketing, halal dropshipping and translation: added only when the slug is missing. */
return new class extends Migration
{
    private const FIELDS = [
        ['affiliate-marketing', 'افیلیت مارکتینگ', 'افیلیټ مارکیټینګ', 'Affiliate marketing', 'violet', 'link'],
        ['halal-dropshipping', 'دراپ‌شیپینگ حلال', 'حلال ډراپ‌شیپینګ', 'Halal dropshipping', 'amber', 'box'],
        ['translation', 'ترجمه', 'ژباړه', 'Translation', 'blue', 'translate'],
    ];

    public function up(): void
    {
        $sort = (int) DB::table('categories')->max('sort');
        foreach (self::FIELDS as [$slug, $prs, $ps, $en, $color, $icon]) {
            if (DB::table('categories')->where('slug', $slug)->exists()) {
                continue;
            }
            DB::table('categories')->insert([
                'slug' => $slug, 'name_prs' => $prs, 'name_ps' => $ps, 'name_en' => $en,
                'color' => $color, 'icon' => $icon, 'sort' => ++$sort, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void {}
};
