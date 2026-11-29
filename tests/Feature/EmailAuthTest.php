<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\Settings;
use App\Models\EmailCode;
use App\Models\User;
use App\Notifications\ConfirmEmailCode;
use App\Notifications\ResetPasswordLink;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class EmailAuthTest extends TestCase
{
    use RefreshDatabase;

    /** Sign up and return the code that was emailed. */
    private function signUp(array $extra = []): string
    {
        Notification::fake();
        $this->post('/register', $extra + ['name' => 'Shabnam Rahimi', 'email' => 'Shabnam@Example.com ', 'password' => 'secret-pass-1', 'as' => 'student'])
            ->assertRedirect(route('email.confirm'));
        $user = User::where('email', 'shabnam@example.com')->firstOrFail();
        $code = null;
        Notification::assertSentTo($user, ConfirmEmailCode::class, function (ConfirmEmailCode $n) use (&$code) {
            $code = $n->code;

            return true;
        });

        return $code;
    }

    public function test_pages_render_in_every_language(): void
    {
        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->get('/login?lang='.$lang)->assertOk()->assertSee(__('app.auth.login_title', [], $lang))->assertSee('name="email"', false)->assertSee('name="password"', false)->assertSee(__('app.auth.forgot', [], $lang));
            $this->get('/register?lang='.$lang)->assertOk()->assertSee(__('app.auth.register_title', [], $lang))->assertSee(__('app.auth.as_teacher', [], $lang));
            $this->get('/forgot-password?lang='.$lang)->assertOk()->assertSee(__('app.auth.forgot_title', [], $lang));
        }
        $this->get('/login')->assertDontSee('name="phone"', false);
    }

    public function test_student_signs_up_and_must_confirm_the_email_before_using_the_account(): void
    {
        $this->post('/register', ['name' => 'A', 'email' => 'not-an-email', 'password' => 'short'])->assertSessionHasErrors(['email', 'password']);
        $code = $this->signUp();

        $user = User::where('email', 'shabnam@example.com')->firstOrFail();
        $this->assertSame('Shabnam Rahimi', $user->name);
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertTrue(Hash::check('secret-pass-1', $user->password));
        $this->assertNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseMissing('email_codes', ['code_hash' => $code]); // stored hashed

        // Nothing opens until the email is confirmed.
        foreach (['/', '/profile', '/courses', '/plans'] as $url) {
            $this->get($url)->assertRedirect(route('email.confirm'));
        }
        $this->get('/email/confirm')->assertOk()->assertSee('shabnam@example.com')->assertSee(__('app.auth.resend'));

        $this->post('/email/confirm', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->email_verified_at);
        // Persian digits typed on a Dari keyboard work too.
        $this->post('/email/confirm', ['code' => strtr($code, array_combine(str_split('0123456789'), ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹']))])->assertRedirect();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get('/profile')->assertOk();

        // The same email cannot sign up twice.
        auth()->logout();
        $this->post('/register', ['name' => 'Other', 'email' => 'SHABNAM@example.com', 'password' => 'another-pass-1'])->assertSessionHasErrors('email');
    }

    public function test_code_expires_and_locks_after_too_many_wrong_tries(): void
    {
        $code = $this->signUp();
        foreach (range(1, 5) as $i) {
            $this->post('/email/confirm', ['code' => '111111'])->assertSessionHasErrors('code');
        }
        $this->post('/email/confirm', ['code' => $code])->assertSessionHasErrors('code'); // locked after 5 wrong tries

        $this->travel(2)->minutes();
        Notification::fake();
        $this->post('/email/resend')->assertSessionHasNoErrors();
        $user = User::firstOrFail();
        $fresh = null;
        Notification::assertSentTo($user, ConfirmEmailCode::class, function ($n) use (&$fresh) {
            $fresh = $n->code;

            return true;
        });
        $this->assertSame(1, EmailCode::whereNull('used_at')->count());
        $this->travel(16)->minutes();
        $this->post('/email/confirm', ['code' => $fresh])->assertSessionHasErrors('code'); // expired after 15 minutes
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_login_with_email_and_password(): void
    {
        $user = User::factory()->create(['email' => 'ahmad@example.com', 'password' => 'correct-horse-1']);
        $this->post('/login', ['email' => 'ahmad@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => ' Ahmad@Example.com', 'password' => 'correct-horse-1'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        // Too many wrong passwords: locked for a while, even with the right one.
        auth()->logout();
        foreach (range(1, 6) as $i) {
            $this->post('/login', ['email' => 'ahmad@example.com', 'password' => 'nope'.$i]);
        }
        $this->post('/login', ['email' => 'ahmad@example.com', 'password' => 'correct-horse-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_unconfirmed_user_logging_in_gets_a_new_code(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email' => 'new@example.com', 'password' => 'correct-horse-1']);
        $this->post('/login', ['email' => 'new@example.com', 'password' => 'correct-horse-1'])->assertRedirect(route('email.confirm'));
        Notification::assertSentTo($user, ConfirmEmailCode::class);
    }

    public function test_teacher_signup_and_teacher_area_need_a_confirmed_email(): void
    {
        $this->get('/register?as=teacher')->assertOk()->assertSee(__('app.auth.teacher_note'));
        $code = $this->signUp(['as' => 'teacher']);
        $this->post('/email/confirm', ['code' => $code])->assertRedirect('/become-a-teacher');

        $this->post('/logout');
        $teacher = User::factory()->unverified()->create(['role' => UserRole::Instructor]);
        $this->actingAs($teacher)->get('/teach')->assertRedirect(route('email.confirm'));
        $teacher->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($teacher->fresh())->get('/teach')->assertOk();
    }

    public function test_wrong_address_can_be_corrected_before_confirming(): void
    {
        $this->signUp();
        Notification::fake();
        $this->get('/email/add')->assertOk()->assertSee('shabnam@example.com');
        $this->post('/email/add', ['email' => 'right@example.com'])->assertRedirect(route('email.confirm'));
        $user = User::firstOrFail();
        $this->assertSame('right@example.com', $user->email);
        Notification::assertSentTo($user, ConfirmEmailCode::class);
    }

    public function test_forgotten_password_link_sets_a_new_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ahmad@example.com', 'password' => 'old-password-1', 'locale' => 'ps']);
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status'); // same answer for unknown addresses
        $this->post('/forgot-password', ['email' => 'ahmad@example.com'])->assertSessionHas('status');
        $token = null;
        Notification::assertSentTo($user, ResetPasswordLink::class, function ($n) use (&$token, $user) {
            $token = $n->token;
            // The email is written in the reader's language and links back to the reset page.
            app()->setLocale('ps');
            $mail = $n->toMail($user);
            $this->assertSame(__('app.mail.reset_subject', [], 'ps'), $mail->subject);
            $this->assertStringContainsString('/reset-password/'.$n->token, $mail->viewData['button'][1]);

            return true;
        });

        $this->get('/reset-password/'.$token.'?email=ahmad@example.com')->assertOk()->assertSee(__('app.auth.reset_title'));
        $this->post('/reset-password', ['token' => 'bad', 'email' => 'ahmad@example.com', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])->assertSessionHasErrors('email');
        $this->post('/reset-password', ['token' => $token, 'email' => 'ahmad@example.com', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])->assertRedirect(route('login'));
        $this->post('/login', ['email' => 'ahmad@example.com', 'password' => 'new-password-1'])->assertRedirect('/dashboard');
    }

    public function test_profile_email_change_needs_confirming_again_and_password_can_be_changed(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'old@example.com', 'password' => 'old-password-1']);
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('old@example.com');
        $this->put('/profile', ['locale' => 'en', 'email' => 'new@example.com'])->assertRedirect(route('email.confirm'));
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user->fresh(), ConfirmEmailCode::class);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->put('/profile/password', ['current_password' => 'wrong', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])->assertSessionHasErrors('current_password');
        $this->put('/profile/password', ['current_password' => 'old-password-1', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
    }

    public function test_code_email_is_written_in_the_readers_language(): void
    {
        $user = User::factory()->unverified()->create(['locale' => 'prs']);
        app()->setLocale('prs');
        $mail = (new ConfirmEmailCode('123456'))->toMail($user);
        $this->assertSame(__('app.mail.code_subject', ['code' => '123456'], 'prs'), $mail->subject);
        $html = view($mail->view[0], $mail->viewData)->render();
        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('123456', $html);
        $this->assertSame('prs', $user->preferredLocale());
    }

    public function test_admin_is_not_locked_out_and_can_send_a_test_email(): void
    {
        Mail::fake();
        // Admins are made by the owner; even an unconfirmed one reaches the admin panel.
        $admin = User::factory()->admin()->unverified()->create(['email' => 'boss@example.com']);
        $this->actingAs($admin)->get('/admin')->assertOk();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(Settings::class)
            ->fillForm(['mail_mailer' => 'smtp', 'mail_from_address' => 'no-reply@zirak.af', 'mail_from_name' => 'Zirak', 'mail_host' => 'mail.zirak.af', 'mail_port' => 465, 'mail_username' => 'no-reply@zirak.af', 'mail_password' => 'smtp-secret'])
            ->call('testEmail')->assertHasNoFormErrors()
            ->assertDontSee('smtp-secret');
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('no-reply@zirak.af', config('mail.from.address'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertDatabaseMissing('settings', ['value' => 'smtp-secret']); // stored encrypted
    }

    public function test_mail_errors_are_explained_in_plain_words(): void
    {
        $explain = fn (string $e) => Settings::explainMailError($e, 'boss@zirak.af');

        $this->assertStringContainsString('boss@zirak.af does not exist', $explain('Expected response code "250/251/252" but got code "550", with message "550 No Such User Here".'));
        $this->assertStringContainsString('refused the username or password', $explain('Failed to authenticate on SMTP server with username "x" using the following authenticators: "LOGIN". Authenticator "LOGIN" returned "Expected response code "235" but got code "535", with message "535 Incorrect authentication data".'));
        $this->assertStringContainsString('wants a login', $explain('550 relay not permitted'));
        $this->assertStringContainsString('Could not reach the mail server', $explain('Connection could not be established with host "ssl://mail.zirak.af:465": stream_socket_client(): Unable to connect'));
        $this->assertSame('Something new', $explain('Something new'));
    }

    public function test_the_test_email_goes_to_the_address_the_admin_typed_and_asks_for_a_missing_password(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create(['email' => 'boss@zirak.af']);
        $this->actingAs($admin);

        Livewire::test(Settings::class)
            ->assertSet('data.mail_test_to', 'boss@zirak.af')
            ->set('data.mail_mailer', 'array')->set('data.mail_from_address', 'no-reply@zirak.af')->set('data.mail_from_name', 'Zirak')
            ->set('data.mail_test_to', 'owner@example.org')
            ->call('testEmail')->assertHasNoFormErrors()
            ->assertNotified('Test email sent to owner@example.org')
            ->assertSet('data.mail_test_to', 'owner@example.org');

        // SMTP with a username but no password: say so, without trying to send.
        Livewire::test(Settings::class)
            ->set('data.mail_mailer', 'smtp')->set('data.mail_host', 'mail.zirak.af')->set('data.mail_port', 465)->set('data.mail_username', 'no-reply@zirak.af')
            ->call('testEmail')
            ->assertNotified('One thing is missing');
    }

    public function test_emails_carry_a_plain_text_copy_as_well_as_html(): void
    {
        app()->setLocale('en');
        $mail = (new ConfirmEmailCode('123456'))->toMail(User::factory()->make());

        $this->assertSame(['mail.message', 'mail.message-text'], $mail->view);
        $text = view('mail.message-text', $mail->viewData)->render();
        $this->assertStringContainsString('123456', $text);
        $this->assertStringNotContainsString('<', $text);
    }
}
