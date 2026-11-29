<?php

namespace App\Support;

use App\Models\Course;

/**
 * Course material is written in the course's language, which may differ from the page language
 * (a Dari lesson read with the English menu). These attributes make it read the right way round.
 */
class ContentDir
{
    private const LANG = ['prs' => 'fa-AF', 'ps' => 'ps', 'en' => 'en'];

    public static function attrs(?Course $course): string
    {
        $language = $course?->language;
        if (! isset(self::LANG[$language])) {
            return 'dir="auto"';
        }

        return 'dir="'.(config("zirak.locales.$language.dir") ?? 'ltr').'" lang="'.self::LANG[$language].'"';
    }
}
