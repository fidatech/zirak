# CLAUDE.md — Zirak LMS

Online AI & skills institute for Afghan learners in **Dari (`prs`)**, **Pashto (`ps`)** and **English (`en`)**. Most users are on cheap Android phones with slow, expensive mobile data. Production hosting is **cPanel** (Apache, PHP 8.3+, MySQL, cron) — no Node, Redis or long-running workers on the server.

## Stack
- Laravel 13 (PHP 8.3+), Blade views + Tailwind CSS 4 + Alpine.js, built with Vite. **Built assets in `public/build` are committed** (cPanel has no Node).
- Filament 5 admin panel at `/admin` (`app/Filament`). Only users with role `admin` can enter.
- Teacher area: second Filament panel at `/teach` (`app/Filament/Teach`, `TeachPanelProvider`), role `instructor`, no login page of its own (teachers use the site's email/Telegram login). **Every teacher resource must scope its query to `teacher_id = auth()->id()`** (chapters via `whereHas('course')`); the teacher chapter form has no course picker, the lesson form can't set `video_id`, prices lock after publishing. Teachers create drafts → "Send for review" (`review`) → admin approves (`published`) or requests changes (back to `draft` with `review_note`). `TeacherService` handles applications (`/become-a-teacher`) and review; `TeacherEarnings` fixes `teacher_share`/`teacher_amount` on the order inside `markPaid` (default `config('zirak.teacher_share')`, refunded orders stop counting) and computes balances minus `teacher_payouts`. Public teacher page `/teachers/{id}` shows `publicName()` only. The teacher area follows the teacher's language (`SetLocale` is a persistent panel middleware; `?lang=` and the user menu switch it): all labels go through `__('teach.*')` (`lang/{prs,ps,en}/teach.php`, same keys), including the course/chapter/lesson/question editors shared with admin (admin itself runs in English). Filament's own strings: Dari and Pashto fall back to Filament's Persian (`fa`) via the translator chain in `AppServiceProvider`; Pashto overrides for the most visible ones live in `lang/vendor/filament*/ps`. Panels use the local Vazirmatn font and `LocalAvatarProvider` (no outside requests).
- Database queue; **file** cache and sessions in production (the deploy sets `CACHE_STORE=file`, `SESSION_DRIVER=file`: database round-trips are slow on shared hosting). Cron runs `schedule:run` and `queue:work --stop-when-empty`.
- Speed: `public/.htaccess` compresses text and caches hashed assets for a year; both Filament panels use `->spa()`; dashboard widgets set `$pollingInterval = null` (the default polls every 5 s); `ProgressService::chapterStates()` loads a whole course in 5 queries — never loop `chapterState()` per chapter.
- SEO / AI answers: `seo()` (`App\Support\Seo`, one per request) is filled in controllers and printed in the layout head (description, canonical, hreflang for `?lang=`, Open Graph, JSON-LD). Pages are **noindex unless the controller calls `seo()->index()`**. `SeoController` serves `/sitemap.xml`, `/robots.txt` and `/llms.txt`; `App\Support\Faq` feeds the home FAQ, its FAQPage data and llms.txt. New public pages need `seo()->index()->title()->describe()` and a sitemap entry.
- Payments: `App\Services\Payments` — `CheckoutService` picks `HesabPayGateway` (sandbox/live) or `FakeGateway` (local only; refused in production).
- Login: **email + password for everyone** (`AuthController`; admins at `/admin/login`). A 6-digit code emailed by `EmailCodeService` (hashed in `email_codes`, 15 min, 5 tries) confirms the address; `EnsureEmailConfirmed` (web group + teacher panel) sends anyone unconfirmed to `/email/confirm`, or `/email/add` when the account has no email (made with Telegram). Admins are exempt (created by the owner). Password reset uses Laravel's broker with `ResetPasswordLink`. Emails use `resources/views/mail/message.blade.php`, are sent immediately (not queued) in `User::preferredLocale()`. Mail transport: `.env` (`sendmail` on the server, set by the deploy) or Admin → Settings → Email (SMTP, with a test button).
- SMS: `App\Services\Sms\SmsSender` (only `LogSmsSender`; no longer used for login).
- Settings: `App\Services\Settings` + Admin → Settings (`app/Filament/Pages/Settings.php`). HesabPay mode/key, Bunny library ID, AI tutor options/key and Telegram keys are saved encrypted (APP_KEY) in `settings` and applied over `config()` at boot (`AppServiceProvider`). Code keeps reading `config()`; add new admin-editable keys to `Settings::FIELDS`. Secrets are never sent back to the browser.
- Video: Bunny Stream embeds by `lessons.video_id` + `BUNNY_LIBRARY_ID`. Teachers/admins upload from the lesson list ("Video" action → `resources/views/filament/video-upload.blade.php` + `resources/js/video-upload.js`, tus-js-client, loaded only in the panels): `VideoUploadController` creates the Bunny video and returns a 24 h TUS signature (the library API key stays on the server); the new upload lives in `video_pending_id` and only replaces `video_id` once Bunny reports it finished (`BunnyStream::refresh`, from the signed `/webhooks/bunny` — HMAC-SHA256 of the raw body with the read-only key — or `zirak:video-sync` every 5 minutes). Students never see a half-processed video.
- AI tutor: `App\Services\Tutor` — `TutorService` + `CourseContext` (keyword-ranked lesson text, no vector DB) + `AnthropicTutorClient` (Claude Messages API) or `FakeTutorClient` (off in production). Messages in `tutor_messages` (roles student | ai | teacher); escalated questions are answered in Admin → Student questions.
- Offline / low data: `public/sw.js` + `resources/js/app.js`. Enrolled students save a chapter (its course page, lesson pages and practice page, plus the current CSS/JS) into the `zirak-offline` CacheStorage; practice answers and lesson completions made offline are queued in localStorage and POSTed when back online (the server still checks them; never send correct answers to the browser early). Tests always need the internet. Logout clears everything (`Clear-Site-Data` + JS). `data_saver()` (profile setting or `Save-Data: on`) turns videos into tap-to-load. Bump `CACHE` in `sw.js` when its logic changes.
- Telegram: `App\Services\Telegram` — `TelegramClient` (Bot API), `TelegramAuthService` (deep-link login/link: one-time token kept in the browser session, confirmed with inline buttons by the same Telegram user), `TelegramBot` (webhook updates; `/webhooks/telegram` requires the `X-Telegram-Bot-Api-Secret-Token` header). Commands: `zirak:telegram-setup`, `zirak:telegram-reminders` (scheduled daily 15:30 Kabul).

The roadmap in `docs/roadmap` mentions Inertia/React; we chose Blade + Alpine instead because it needs no build step or Node on cPanel and stays light on slow phones.

## Domain model
`Category` → `Course` (price_afn, price_usd_cents, is_free, language, level, status, certificate_type) → `Chapter` → `Lesson` (Learn) and `Question` (kind `practice` | `test`).
Progress: `Enrollment`, `LessonCompletion`, `PracticeAnswer`, `TestAttempt`. Commerce: `Order`, `Coupon`, `GatewayEvent`. `Certificate` (code `ZRK-YY-XXXXXX`, public `/verify/{code}`).
`ProgressService` computes chapter/course state (Learn → Practice → Test; test unlocks after lessons + practice; pass mark `config('zirak.pass_mark')`). `CertificateIssuer` issues once the course is complete.

## Rules
1. **Mobile first, RTL first.** Use logical Tailwind classes (`ms-/me-/ps-/pe-/start-/end-`), never `ml-/mr-/left-/right-` for direction-dependent spacing. Check every page in `?lang=prs`, `?lang=ps` and `?lang=en`. Page sections use the `wrap` class for width and side spacing (header and footer included) and `section-y` for vertical spacing on public pages; do not set `max-w-*`/`px-*` on a page container (narrow forms and centred text blocks may keep their own `max-w-*`).
2. **All UI text through `__('app.*')`** in `lang/{prs,ps,en}/app.php`; the three files must keep the same keys. Show numbers with `n()`, percentages with `pct()`, AFN with `afn()`.
3. **Low data:** no autoplay, no heavy JS libraries, keep `public/build` small.
4. **Money** is integers (AFN, or US cents). Access is granted only by `EnrollmentService::markPaid()` from a **verified** webhook, the demo gateway, a 100% coupon, or an admin "mark paid" — never from the browser return URL.
5. **Webhooks** are stored in `gateway_events`; processing must stay idempotent (`markPaid` locks the order row).
6. **Privacy:** emails and phone numbers are never shown to other students or instructors; nicknames allowed (`User::publicName()`).
7. Practice answers return the correct option only **after** the student answers. The tutor must not hand out test answers, and course material goes into the prompt as reference data inside `<course_material>`.
8. Any new student-facing feature needs a feature test. Run `php artisan test` and `vendor/bin/pint` before committing. Rebuild assets with `npm run build` when views or CSS change, and commit `public/build`.
9. In Dari/Pashto never put a middle dot `·` next to numbers (it reads as Persian zero `۰`): use `sep()` between items.

## Commands
```
php artisan migrate --seed              # local demo data
php artisan zirak:admin email --password=...
php artisan test
vendor/bin/pint
npm run build
```
