<?php

namespace App\Http\Controllers;

use App\Models\AiLevel;
use App\Models\LevelInterest;
use Illuminate\Http\RedirectResponse;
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

    /** One level: who it is for, what it covers, and a way to start it now or be told when it opens. */
    public function show(Request $request, int $number): View
    {
        $levels = AiLevel::active()->with('course.chapters.lessons')->get();
        $level = $levels->firstWhere('number', $number) ?? abort(404);
        $name = __('app.levels.level_n', ['n' => n($level->number)]).sep().$level->text('title');

        seo()->index()->title($name.sep().__('app.brand'))->describe(trim($level->text('who').' '.$level->text('after')))
            ->breadcrumbs([[__('app.brand'), route('home')], [__('app.levels.nav'), route('levels')], [$name, $level->url()]]);

        return view('levels.show', [
            'level' => $level,
            'levels' => $levels,
            'previous' => $levels->where('number', '<', $level->number)->last(),
            'next' => $levels->where('number', '>', $level->number)->first(),
            'waiting' => $request->user() ? $level->interests()->where('user_id', $request->user()->id)->exists() : false,
            'lessons' => $level->isOpen() ? $level->course->chapters->flatMap->lessons->take(8) : collect(),
        ]);
    }

    /** "Tell me when it opens": puts the learner on the level's waiting list (once). */
    public function notify(Request $request, int $number): RedirectResponse
    {
        $level = AiLevel::active()->where('number', $number)->firstOrFail();
        if ($level->isOpen()) {
            return redirect($level->startUrl());
        }
        LevelInterest::firstOrCreate(['ai_level_id' => $level->id, 'user_id' => $request->user()->id]);

        return redirect($level->url())->with('status', __('app.levels.notify_done', ['n' => n($level->number)]));
    }

    /** For visitors: sign up first, then come back to this level. */
    public function join(Request $request, int $number): RedirectResponse
    {
        $level = AiLevel::active()->where('number', $number)->firstOrFail();
        if (! $request->user()) {
            redirect()->setIntendedUrl($level->url());

            return redirect()->route('register');
        }

        return redirect($level->url());
    }
}
