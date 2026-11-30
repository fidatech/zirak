<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Services\EnrollmentService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Zirak Plus: the monthly all-access plan. */
class PlanController extends Controller
{
    public function show(Request $request, SubscriptionService $plans): View
    {
        abort_unless($plans->enabled(), 404);
        $published = Course::published();

        $price = (int) config('zirak.subscription.price_afn');
        $days = (int) config('zirak.subscription.days');
        seo()->index()->title(__('app.seo.plans_title').sep().__('app.brand'))
            ->describe(__('app.seo.plans_desc', ['price' => afn($price), 'days' => n($days)]))
            ->breadcrumbs([[__('app.brand'), route('home')], [__('app.plan.name'), route('plans')]])
            ->schema([
                '@type' => 'Product', 'name' => 'Zirak Plus', 'description' => __('app.seo.plans_desc', ['price' => afn($price), 'days' => n($days)]),
                'brand' => ['@type' => 'Brand', 'name' => 'Zirak'],
                'offers' => ['@type' => 'Offer', 'price' => $price, 'priceCurrency' => 'AFN', 'availability' => 'https://schema.org/InStock', 'url' => route('plans')],
            ])
            ->schema([
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn ($q) => [
                    '@type' => 'Question', 'name' => __('app.plan.faq'.$q.'_q'),
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => __('app.plan.faq'.$q.'_a', ['days' => n($days)])],
                ], [1, 2, 3]),
            ]);

        return view('plans.show', [
            'price' => (int) config('zirak.subscription.price_afn'),
            'days' => (int) config('zirak.subscription.days'),
            'endsAt' => $request->user()?->planEndsAt(),
            'courseCount' => (clone $published)->count(),
            'paidValue' => (int) (clone $published)->where('is_free', false)->sum('price_afn'),
            'courses' => (clone $published)->forCards()->orderByDesc('is_featured')->take(6)->get(),
        ]);
    }

    public function subscribe(Request $request, SubscriptionService $plans): RedirectResponse
    {
        // Coming from a class or level: remember it, so paying enrols them there.
        $course = $request->filled('course') ? Course::published()->where('slug', $request->input('course'))->first() : null;
        if ($course && $request->user()->hasActivePlan()) {
            app(EnrollmentService::class)->join($request->user(), $course);

            return redirect()->route('courses.welcome', $course);
        }

        return redirect()->away($plans->start($request->user(), $course));
    }
}
