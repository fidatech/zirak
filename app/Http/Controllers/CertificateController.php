<?php

namespace App\Http\Controllers;

use App\Enums\CertificateType;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Services\ProgressService;
use App\Support\Awards;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request, ProgressService $progress): View
    {
        $user = $request->user();
        $certificates = $user->certificates()->with('course.category')->latest('issued_at')->get();
        $onPlan = $user->hasActivePlan();

        // Classes that end in a certificate the learner has not earned yet, closest first.
        $onTheWay = Enrollment::where('user_id', $user->id)->whereNotIn('course_id', $certificates->pluck('course_id'))->with('course.category')->get()
            ->filter(fn (Enrollment $e) => $e->course && $e->course->certificate_type !== CertificateType::None && ($e->source !== 'subscription' || $onPlan))
            ->map(fn (Enrollment $e) => ['course' => $e->course, 'state' => $progress->courseState($user, $e->course)])
            ->sortByDesc(fn ($row) => $row['state']['percent'])->values();

        return view('certificates.index', [
            'certificates' => $certificates,
            'onTheWay' => $onTheWay,
            'awards' => Awards::has('certificate') ? Awards::of($user) : [],
            'passMark' => $progress->passMark(),
        ]);
    }

    public function show(Request $request, Certificate $certificate): View
    {
        abort_unless($certificate->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        return view('certificates.show', ['certificate' => $certificate->load('course')]);
    }

    public function verify(Request $request, ?string $code = null): View|RedirectResponse
    {
        if (! $code && $request->filled('code')) {
            return redirect()->route('certificates.verify', strtoupper(trim($request->input('code'))));
        }

        $certificate = $code ? Certificate::with('course')->where('code', strtoupper($code))->first() : null;

        seo()->index(! $code)->title(__('app.cert.v_title').sep().__('app.brand'))->describe(__('app.seo.verify_desc'))
            ->breadcrumbs([[__('app.brand'), route('home')], [__('app.cert.v_title'), route('certificates.verify')]]);

        return view('certificates.verify', ['code' => $code, 'certificate' => $certificate]);
    }
}
