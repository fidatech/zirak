<?php

namespace App\Http\Controllers;

use App\Models\Cohort;
use App\Models\PartnerInquiry;
use App\Services\CohortService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartnerController extends Controller
{
    public function show(): View
    {
        seo()->index()->title(__('app.partners.title').sep().__('app.brand'))->describe(__('app.partners.seo'))
            ->breadcrumbs([[__('app.brand'), route('home')], [__('app.partners.title'), route('partners')]]);

        return view('partners.show', ['stats' => app(ImpactController::class)->stats()]);
    }

    public function store(Request $request): RedirectResponse
    {
        // "website" is a trap for bots: people never see or fill it.
        if ($request->filled('website')) {
            return redirect()->route('partners')->with('partner_sent', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'organization' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        PartnerInquiry::create($data + ['locale' => app()->getLocale()]);

        return redirect()->to(route('partners').'#contact')->with('partner_sent', true);
    }

    /** A partner's private report, opened with the secret link from the admin panel. */
    public function report(Request $request, string $token, CohortService $cohorts): View|StreamedResponse
    {
        $cohort = Cohort::where('report_token', $token)->firstOrFail();
        $report = $cohorts->report($cohort);
        seo()->title($cohort->name.sep().__('app.brand'));

        if ($request->query('format') === 'csv') {
            return response()->streamDownload(function () use ($report) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // so Excel reads Dari and Pashto names
                fputcsv($out, ['Learner', 'Joined', 'Lessons completed', 'Progress %', 'Certificates']);
                foreach ($report['learners'] as $row) {
                    fputcsv($out, [$row['name'], substr((string) $row['joined'], 0, 10), $row['lessons'], $row['percent'], $row['certificates']]);
                }
                fclose($out);
            }, 'zirak-cohort-'.$cohort->code.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('partners.report', ['cohort' => $cohort->load('courses'), 'report' => $report]);
    }
}
