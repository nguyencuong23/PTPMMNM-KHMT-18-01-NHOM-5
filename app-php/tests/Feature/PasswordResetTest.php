<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_reset_link_is_single_use_and_changes_password(): void
    {
        Notification::fake();
        config(['app.url' => 'https://shop.example.test']);
        $user = User::factory()->create(['is_owner' => true, 'remember_token' => 'previous-token']);
        $requestPage = route('password.request');
        $message = 'Nếu email này đã đăng ký, bạn sẽ nhận được liên kết đặt lại mật khẩu. Hãy kiểm tra hộp thư đến hoặc thư rác.';

        $this->get('/login')->assertSee($requestPage)->assertSee('Quên mật khẩu?');
        $this->get($requestPage)->assertOk()->assertSee('novalidate');
        $this->from($requestPage)->post($requestPage, ['email' => 'missing@example.test'])
            ->assertRedirect($requestPage)->assertSessionHas('status', $message)
            ->assertSessionHasInput('email', 'missing@example.test');
        $this->get($requestPage)
            ->assertSeeInOrder(['data-toast>', '<p role="status">'.$message.'</p>', '<div class="auth-panel">'], false)
            ->assertSee('aria-label="Đóng thông báo"', false)
            ->assertSee('value="missing@example.test"', false);
        Notification::assertNothingSent();

        $this->from($requestPage)->post($requestPage, ['email' => $user->email])
            ->assertRedirect($requestPage)->assertSessionHas('status', $message);
        Notification::assertSentTo($user, ResetPassword::class);
        $notice = Notification::sent($user, ResetPassword::class)->sole();
        $token = $notice->token;
        $link = $notice->toMail($user)->actionUrl;
        $this->assertStringStartsWith('https://shop.example.test/reset-password/', $link);
        $this->get($link)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private')->assertSee($user->email)->assertSee($token);

        $credentials = [
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];
        $this->from($link)->post(route('password.update'), ['password_confirmation' => 'mismatch'] + $credentials)
            ->assertRedirect($link)->assertSessionHasErrors(['password', 'password_confirmation'])
            ->assertSessionMissing('_old_input.token');

        $this->from($link)->post(route('password.update'), $credentials)
            ->assertRedirect(route('login'))->assertSessionHas('status', 'Bạn đã đặt lại mật khẩu thành công.');
        $this->assertGuest();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertNotSame('previous-token', $user->fresh()->getRememberToken());
        $this->assertTrue($user->fresh()->is_owner);

        $this->from($link)->post(route('password.update'), $credentials)
            ->assertSessionHasErrors('token')->assertSessionMissing('_old_input.token');
        $this->get($link)
            ->assertSee('<p role="alert">Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.</p>', false)
            ->assertSee('Gửi lại liên kết');
        $this->post('/login', ['login' => $user->email, 'password' => 'new-password'])
            ->assertRedirect(route('admin'));
    }

    public function test_reset_revokes_only_the_users_database_sessions(): void
    {
        $user = User::factory()->create();
        config(['session.driver' => 'database']);
        foreach ([$user->id, $user->id + 1] as $id) {
            DB::table('sessions')->insert(['id' => (string) $id, 'user_id' => $id, 'payload' => '', 'last_activity' => time()]);
        }
        $this->post(route('password.update'), [
            'email' => $user->email,
            'token' => Password::createToken($user),
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('login'));
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id + 1]);
    }

    public function test_expired_reset_token_does_not_change_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $this->travel(61)->minutes();

        $this->from(route('password.reset', $token))->post(route('password.update'), [
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('token');

        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_reset_mail_is_built_and_sent_to_account_address(): void
    {
        config(['app.url' => 'https://shop.example.test']);
        $user = User::factory()->create();

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        $message = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame($user->email, $message->getTo()[0]->getAddress());
        $this->assertStringContainsString('https://shop.example.test/reset-password/', $message->getTextBody());
    }

    public function test_unavailable_mailer_reports_service_error_without_marking_email_invalid(): void
    {
        config(['mail.default' => 'log']);
        $user = User::factory()->create();

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasErrors('mail')->assertSessionDoesntHaveErrors('email');

        $this->get(route('password.request'))
            ->assertSee('<p role="alert">Hiện chưa thể gửi email đặt lại mật khẩu. Vui lòng thử lại sau.</p>', false)
            ->assertSee('value="'.e($user->email).'"', false)
            ->assertDontSee('autofocus')
            ->assertDontSee('aria-invalid');

        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_invalid_email_receives_focus_after_redirect(): void
    {
        $page = route('password.request');

        $this->get($page)->assertDontSee('autofocus');
        $this->from($page)->post($page, ['email' => 'invalid-email'])
            ->assertRedirect($page)->assertSessionHasErrors('email');

        $response = $this->get($page)
            ->assertSee('<p role="alert">Vui lòng kiểm tra các trường được báo lỗi.</p>', false)
            ->assertSee('id="email-error"', false);
        $this->assertMatchesRegularExpression('/<input id="email"[^>]*\bautofocus\b/', $response->getContent());
    }

    public function test_smtp_timeout_is_bounded_below_php_execution_limit(): void
    {
        $timeout = config('mail.mailers.smtp.timeout');

        $this->assertIsInt($timeout);
        $this->assertGreaterThan(0, $timeout);
        $this->assertLessThanOrEqual(15, $timeout);
    }
}
