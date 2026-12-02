<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AwardController;
use App\Http\Controllers\BunnyWebhookController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\CohortController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpactController;
use App\Http\Controllers\LevelController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeachController;
use App\Http\Controllers\TelegramAuthController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\TutorController;
use App\Http\Controllers\VideoUploadController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'site'])->name('home');
Route::get('/dashboard', [HomeController::class, 'dashboard'])->middleware('auth')->name('dashboard');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/llms.txt', [SeoController::class, 'llms']);
Route::get('/courses', [CatalogController::class, 'index'])->name('catalog');
Route::get('/subjects/{category}', [CatalogController::class, 'index'])->name('catalog.category');
Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
Route::get('/verify/{code?}', [CertificateController::class, 'verify'])->name('certificates.verify');
Route::get('/impact', ImpactController::class)->name('impact');
Route::get('/stories', [TestimonialController::class, 'index'])->name('stories');
Route::get('/awards', [AwardController::class, 'index'])->name('awards');
Route::get('/partners', [PartnerController::class, 'show'])->name('partners');
Route::post('/partners', [PartnerController::class, 'store'])->middleware('throttle:5,10')->name('partners.send');
Route::get('/partners/report/{token}', [PartnerController::class, 'report'])->name('partners.report');
Route::view('/offline', 'offline')->name('offline');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login.send')->middleware('throttle:20,1');
    Route::post('/register', [AuthController::class, 'register'])->name('register.send')->middleware('throttle:10,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update')->middleware('throttle:10,1');
    Route::get('/login/telegram', [TelegramAuthController::class, 'login'])->name('login.telegram')->middleware('throttle:10,1');
    Route::get('/login/telegram/status', [TelegramAuthController::class, 'loginStatus'])->name('login.telegram.status')->middleware('throttle:60,1');
});

Route::get('/plans', [PlanController::class, 'show'])->name('plans');
// Subscribing is a button press (POST). Someone who opens this address directly is shown their subscription page.
Route::get('/plans/subscribe', fn () => redirect()->route(auth()->check() ? 'subscription' : 'plans'));
Route::get('/levels', LevelController::class)->name('levels');
Route::get('/levels/{number}', [LevelController::class, 'show'])->whereNumber('number')->name('levels.show');
Route::get('/levels/{number}/join', [LevelController::class, 'join'])->whereNumber('number')->name('levels.join');
Route::post('/levels/{number}/enroll', [LevelController::class, 'enroll'])->whereNumber('number')->middleware(['auth', 'throttle:30,10'])->name('levels.enroll');

// Lesson pages are public so anyone can watch the free previews; the controller locks the rest.
Route::get('/courses/{course}/chapters/{chapter}/{tab?}', [ChapterController::class, 'show'])
    ->scopeBindings()->where('tab', 'learn|practice|test')->name('chapters.show');

Route::middleware('auth')->group(function () {
    Route::post('/video-uploads/lessons/{lesson}', [VideoUploadController::class, 'start'])->middleware('throttle:30,1')->name('video.start');
    Route::post('/video-uploads/lessons/{lesson}/finished', [VideoUploadController::class, 'finished'])->name('video.finished');
    Route::get('/video-uploads/lessons/{lesson}', [VideoUploadController::class, 'status'])->name('video.status');
    Route::get('/become-a-teacher', [TeachController::class, 'apply'])->name('teach.apply');
    Route::post('/become-a-teacher', [TeachController::class, 'submit'])->middleware('throttle:5,60')->name('teach.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    // Class communities
    Route::get('/community', [CommunityController::class, 'index'])->name('community');
    Route::get('/community/{course}', [CommunityController::class, 'show'])->name('community.show');
    Route::get('/community/{course}/feed', [CommunityController::class, 'feed'])->name('community.feed');
    Route::post('/community/{course}', [CommunityController::class, 'store'])->name('community.store');
    Route::get('/community/file/{message}', [CommunityController::class, 'file'])->name('community.file');
    Route::post('/community/message/{message}/report', [CommunityController::class, 'report'])->middleware('throttle:20,10')->name('community.report');
    Route::delete('/community/message/{message}', [CommunityController::class, 'destroy'])->name('community.destroy');
    // Student stories
    Route::get('/stories/new', [TestimonialController::class, 'create'])->name('stories.create');
    Route::post('/stories', [TestimonialController::class, 'store'])->middleware('throttle:6,60')->name('stories.store');
    Route::post('/stories/video', [TestimonialController::class, 'video'])->middleware('throttle:4,60')->name('stories.video');
    Route::get('/join', [CohortController::class, 'show'])->name('cohort.join');
    Route::post('/join', [CohortController::class, 'join'])->middleware('throttle:10,10')->name('cohort.join.send');
    Route::post('/outcome', [CohortController::class, 'outcome'])->name('outcome.store');
    // Confirming the email address (everyone must, before using the account).
    Route::get('/email/confirm', [AuthController::class, 'showConfirm'])->name('email.confirm');
    Route::post('/email/confirm', [AuthController::class, 'confirm'])->name('email.confirm.send')->middleware('throttle:10,1');
    Route::post('/email/resend', [AuthController::class, 'resend'])->name('email.resend')->middleware('throttle:6,1');
    Route::get('/email/add', [AuthController::class, 'showAddEmail'])->name('email.add');
    Route::post('/email/add', [AuthController::class, 'addEmail'])->name('email.add.send')->middleware('throttle:6,1');

    Route::post('/plans/subscribe', [PlanController::class, 'subscribe'])->middleware('throttle:10,1')->name('plans.subscribe');
    Route::post('/courses/{course}/buy', [CourseController::class, 'purchase'])->name('courses.purchase');
    Route::post('/courses/{course}/enroll', [CourseController::class, 'enroll'])->middleware('throttle:30,10')->name('courses.enroll');
    Route::get('/courses/{course}/join', [CourseController::class, 'join'])->name('courses.join');
    Route::get('/courses/{course}/welcome', [CourseController::class, 'welcome'])->name('courses.welcome');
    Route::get('/courses/{course}/continue', [CourseController::class, 'continue'])->name('courses.continue');

    Route::scopeBindings()->group(function () {
        Route::post('/courses/{course}/chapters/{chapter}/lessons/{lesson}/complete', [ChapterController::class, 'completeLesson'])->name('lessons.complete');
        Route::post('/courses/{course}/chapters/{chapter}/practice', [ChapterController::class, 'answer'])->name('practice.answer');
        Route::post('/courses/{course}/chapters/{chapter}/test', [ChapterController::class, 'submitTest'])->name('test.submit');
    });

    Route::get('/courses/{course}/tutor', [TutorController::class, 'history'])->name('tutor.history');
    Route::post('/courses/{course}/tutor', [TutorController::class, 'ask'])->name('tutor.ask')->middleware('throttle:8,1');
    Route::post('/tutor/{message}/escalate', [TutorController::class, 'escalate'])->name('tutor.escalate');
    Route::post('/tutor/{message}/rate', [TutorController::class, 'rate'])->name('tutor.rate');

    Route::get('/my-classes', [StudentController::class, 'classes'])->name('classes');
    Route::get('/subscription', [StudentController::class, 'subscription'])->name('subscription');
    Route::get('/awards/certificate/{month}', [AwardController::class, 'certificate'])->where('month', '\d{4}-\d{2}')->name('awards.certificate');
    Route::get('/report', ReportController::class)->name('report');
    Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates.index');
    Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password')->middleware('throttle:10,1');
    Route::get('/profile/telegram', [TelegramAuthController::class, 'link'])->name('profile.telegram')->middleware('throttle:10,1');
    Route::get('/profile/telegram/status', [TelegramAuthController::class, 'linkStatus'])->name('profile.telegram.status')->middleware('throttle:60,1');
    Route::delete('/profile/telegram', [TelegramAuthController::class, 'unlink'])->name('profile.telegram.unlink');
    Route::put('/profile/telegram/reminders', [TelegramAuthController::class, 'reminders'])->name('profile.telegram.reminders');

    Route::get('/payments/return', [PaymentController::class, 'return'])->name('payments.return');
    Route::get('/payments/fake/{number}', [PaymentController::class, 'fake'])->name('payments.fake');
    Route::post('/payments/fake/{number}', [PaymentController::class, 'fakePay'])->name('payments.fake.pay');
});

Route::post('/webhooks/telegram', TelegramWebhookController::class)->name('webhooks.telegram');
Route::post('/webhooks/bunny', BunnyWebhookController::class)->name('webhooks.bunny');
Route::post('/webhooks/hesabpay', [PaymentController::class, 'hesabpayWebhook'])->name('webhooks.hesabpay');

Route::get('/teachers/{teacher}', [TeachController::class, 'show'])->whereNumber('teacher')->name('teachers.show');
