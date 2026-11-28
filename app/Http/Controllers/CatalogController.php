<?php

namespace App\Http\Controllers;

use App\Enums\CourseLevel;
use App\Models\Category;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request, ?Category $category = null): View
    {
        abort_if($category && ! $category->is_active, 404);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'array'],
            'level.*' => ['string'],
            'language' => ['nullable', 'array'],
            'language.*' => ['string'],
            'price' => ['nullable', 'in:free,paid'],
            'sort' => ['nullable', 'in:newest,popular,price_asc,price_desc'],
        ]);

        $courses = Course::published()->forCards()
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('subtitle', 'like', "%{$term}%")))
            ->when($filters['level'] ?? null, fn ($q, $levels) => $q->whereIn('level', $levels))
            ->when($filters['language'] ?? null, fn ($q, $langs) => $q->whereIn('language', $langs))
            ->when(($filters['price'] ?? null) === 'free', fn ($q) => $q->where('is_free', true))
            ->when(($filters['price'] ?? null) === 'paid', fn ($q) => $q->where('is_free', false))
            ->when(($filters['sort'] ?? null) === 'popular', fn ($q) => $q->orderByDesc('enrollments_count'))
            ->when(($filters['sort'] ?? null) === 'price_asc', fn ($q) => $q->orderBy('is_free', 'desc')->orderBy('price_afn'))
            ->when(($filters['sort'] ?? null) === 'price_desc', fn ($q) => $q->orderByDesc('price_afn'))
            ->when(empty($filters['sort']) || $filters['sort'] === 'newest', fn ($q) => $q->orderByDesc('is_featured')->latest('published_at'))
            ->paginate(12)->withQueryString();

        // Active filters as removable chips: each chip's link is this page without that one value.
        $base = $category ? route('catalog.category', $category) : route('catalog');
        $query = $request->only(['q', 'level', 'language', 'price', 'sort']);
        $without = function (string $key, ?string $value = null) use ($base, $query) {
            $next = $query;
            if ($value === null) {
                unset($next[$key]);
            } else {
                $next[$key] = array_values(array_diff((array) ($next[$key] ?? []), [$value]));
            }

            return $base.(($q = http_build_query(array_filter($next, fn ($v) => $v !== null && $v !== '' && $v !== []))) ? '?'.$q : '');
        };
        $levels = CourseLevel::options();
        $chips = [];
        if (filled($filters['q'] ?? null)) {
            $chips[] = ['“'.$filters['q'].'”', $without('q')];
        }
        foreach ($filters['level'] ?? [] as $v) {
            isset($levels[$v]) && $chips[] = [$levels[$v], $without('level', $v)];
        }
        foreach ($filters['language'] ?? [] as $v) {
            in_array($v, ['prs', 'ps', 'en'], true) && $chips[] = [__('app.lang.'.$v), $without('language', $v)];
        }
        if (filled($filters['price'] ?? null)) {
            $chips[] = [__('app.'.$filters['price']), $without('price')];
        }
        if ($category) {
            $chips[] = [$category->name(), route('catalog', array_filter($query, fn ($v) => $v !== null && $v !== '' && $v !== []))];
        }

        return view('catalog.index', [
            'chips' => $chips,
            'planOn' => (bool) config('zirak.subscription.enabled'),
            'category' => $category,
            'categories' => Category::active()->withCount(['courses' => fn ($q) => $q->published()])->get(),
            'courses' => $courses,
            'levels' => $levels,
            'filters' => $filters,
        ]);
    }
}
