<?php

namespace App\Support;

/** Afghanistan's 34 provinces: slug => [English, native (Dari/Pashto script)]. */
class Provinces
{
    public const LIST = [
        'badakhshan' => ['Badakhshan', 'بدخشان'], 'badghis' => ['Badghis', 'بادغیس'], 'baghlan' => ['Baghlan', 'بغلان'],
        'balkh' => ['Balkh', 'بلخ'], 'bamyan' => ['Bamyan', 'بامیان'], 'daykundi' => ['Daykundi', 'دایکندی'],
        'farah' => ['Farah', 'فراه'], 'faryab' => ['Faryab', 'فاریاب'], 'ghazni' => ['Ghazni', 'غزنی'],
        'ghor' => ['Ghor', 'غور'], 'helmand' => ['Helmand', 'هلمند'], 'herat' => ['Herat', 'هرات'],
        'jowzjan' => ['Jowzjan', 'جوزجان'], 'kabul' => ['Kabul', 'کابل'], 'kandahar' => ['Kandahar', 'کندهار'],
        'kapisa' => ['Kapisa', 'کاپیسا'], 'khost' => ['Khost', 'خوست'], 'kunar' => ['Kunar', 'کنر'],
        'kunduz' => ['Kunduz', 'کندز'], 'laghman' => ['Laghman', 'لغمان'], 'logar' => ['Logar', 'لوگر'],
        'nangarhar' => ['Nangarhar', 'ننگرهار'], 'nimruz' => ['Nimruz', 'نیمروز'], 'nuristan' => ['Nuristan', 'نورستان'],
        'paktia' => ['Paktia', 'پکتیا'], 'paktika' => ['Paktika', 'پکتیکا'], 'panjshir' => ['Panjshir', 'پنجشیر'],
        'parwan' => ['Parwan', 'پروان'], 'samangan' => ['Samangan', 'سمنگان'], 'sar-e-pol' => ['Sar-e Pol', 'سرپل'],
        'takhar' => ['Takhar', 'تخار'], 'uruzgan' => ['Uruzgan', 'ارزگان'], 'wardak' => ['Maidan Wardak', 'میدان وردک'],
        'zabul' => ['Zabul', 'زابل'],
        'abroad' => ['Outside Afghanistan', 'بیرون از افغانستان'],
    ];

    /** @return array<string, string> slug => name in the current language */
    public static function options(): array
    {
        $i = app()->getLocale() === 'en' ? 0 : 1;

        return array_map(fn ($names) => $names[$i], self::LIST);
    }
}
