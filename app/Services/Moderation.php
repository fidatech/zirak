<?php

namespace App\Services;

use App\Models\User;

/**
 * Keeps class communities safe: refuses abusive words, contact details and link spam before a message is posted,
 * warns the writer, and mutes them for a day after repeated warnings. Admins can add words in Settings.
 */
class Moderation
{
    public const STRIKES_BEFORE_MUTE = 3;

    /** A short starting list; the owner adds more in Admin → Settings → Community. */
    private const WORDS = [
        'fuck', 'fucking', 'motherfucker', 'shit', 'bitch', 'asshole', 'bastard', 'whore', 'slut', 'dick', 'pussy',
        'حرامزاده', 'حرام زاده', 'پدرسگ', 'پدر سگ', 'مادرجنده', 'جنده', 'فاحشه', 'کثافت', 'بی‌ناموس', 'بی ناموس', 'کونی',
        'حرامي', 'دله', 'کوني', 'بې ناموسه', 'سپی زوی',
    ];

    /** @return 'words'|'contact'|'links'|null why the text is refused, or null when it is fine */
    public function check(string $text, User $author): ?string
    {
        $clean = $this->normalize($text);

        foreach ($this->words() as $word) {
            $w = $this->normalize($word);
            if ($w === '') {
                continue;
            }
            // Latin words must stand alone ("class" is fine); Dari and Pashto words are matched anywhere.
            $hit = preg_match('/^[a-z0-9 ]+$/', $w) ? preg_match('/(?<![a-z])'.preg_quote($w, '/').'(?![a-z])/u', $clean) : str_contains($clean, $w);
            if ($hit) {
                return 'words';
            }
        }

        // Phone numbers and email addresses: privacy, and the usual start of a scam.
        $digits = strtr($text, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        if (preg_match('/[\w.+-]+@[\w-]+\.[\w.-]+/u', $text) || preg_match('/(?:\+?\d[\s().-]?){9,}/', $digits)) {
            return 'contact';
        }

        $links = preg_match_all('~(https?://|www\.|t\.me/|wa\.me/)~i', $text);
        if ($links > 1 || ($links === 1 && $author->created_at?->gt(now()->subDay()))) {
            return 'links';
        }

        return null;
    }

    /** Records a warning. Every third one mutes the writer for 24 hours. Returns true when they were just muted. */
    public function strike(User $user): bool
    {
        $user->forceFill(['strikes' => $user->strikes + 1]);
        $muted = $user->strikes % self::STRIKES_BEFORE_MUTE === 0;
        if ($muted) {
            $user->muted_until = now()->addDay();
        }
        $user->save();

        return $muted;
    }

    /** @return list<string> */
    private function words(): array
    {
        $extra = preg_split('/[\r\n,،]+/u', (string) config('zirak.community.blocked_words')) ?: [];

        return array_values(array_filter(array_map('trim', [...self::WORDS, ...$extra])));
    }

    /** Lower case, no zero-width joiners or accents, "fuuuck" and "f.u.c.k" folded to "fuck". */
    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = strtr($text, ['ي' => 'ی', 'ك' => 'ک', "\u{200c}" => ' ', "\u{200d}" => '', '@' => 'a', '$' => 's', '0' => 'o', '1' => 'i', '3' => 'e']);
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u', '', $text);            // Arabic marks and tatweel
        $text = preg_replace('/(?<=\p{L})[.\-_*]+(?=\p{L})/u', '', $text);            // f.u.c.k
        $text = preg_replace('/(\p{L})\1{2,}/u', '$1', $text);                       // fuuuuck
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim($text);
    }
}
