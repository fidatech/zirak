<?php

namespace App\Http\Controllers;

use App\Models\AiLevel;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /levels: the whole AI path. "?from=1..4" comes from the "Find your level" box and marks the recommended level. */
class LevelController extends Controller
{
    /** Answer in the finder → level number (by position on the path, so it still works with fewer or more levels). */
    public const FINDER = [1 => 1, 2 => 2, 3 => 3, 4 => 4];

    public function __invoke(Request $request): View
    {
        $levels = AiLevel::active()->with('course')->get();
        $from = (int) $request->query('from');
        $recommended = null;
        if (isset(self::FINDER[$from]) && $levels->isNotEmpty()) {
            $recommended = $levels->firstWhere('number', self::FINDER[$from]) ?? $levels->last();
        }

        seo()->index(! $request->has('from'))
            ->title(__('app.seo.levels_title', ['max' => n(max(1, (int) $levels->max('number')))]).sep().__('app.brand'))
            ->describe(__('app.seo.levels_desc'))
            ->breadcrumbs([[__('app.brand'), route('home')], [__('app.levels.nav'), route('levels')]])
            ->schema([
                '@type' => 'ItemList', 'name' => __('app.levels.kicker'), 'numberOfItems' => $levels->count(),
                'itemListElement' => $levels->values()->map(fn (AiLevel $l, $i) => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'url' => $l->url(),
                    'name' => __('app.levels.level_n', ['n' => $l->number]).': '.$l->text('title'), 'description' => $l->text('who'),
                ])->all(),
            ]);

        return view('levels.index', compact('levels', 'recommended'));
    }
}
