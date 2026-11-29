<?php

namespace App\Http\Controllers;

use App\Models\Outcome;
use App\Services\CohortService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CohortController extends Controller
{
    public function show(Request $request): View
    {
        return view('cohort.join', ['code' => strtoupper((string) $request->query('code'))]);
    }

    public function join(Request $request, CohortService $cohorts): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $cohort = $cohorts->join($request->user(), $data['code']);

        return redirect()->route('dashboard')->with('status', __('app.cohort.joined', ['name' => $cohort->name]));
    }

    /** "What happened after your certificate?": the learner's own answer, used only in totals. */
    public function outcome(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Outcome::STATUSES)],
            'earned' => ['nullable', 'boolean'],
        ]);

        Outcome::updateOrCreate(['user_id' => $request->user()->id], ['status' => $data['status'], 'earned' => (bool) ($data['earned'] ?? false)]);

        return back()->with('status', __('app.outcome.thanks'));
    }
}
