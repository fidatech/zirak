<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Four more fields beside AI, chosen to lead to work: added only when the slug is missing. */
return new class extends Migration
{
    private const FIELDS = [
        ['freelancing', 'فریلانسینگ و کار آنلاین', 'فریلانسینګ او آنلاین کار', 'Freelancing & online work', 'teal', 'briefcase'],
        ['english', 'انگلیسی برای کار', 'انګلیسي د کار لپاره', 'English for work', 'red', 'language'],
        ['computer-skills', 'کمپیوتر و آفیس', 'کمپیوټر او آفیس', 'Computer & office skills', 'indigo', 'monitor'],
        ['data-analysis', 'تحلیل دیتا', 'د ډیټا تحلیل', 'Data analysis', 'green', 'chart'],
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
