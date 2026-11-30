<?php

namespace App\Http\Controllers;

use App\Models\AiLevel;
use App\Models\CommunityMessage;
use App\Models\CommunityReport;
use App\Models\Course;
use App\Models\User;
use App\Services\CommunityAssistant;
use App\Services\Moderation;
use App\Support\Badges;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One community per class: everyone enrolled in the course, its teacher and the admins.
 * No sockets or workers (shared hosting): the page asks for new messages every few seconds.
 */
class CommunityController extends Controller
{
    /** Reports from this many different learners hide a message until an admin looks at it. */
    public const REPORTS_TO_HIDE = 3;

    private function member(User $user, Course $course): bool
    {
        return $user->isAdmin() || $course->teacher_id === $user->id || $user->isEnrolledIn($course);
    }

    private function moderator(User $user, Course $course): bool
    {
        return $user->isAdmin() || $course->teacher_id === $user->id;
    }

    /** The learner's rooms: one for each class they are in. */
    /** Every class community is listed; a learner can enter only the ones of classes they are enrolled in. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $courses = Course::published()->with('category')->withCount('enrollments')->orderByDesc('is_featured')->orderBy('id')->get()
            ->merge($user->isTeacher() ? Course::where('teacher_id', $user->id)->with('category')->withCount('enrollments')->get() : [])
            ->unique('id')->values();
        $levels = AiLevel::active()->whereIn('course_id', $courses->pluck('id'))->get()->keyBy('course_id');
        [$mine, $others] = $courses->partition(fn (Course $c) => $this->member($user, $c));
        // Activity is shown only for communities the person is in.
        $last = CommunityMessage::whereIn('course_id', $mine->pluck('id'))->whereNull('hidden_at')
            ->selectRaw('course_id, COUNT(*) as total, MAX(created_at) as latest')->groupBy('course_id')->get()->keyBy('course_id');
        $byLevel = fn (Course $c) => $levels->get($c->id)?->number ?? 99;

        return view('community.index', ['mine' => $mine->sortBy($byLevel)->values(), 'others' => $others->sortBy($byLevel)->values(), 'levels' => $levels, 'last' => $last]);
    }

    public function show(Request $request, Course $course): View|RedirectResponse
    {
        $user = $request->user();
        if (! $this->member($user, $course)) {
            // Not in this class: say so and show how to enrol, instead of a bare "forbidden" page.
            return redirect()->route('community')->with('status', __('app.community.locked_hint'));
        }

        $messages = CommunityMessage::where('course_id', $course->id)->whereNull('hidden_at')->with('user')->latest('id')->take(60)->get()->reverse()->values();

        return view('community.show', [
            'course' => $course,
            'messages' => $messages,
            'moderator' => $this->moderator($user, $course),
            'members' => $course->enrollments()->count(),
        ]);
    }

    /** New messages since the last one the page has, as ready-made HTML. */
    public function feed(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->member($user, $course), 403);
        $after = (int) $request->query('after', 0);

        $messages = CommunityMessage::where('course_id', $course->id)->where('id', '>', $after)->whereNull('hidden_at')->with('user')->orderBy('id')->take(60)->get();

        return response()->json([
            'html' => $messages->map(fn ($m) => view('community._message', ['message' => $m, 'moderator' => $this->moderator($user, $course)])->render())->implode(''),
            'last' => $messages->last()->id ?? $after,
            // Messages removed since: the page takes them off the screen.
            'gone' => CommunityMessage::where('course_id', $course->id)->whereNotNull('hidden_at')->where('hidden_at', '>', now()->subMinutes(10))->pluck('id'),
        ]);
    }

    public function store(Request $request, Course $course, Moderation $moderation, CommunityAssistant $assistant): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->member($user, $course), 403);

        if ($user->isMuted()) {
            return response()->json(['message' => __('app.community.muted', ['time' => $user->muted_until->diffForHumans()])], 423);
        }
        if (RateLimiter::tooManyAttempts('chat:'.$user->id, 12)) {
            return response()->json(['message' => __('app.community.slow_down')], 429);
        }
        RateLimiter::hit('chat:'.$user->id, 60);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:1000', 'required_without:attachment'],
            'attachment' => ['nullable', 'file', 'max:4096', 'mimetypes:image/jpeg,image/png,image/webp,audio/webm,video/webm,audio/ogg,audio/mp4,audio/mpeg,audio/x-m4a,audio/aac'],
        ]);
        $body = trim((string) ($data['body'] ?? ''));

        if ($body !== '' && ($why = $moderation->check($body, $user)) && ! $this->moderator($user, $course)) {
            $muted = $moderation->strike($user);

            return response()->json([
                'message' => __('app.community.refused_'.$why).' '.($muted ? __('app.community.now_muted') : __('app.community.warning_n', ['n' => n($user->strikes % Moderation::STRIKES_BEFORE_MUTE), 'max' => n(Moderation::STRIKES_BEFORE_MUTE)])),
            ], 422);
        }

        $path = $kind = null;
        if ($file = $request->file('attachment')) {
            $kind = str_starts_with((string) $file->getMimeType(), 'image/') ? 'image' : 'audio';
            $path = $file->store('community/'.$course->id, 'local'); // private: served only to members, below
        }

        $message = CommunityMessage::create(['course_id' => $course->id, 'user_id' => $user->id, 'body' => $body ?: null, 'attachment_path' => $path, 'attachment_kind' => $kind]);

        // "@zirak how do I…": the class assistant answers in the room, from this class's lessons.
        if ($body !== '' && $assistant->mentioned($body)) {
            $assistant->answer($course, $user, $body);
        }
        Badges::sync($user);

        return response()->json(['id' => $message->id]);
    }

    /** Pictures and voice notes are private to the class. */
    public function file(Request $request, CommunityMessage $message): StreamedResponse
    {
        abort_unless($message->attachment_path && $this->member($request->user(), $message->course), 404);
        abort_if($message->hidden_at && ! $request->user()->isAdmin(), 404);

        return Storage::disk('local')->response($message->attachment_path, null, ['Cache-Control' => 'private, max-age=604800']);
    }

    /** Any member can report a message; enough reports hide it until an admin decides. */
    public function report(Request $request, CommunityMessage $message): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->member($user, $message->course), 403);
        abort_if($message->user_id === $user->id, 422);

        $first = ! $message->reports()->exists();
        CommunityReport::firstOrCreate(['community_message_id' => $message->id, 'user_id' => $user->id]);

        if (! $message->hidden_at && ! $message->is_bot) {
            // The assistant looks at a message the first time it is reported; a clear breach goes at once and counts as a warning.
            if ($first && $message->body && app(CommunityAssistant::class)->breaksRules($message->body) === true) {
                $message->hide('Removed by the assistant after a report');
                if ($message->user) {
                    app(Moderation::class)->strike($message->user);
                }
            } elseif ($message->reports()->count() >= self::REPORTS_TO_HIDE) {
                $message->hide('Reported by learners');
            }
        }

        return response()->json(['message' => __('app.community.reported')]);
    }

    /** The writer, the class teacher or an admin removes a message. */
    public function destroy(Request $request, CommunityMessage $message): JsonResponse
    {
        $user = $request->user();
        abort_unless($message->user_id === $user->id || $this->moderator($user, $message->course), 403);
        $message->hide($message->user_id === $user->id ? 'Removed by the writer' : 'Removed by a moderator');

        return response()->json(['ok' => true]);
    }
}
