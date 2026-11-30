<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use App\Services\Moderation;
use App\Services\Video\BunnyStream;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/** Student stories: written (and optionally filmed) by learners, shown publicly only after an admin approves them. */
class TestimonialController extends Controller
{
    public function index(): View
    {
        seo()->index()->title(__('app.stories.title').sep().__('app.brand'))->describe(__('app.stories.seo'))
            ->breadcrumbs([[__('app.brand'), route('home')], [__('app.stories.title'), route('stories')]]);

        return view('stories.index', ['stories' => Testimonial::approved()->with(['user', 'course'])->latest('reviewed_at')->paginate(12)]);
    }

    public function create(Request $request, BunnyStream $bunny): View
    {
        return view('stories.create', [
            'mine' => Testimonial::where('user_id', $request->user()->id)->with('course')->latest()->get(),
            'courses' => $request->user()->courses()->get(),
            'video' => $bunny->configured(),
        ]);
    }

    /** Makes a place for the video on Bunny and returns a one-video upload signature (the API key stays here). */
    public function video(Request $request, BunnyStream $bunny): JsonResponse
    {
        abort_unless($bunny->configured(), 503);
        abort_if($request->user()->isMuted(), 423);
        try {
            $id = $bunny->createVideo('Story — '.$request->user()->publicName().' (#'.$request->user()->id.')');
        } catch (Throwable $e) {
            report($e);
            abort(502);
        }
        $request->session()->put('story_video', $id);

        return response()->json([...$bunny->uploadCredentials($id), 'title' => 'Student story']);
    }

    public function store(Request $request, Moderation $moderation): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'body' => ['required', 'string', 'min:30', 'max:1200'],
            'course_id' => ['nullable', Rule::in($user->courses()->pluck('courses.id')->all())],
            'video_id' => ['nullable', 'uuid'],
        ]);
        if (Testimonial::where('user_id', $user->id)->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['body' => __('app.stories.one_pending')]);
        }
        if ($why = $moderation->check($data['body'], $user)) {
            throw ValidationException::withMessages(['body' => __('app.community.refused_'.$why)]);
        }
        // Only a video this person just uploaded in this session can be attached.
        $video = ($data['video_id'] ?? null) && $data['video_id'] === $request->session()->pull('story_video') ? $data['video_id'] : null;

        Testimonial::create(['user_id' => $user->id, 'course_id' => $data['course_id'] ?? null, 'body' => trim($data['body']), 'video_id' => $video]);

        return redirect()->route('stories.create')->with('status', __('app.stories.sent'));
    }
}
