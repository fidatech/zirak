<?php

namespace App\Http\Controllers;

use App\Support\Awards;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Students of the month: the public page and a winner's own printable award. */
class AwardController extends Controller
{
    public function index(): View
    {
        abort_unless(Awards::has('page'), 404);
        seo()->index()->title(__('app.awards.title').sep().__('app.brand'))->describe(__('app.awards.text'))
            ->breadcrumbs([[__('app.brand'), route('home')], [__('app.awards.title'), route('awards')]]);

        return view('awards.index', ['months' => Awards::months()]);
    }

    public function certificate(Request $request, string $month): View
    {
        abort_unless(Awards::has('certificate'), 404);
        $award = collect(Awards::of($request->user()))->first(fn ($a) => $a['month']->format('Y-m') === $month);
        abort_unless($award, 404);

        return view('awards.certificate', ['award' => $award, 'user' => $request->user()]);
    }
}
