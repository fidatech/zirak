<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Zirak's main path is AI; these fields sit beside it. Adds the ones that are missing
 * (matched by slug) so they show as "coming soon" until their first course is published.
 */
return new class extends Migration
{
    private const FIELDS = [
        ['cyber-security', 'امنیت سایبری', 'سایبري امنیت', 'Cyber security', 'indigo', 'shield'],
        ['ethical-hacking', 'هک اخلاقی', 'اخلاقي هک', 'Ethical hacking', 'green', 'terminal'],
        ['networking', 'شبکه', 'شبکه', 'Networking', 'blue', 'network'],
        ['web-development', 'برنامه‌نویسی ویب', 'ویب پروګرامینګ', 'Web development', 'blue', 'code'],
        ['app-development', 'ساخت اپلیکیشن', 'اپلیکیشن جوړول', 'App development', 'violet', 'phone'],
        ['digital-marketing', 'بازاریابی دیجیتال', 'ډیجیټل بازارموندنه', 'Digital marketing', 'amber', 'megaphone'],
        ['graphic-design', 'دیزاین گرافیک', 'ګرافیک ډیزاین', 'Graphic design', 'orange', 'palette'],
        ['motion-design', 'موشن دیزاین', 'موشن ډیزاین', 'Motion design', 'pink', 'motion'],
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

    public function down(): void
    {
        // Kept: courses may already belong to these fields.
    }
};
