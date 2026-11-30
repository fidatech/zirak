<?php

namespace App\Filament\Pages;

use App\Services\Settings as SettingsService;
use App\Services\Telegram\TelegramClient;
use App\Services\Tutor\AnthropicTutorClient;
use App\Support\Awards;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use UnitEnum;

/** Admin → Settings: payment, video, AI tutor and Telegram keys, stored encrypted in the database. */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Settings';

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 100;

    public ?array $data = [];

    private function settings(): SettingsService
    {
        return app(SettingsService::class);
    }

    public function mount(): void
    {
        $s = $this->settings();
        $this->form->fill([
            'hesabpay_driver' => $s->get('hesabpay_driver'),
            'bunny_library_id' => $s->get('bunny_library_id'),
            'bunny_api_key' => null,
            'bunny_read_only_key' => null,
            'tutor_enabled' => (bool) $s->get('tutor_enabled'),
            'tutor_driver' => $s->get('tutor_driver'),
            'tutor_model' => $s->get('tutor_model'),
            'tutor_daily_limit' => $s->get('tutor_daily_limit'),
            'telegram_bot_username' => $s->get('telegram_bot_username'),
            'plan_enabled' => (bool) $s->get('plan_enabled'),
            'plan_price_afn' => $s->get('plan_price_afn'),
            'plan_teacher_share' => $s->get('plan_teacher_share'),
            'teacher_share' => $s->get('teacher_share'),
            'default_locale' => $s->get('default_locale'),
            'community_blocked_words' => $s->get('community_blocked_words'),
            'awards_options' => Awards::options(),
            'mail_mailer' => $s->get('mail_mailer'),
            'mail_from_address' => $s->get('mail_from_address'),
            'mail_from_name' => $s->get('mail_from_name'),
            'mail_host' => $s->get('mail_host'),
            'mail_port' => $s->get('mail_port'),
            'mail_username' => $s->get('mail_username'),
            'mail_password' => null,
            'mail_test_to' => $this->data['mail_test_to'] ?? auth()->user()?->email,
            // Secrets are never sent back to the browser.
            'hesabpay_api_key' => null,
            'anthropic_api_key' => null,
            'telegram_bot_token' => null,
        ]);
    }

    private function secret(string $key, string $label): TextInput
    {
        $hint = $this->settings()->hint($key);

        return TextInput::make($key)->label($label)->password()->revealable()->autocomplete('new-password')
            ->placeholder($hint ? "Saved ({$hint}). Leave empty to keep it." : 'Not set')
            ->helperText($this->settings()->isSaved($key) ? 'Saved here in admin (encrypted).' : ($hint ? 'Coming from the server .env file.' : null));
    }

    public function form(Schema $schema): Schema
    {
        $production = app()->environment('production');

        return $schema->statePath('data')->components([
            Section::make('Payments (HesabPay)')
                ->description('Use "sandbox" with test keys first. Switch to "live" only when HesabPay gives you live keys.')
                ->schema([
                    Select::make('hesabpay_driver')->label('Mode')->required()->native(false)
                        ->options(array_filter([
                            'fake' => $production ? null : 'Demo checkout (local testing only)',
                            'sandbox' => 'Sandbox (test payments)',
                            'live' => 'Live (real money)',
                        ])),
                    $this->secret('hesabpay_api_key', 'HesabPay API key'),
                ]),
            Section::make('Zirak Plus (monthly plan)')
                ->description('One price opens every course for '.config('zirak.subscription.days').' days. Students pay again to add more time; HesabPay has no automatic charging.')
                ->schema([
                    Toggle::make('plan_enabled')->label('Sell Zirak Plus'),
                    TextInput::make('plan_price_afn')->label('Price per period (AFN)')->numeric()->integer()->minValue(10)->maxValue(1_000_000)->required()->suffix('AFN'),
                    TextInput::make('plan_teacher_share')->label('Teachers\' share of plan money (%)')->numeric()->integer()->minValue(0)->maxValue(100)->required()->suffix('%')
                        ->helperText('Split each month between teachers by lessons that subscribers completed in their courses.'),
                ]),
            Section::make('Community')
                ->description('Each class has a community. Messages with blocked words, phone numbers, emails or link spam are refused and the writer is warned; three warnings mute them for a day.')
                ->schema([
                    Textarea::make('community_blocked_words')->label('Extra blocked words')->rows(4)
                        ->helperText('One word or phrase per line, in any language. These are added to the built-in list.'),
                ]),
            Section::make('Monthly awards')
                ->description('On the 1st of each month the three students who completed the most lessons in the month before (at least five) become students of the month and get an award badge. Choose what else they receive: one, several or none.')
                ->schema([
                    CheckboxList::make('awards_options')->label('Each winner receives')->options([
                        'plus' => 'A free period of Zirak Plus',
                        'certificate' => 'A printable award certificate',
                        'page' => 'Their name on the public "Students of the month" page',
                        'email' => 'A congratulation email',
                    ])->descriptions([
                        'plus' => 'The same number of days as one paid period, added after any time they already have. Only when Zirak Plus is on.',
                        'certificate' => 'Appears on the winner\'s Certificates page, ready to print or save as PDF.',
                        'page' => 'zirak.af/awards shows each winner\'s public name only (never email or phone). With this off, the page is hidden.',
                        'email' => 'Sent once, in the winner\'s own language.',
                    ]),
                ]),
            Section::make('Language')
                ->description('The language a new visitor sees first. Anyone can switch language from the menu, and their choice is remembered.')
                ->schema([
                    Select::make('default_locale')->label('Default language')->required()->selectablePlaceholder(false)
                        ->options(collect(config('zirak.locales'))->map(fn ($l, $code) => ['prs' => 'Dari', 'ps' => 'Pashto', 'en' => 'English'][$code] ?? $code)->all())
                        ->helperText('Also the language search engines treat as the main version of each page.'),
                ]),
            Section::make('Teacher pay')
                ->description('What a teacher keeps when a student buys one of their courses. The rest stays with Zirak.')
                ->schema([
                    TextInput::make('teacher_share')->label('Teachers\' share of a course sale (%)')->numeric()->integer()->minValue(0)->maxValue(100)->required()->suffix('%')
                        ->helperText('Used for new sales only; past sales keep the share they were sold with. One course can have its own share: Courses → edit → Teacher share.'),
                ]),
            Section::make('Videos (Bunny Stream)')
                ->schema([
                    TextInput::make('bunny_library_id')->label('Video library ID')->maxLength(40)
                        ->helperText('Bunny → Stream → your library → API.'),
                    $this->secret('bunny_api_key', 'Library API key (for teacher video uploads)'),
                    $this->secret('bunny_read_only_key', 'Library read-only API key (checks Bunny\'s webhook)'),
                    Placeholder::make('bunny_webhook')->label('Webhook URL to paste in Bunny → Stream → library → Webhook')
                        ->content(fn () => url('/webhooks/bunny')),
                ]),
            Section::make('AI tutor')
                ->schema([
                    Toggle::make('tutor_enabled')->label('AI tutor is on'),
                    Select::make('tutor_driver')->label('Answers come from')->required()->native(false)
                        ->options(array_filter([
                            'anthropic' => 'Claude (Anthropic API)',
                            'fake' => $production ? null : 'Sample answers (local testing only)',
                        ])),
                    $this->secret('anthropic_api_key', 'Anthropic API key'),
                    TextInput::make('tutor_model')->label('Model')->required()->maxLength(60),
                    TextInput::make('tutor_daily_limit')->label('Questions per student per day')->numeric()->integer()->minValue(1)->maxValue(500)->required(),
                    Actions::make([
                        Action::make('testTutor')->label('Save and send a test question')->color('gray')
                            ->action(fn () => $this->testTutor()),
                    ]),
                ]),
            Section::make('Email')
                ->description('Sign-up codes and password links are sent by email. "This server" works on cPanel without a mailbox password; choose SMTP to send through a mailbox or an email service.')
                ->columns(2)
                ->schema([
                    Select::make('mail_mailer')->label('Send email with')->required()->native(false)
                        ->options(array_filter(['sendmail' => 'This server (sendmail)', 'smtp' => 'SMTP mailbox or service', 'log' => $production ? null : 'Log file (local testing only)', 'array' => $production ? null : 'Nowhere (automated tests)'])),
                    TextInput::make('mail_from_address')->label('From address')->email()->required()->maxLength(190)->helperText('Use an address at your own domain, e.g. no-reply@zirak.af.'),
                    TextInput::make('mail_from_name')->label('From name')->required()->maxLength(60),
                    TextInput::make('mail_host')->label('SMTP host')->maxLength(190),
                    TextInput::make('mail_port')->label('SMTP port')->numeric()->integer()->minValue(1)->maxValue(65535)->helperText('Usually 465 or 587.'),
                    TextInput::make('mail_username')->label('SMTP username')->maxLength(190),
                    $this->secret('mail_password', 'SMTP password'),
                    TextInput::make('mail_test_to')->label('Send the test to')->email()->maxLength(190)->columnSpanFull()
                        ->helperText('An inbox you can open, for example your Gmail. An address at your own domain only works if that mailbox exists in cPanel → Email Accounts.'),
                    Actions::make([
                        Action::make('testEmail')->label('Save and send a test email')->color('gray')
                            ->action(fn () => $this->testEmail()),
                    ])->columnSpanFull(),
                ]),
            Section::make('Telegram')
                ->description('Create a bot with @BotFather, paste its token, then press "Save and connect bot".')
                ->schema([
                    $this->secret('telegram_bot_token', 'Bot token'),
                    TextInput::make('telegram_bot_username')->label('Bot username')->prefix('@')->disabled()->dehydrated(false)
                        ->helperText('Filled in automatically when you connect the bot.'),
                    Actions::make([
                        Action::make('connectTelegram')->label('Save and connect bot')->color('gray')
                            ->action(fn () => $this->connectTelegram()),
                    ]),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Save settings')->submit('save')])]),
        ]);
    }

    public function save(bool $notify = true): void
    {
        $data = $this->form->getState();
        // Stored as one line of text; "none" keeps an empty choice from falling back to the default.
        $data['awards_options'] = implode(',', (array) ($data['awards_options'] ?? [])) ?: 'none';
        $this->settings()->save($data, auth()->user());
        $this->mount();

        if ($notify) {
            Notification::make()->title('Settings saved')->success()->send();
        }
    }

    public function testEmail(): void
    {
        $to = trim((string) ($this->data['mail_test_to'] ?? '')) ?: auth()->user()->email;
        $this->save(false);
        $this->data['mail_test_to'] = $to;

        if (config('mail.default') === 'smtp') {
            $missing = match (true) {
                blank(config('mail.mailers.smtp.host')) => 'Enter the SMTP host first (for a cPanel mailbox it is usually mail.yourdomain).',
                filled(config('mail.mailers.smtp.username')) && blank(config('mail.mailers.smtp.password')) => 'Enter the SMTP password: the password of the mailbox '.config('mail.mailers.smtp.username').' (cPanel → Email Accounts). Without it the server refuses to send to other people.',
                default => null,
            };
            if ($missing) {
                Notification::make()->title('One thing is missing')->body($missing)->warning()->persistent()->send();

                return;
            }
        }

        try {
            Mail::raw(__('app.mail.test_text', [], 'en'), fn ($message) => $message->to($to)->subject(__('app.mail.test_subject', [], 'en')));
            Notification::make()->title('Test email sent to '.$to)->body('If it does not arrive in a minute, check the spam folder and the From address.')->success()->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('The email could not be sent')->body(self::explainMailError($e->getMessage(), $to))->danger()->persistent()->send();
        }
    }

    /** Turns the mail server's reply into what went wrong and what to do about it. */
    public static function explainMailError(string $error, string $to): string
    {
        $e = Str::lower($error);

        return match (true) {
            str_contains($e, 'no such user') || str_contains($e, 'user unknown') || str_contains($e, 'mailbox unavailable') || str_contains($e, 'recipient address rejected') => "The mail server says the address {$to} does not exist. Your settings are reaching the server; the problem is where the test was sent. Type an inbox that exists in \"Send the test to\" (for example your Gmail), or create this mailbox in cPanel → Email Accounts.",
            str_contains($e, '535') || str_contains($e, 'authentication failed') || str_contains($e, 'incorrect authentication') || str_contains($e, 'invalid login') => 'The mail server refused the username or password. Use the full mailbox address as the username and that mailbox\'s own password (cPanel → Email Accounts → Manage).',
            str_contains($e, 'relay') || str_contains($e, '530') || str_contains($e, 'authentication required') || str_contains($e, 'must authenticate') => 'The mail server wants a login before it sends to other people. Fill in the SMTP username and password, then test again.',
            str_contains($e, 'connection could not be established') || str_contains($e, 'timed out') || str_contains($e, 'connection refused') || str_contains($e, 'getaddrinfo') || str_contains($e, 'unable to connect') => 'Could not reach the mail server. Check the SMTP host and port (465, or 587), or choose "This server (sendmail)", which needs no host or password.',
            str_contains($e, 'sender') && (str_contains($e, 'rejected') || str_contains($e, 'not allowed') || str_contains($e, 'verify')) => 'The mail server refused the From address. Use an address at your own domain that exists as a mailbox, the same one as the SMTP username.',
            default => Str::limit($error, 220),
        };
    }

    public function testTutor(): void
    {
        $this->save(false);
        if (config('zirak.tutor.driver') !== 'anthropic' || blank(config('zirak.tutor.api_key'))) {
            Notification::make()->title('Choose Claude and add an Anthropic API key first')->warning()->send();

            return;
        }
        try {
            $reply = app(AnthropicTutorClient::class)->reply('Answer in one short sentence.', [['role' => 'user', 'content' => 'Say hello in Dari.']]);
            Notification::make()->title('The AI tutor works')->body(Str::limit($reply->text, 200))->success()->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('The AI tutor did not answer')->body(Str::limit($e->getMessage(), 200))->danger()->persistent()->send();
        }
    }

    public function connectTelegram(): void
    {
        $this->save(false);
        $telegram = app(TelegramClient::class);

        if (blank(config('services.telegram.bot_token'))) {
            Notification::make()->title('Paste the bot token first')->warning()->send();

            return;
        }

        $me = $telegram->call('getMe');
        if (! $me?->json('ok')) {
            Notification::make()->title('Telegram did not accept this token')->body((string) $me?->json('description'))->danger()->persistent()->send();

            return;
        }

        $values = ['telegram_bot_username' => $me->json('result.username')];
        if (blank(config('services.telegram.webhook_secret'))) {
            $values['telegram_webhook_secret'] = Str::random(48);
        }
        $this->settings()->save($values, auth()->user());

        $ok = Artisan::call('zirak:telegram-setup') === 0;
        $this->mount();

        Notification::make()
            ->title($ok ? 'Telegram bot connected: @'.$me->json('result.username') : 'Could not register the webhook')
            ->body(trim(Artisan::output()))
            ->{$ok ? 'success' : 'danger'}()
            ->send();
    }
}
