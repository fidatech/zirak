<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * What search engines and AI assistants read about the current page: description, canonical address,
 * language versions, sharing card and structured data (JSON-LD). One instance per request; controllers fill it,
 * the layout prints it. Pages are "noindex" unless a controller says index().
 */
class Seo
{
    public ?string $title = null;

    public ?string $description = null;

    public ?string $image = null;

    public string $type = 'website';

    public bool $index = false;

    /** Query keys that are part of the page's address (e.g. "page"). */
    public array $keep = [];

    /** @var list<array<string, mixed>> */
    public array $schemas = [];

    public function index(bool $index = true): static
    {
        $this->index = $index;

        return $this;
    }

    public function title(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function describe(?string $text): static
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
        $this->description = $text === '' ? null : Str::limit($text, 180, '…');

        return $this;
    }

    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /** @param  array<string, mixed>  $schema */
    public function schema(array $schema): static
    {
        $this->schemas[] = ['@context' => 'https://schema.org'] + $schema;

        return $this;
    }

    /** @param  list<array{0:string,1:string}>  $items  [name, url] from the home page down */
    public function breadcrumbs(array $items): static
    {
        return $this->schema([
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($item, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1],
            ], $items, array_keys($items)),
        ]);
    }

    /** This page's address in one language: the default language has the clean address, others add ?lang=. */
    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $query = array_filter(request()->only($this->keep), fn ($v) => $v !== null && $v !== '' && (string) $v !== '1');
        if ($locale !== config('zirak.default_locale')) {
            $query['lang'] = $locale;
        }

        return url()->current().($query ? '?'.http_build_query($query) : '');
    }

    /** @return array<string, string> hreflang => url */
    public function alternates(): array
    {
        $tags = ['prs' => 'fa-AF', 'ps' => 'ps-AF', 'en' => 'en'];
        $out = [];
        foreach (array_keys(config('zirak.locales')) as $locale) {
            $out[$tags[$locale] ?? $locale] = $this->url($locale);
        }
        $out['x-default'] = $this->url(config('zirak.default_locale'));

        return $out;
    }

    public function imageUrl(): string
    {
        return $this->image ?? url('/og/zirak.png');
    }

    public static function organization(): array
    {
        $telegram = config('services.telegram.bot_username') ? 'https://t.me/'.config('services.telegram.bot_username') : null;

        return array_filter([
            '@type' => 'EducationalOrganization',
            '@id' => url('/').'#organization',
            'name' => 'Zirak',
            'alternateName' => ['زیرک', 'Zirak AI Institute'],
            'url' => url('/'),
            'logo' => url('/icons/icon-512.png'),
            'description' => __('app.seo.org'),
            'areaServed' => ['@type' => 'Country', 'name' => 'Afghanistan'],
            'knowsLanguage' => ['fa-AF', 'ps', 'en'],
            'sameAs' => $telegram ? [$telegram] : null,
        ]);
    }
}
