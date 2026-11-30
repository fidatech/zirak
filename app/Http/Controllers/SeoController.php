<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Models\AiLevel;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use App\Support\Awards;
use App\Support\Faq;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;

/** Files for search engines and AI assistants: /sitemap.xml, /robots.txt and /llms.txt. */
class SeoController extends Controller
{
    /** Paths that are private or have nothing to index. */
    private const PRIVATE = ['/admin', '/teach', '/login', '/register', '/email', '/forgot-password', '/reset-password', '/profile', '/report', '/certificates', '/payments', '/offline', '/become-a-teacher', '/join', '/partners/report', '/community', '/stories/new', '/dashboard', '/my-classes', '/subscription', '/awards/certificate', '/webhooks', '/video-uploads', '/livewire'];

    public function sitemap(): Response
    {
        $published = Course::published();
        $urls = [
            [route('home'), null, 'daily', '1.0'],
            [route('levels'), AiLevel::max('updated_at'), 'weekly', '0.9'],
            [route('catalog'), (clone $published)->max('updated_at'), 'daily', '0.9'],
        ];
        foreach (AiLevel::active()->get() as $level) {
            $urls[] = [$level->url(), $level->updated_at, 'weekly', '0.8'];
        }
        if (config('zirak.subscription.enabled')) {
            $urls[] = [route('plans'), null, 'monthly', '0.7'];
        }
        $urls[] = [route('certificates.verify'), null, 'yearly', '0.3'];
        $urls[] = [route('impact'), null, 'weekly', '0.6'];
        $urls[] = [route('stories'), null, 'weekly', '0.6'];
        if (Awards::has('page')) {
            $urls[] = [route('awards'), null, 'monthly', '0.5'];
        }
        $urls[] = [route('partners'), null, 'monthly', '0.6'];
        foreach (Category::active()->whereHas('courses', fn ($q) => $q->published())->get() as $category) {
            $urls[] = [route('catalog.category', $category), $category->updated_at, 'weekly', '0.6'];
        }
        foreach ((clone $published)->latest('published_at')->get(['id', 'slug', 'updated_at']) as $course) {
            $urls[] = [route('courses.show', $course), $course->updated_at, 'weekly', '0.8'];
        }
        $teachers = User::whereIn('id', (clone $published)->whereNotNull('teacher_id')->select('teacher_id'))->get(['id', 'updated_at']);
        foreach ($teachers as $teacher) {
            $urls[] = [route('teachers.show', $teacher), $teacher->updated_at, 'monthly', '0.4'];
        }

        $default = config('zirak.default_locale');
        $tags = ['prs' => 'fa-AF', 'ps' => 'ps-AF', 'en' => 'en'];
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        foreach ($urls as [$url, $modified, $freq, $priority]) {
            $xml .= '  <url><loc>'.e($url).'</loc>';
            if ($modified) {
                $xml .= '<lastmod>'.Carbon::parse($modified)->toDateString().'</lastmod>';
            }
            $xml .= '<changefreq>'.$freq.'</changefreq><priority>'.$priority.'</priority>';
            foreach (array_keys(config('zirak.locales')) as $locale) {
                $xml .= '<xhtml:link rel="alternate" hreflang="'.($tags[$locale] ?? $locale).'" href="'.e($locale === $default ? $url : $url.'?lang='.$locale).'"/>';
            }
            $xml .= '<xhtml:link rel="alternate" hreflang="x-default" href="'.e($url).'"/></url>'."\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function robots(): Response
    {
        $lines = ['# Zirak — zirak.af. Search engines and AI assistants are welcome on the public pages.', 'User-agent: *', 'Allow: /'];
        foreach (self::PRIVATE as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = '';
        // Named so their owners can see they are allowed (answers in ChatGPT, Claude, Gemini, Perplexity, Copilot…).
        foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-User', 'Claude-SearchBot', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'Bingbot', 'CCBot', 'meta-externalagent'] as $bot) {
            $lines[] = 'User-agent: '.$bot;
        }
        $lines[] = 'Allow: /';
        foreach (self::PRIVATE as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    /** A plain-language summary for AI assistants (llmstxt.org format), always in English with the local names. */
    public function llms(): Response
    {
        $previous = App::getLocale();
        App::setLocale('en');
        try {
            $plan = config('zirak.subscription.enabled');
            $out = ['# Zirak (زیرک)', '',
                '> Zirak (zirak.af) is an online institute for Afghanistan that teaches artificial intelligence and modern digital skills in Dari, Pashto and English. AI classes run from Level 1 (complete beginners) upward; every course has short video lessons, practice, tests, an AI tutor and a verifiable certificate. It is built for phones and slow mobile internet.',
                '',
                '## Key facts',
                '- Languages: Dari (fa-AF), Pashto (ps) and English. Add `?lang=prs`, `?lang=ps` or `?lang=en` to any page.',
                '- Format: Learn (short videos) → Practice (questions with explanations) → Test → Certificate. Pass mark: '.config('zirak.pass_mark').'%.',
                '- Prices are in Afghan Afghani (AFN). Some courses are free; every course has free preview lessons. Payment is by HesabPay and is never charged automatically.',
            ];
            if ($plan) {
                $out[] = '- Zirak Plus: every course for '.number_format((int) config('zirak.subscription.price_afn')).' AFN per '.config('zirak.subscription.days').' days ('.route('plans').').';
            }
            $out[] = '- Certificates are professional (non-degree) and can be checked by code at '.route('certificates.verify').'.';
            $out[] = '- Independent teachers can publish courses after review ('.route('home').'#teach).';
            $out[] = '';
            $out[] = '## AI classes by level';
            foreach (AiLevel::active()->get() as $level) {
                $out[] = '- [Level '.$level->number.': '.$level->text('title').']('.$level->url().'): '.$level->text('who').' '.$level->text('after');
            }
            $out[] = '';
            $out[] = '## Courses';
            $courses = Course::where('status', CourseStatus::Published)->with(['category', 'teacher'])->latest('published_at')->take(200)->get();
            foreach ($courses as $course) {
                $by = $course->teacher?->publicName() ?: ($course->instructor_name ?: 'Zirak');
                $out[] = '- ['.$course->title.']('.route('courses.show', $course).'): '.trim(($course->category->name_en ?: $course->category->name()).', '.$course->level->label().', '.$course->languageLabel().', '
                    .($course->is_free ? 'free' : number_format((int) $course->price_afn).' AFN').', by '.$by.'. '.(string) $course->subtitle);
            }
            if ($courses->isEmpty()) {
                $out[] = '- New courses are being added. See '.route('catalog').'.';
            }
            $out[] = '';
            $out[] = '## Pages';
            $out[] = '- [AI classes by level]('.route('levels').')';
            $out[] = '- [All courses]('.route('catalog').')';
            if ($plan) {
                $out[] = '- [Zirak Plus]('.route('plans').')';
            }
            $out[] = '- [Verify a certificate]('.route('certificates.verify').')';
            $out[] = '- [Sitemap]('.url('/sitemap.xml').')';
            $out[] = '';
            $out[] = '## Questions and answers';
            foreach (Faq::items() as $item) {
                $out[] = '### '.$item['q'];
                $out[] = $item['a'];
                $out[] = '';
            }
        } finally {
            App::setLocale($previous);
        }

        return response(implode("\n", $out), 200, ['Content-Type' => 'text/markdown; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
