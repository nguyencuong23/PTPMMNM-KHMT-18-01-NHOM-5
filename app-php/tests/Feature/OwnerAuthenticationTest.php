<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class OwnerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('Đăng nhập')->assertSee('novalidate');
        $this->from('/login')->post('/login', [])->assertSessionHasErrors([
            'login' => 'Nhập email hoặc username.',
            'password' => 'Nhập mật khẩu.',
        ]);
    }

    public function test_authenticated_non_owners_receive_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_owner_created_from_artisan_can_login_and_logout(): void
    {
        $this->artisan('owner:create')
            ->expectsQuestion('Tên chủ cửa hàng', 'Chủ cửa hàng')
            ->expectsQuestion('Username (3–32 ký tự, dùng chữ, số, _ hoặc -)', 'Shop_Owner')
            ->expectsQuestion('Email', 'owner@example.test')
            ->expectsQuestion('Mật khẩu mới', 'sample08')
            ->expectsQuestion('Nhập lại mật khẩu', 'sample08')
            ->assertSuccessful();

        $owner = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($owner->is_owner);
        $this->assertSame('Shop_Owner', $owner->username);
        $this->assertNotSame('sample08', $owner->password);

        $this->post('/login', ['login' => 'Shop_Owner', 'password' => 'sample08'])
            ->assertRedirect(route('admin'));
        $this->assertAuthenticatedAs($owner);
        $this->get('/admin')->assertOk()->assertSee($owner->name)->assertSee('Bạn đã đăng nhập thành công.');
        $this->get('/logout')->assertMethodNotAllowed();
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_owner_can_log_in_with_email(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        $this->post('/login', ['login' => $owner->email, 'password' => 'password'])
            ->assertRedirect(route('admin'));

        $this->assertAuthenticatedAs($owner);
    }

    public function test_database_rejects_null_username(): void
    {
        $owner = User::factory()->make(['username' => null]);
        $this->assertNull($owner->username);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('NOT NULL constraint failed: users.username');
        $owner->save();
    }

    public function test_owner_creation_rejects_mismatched_password_confirmation(): void
    {
        $this->artisan('owner:create')
            ->expectsQuestion('Tên chủ cửa hàng', 'Chủ cửa hàng')
            ->expectsQuestion('Username (3–32 ký tự, dùng chữ, số, _ hoặc -)', 'shop_owner')
            ->expectsQuestion('Email', 'owner@example.test')
            ->expectsQuestion('Mật khẩu mới', 'sample-password')
            ->expectsQuestion('Nhập lại mật khẩu', 'other-password')
            ->expectsOutput('Hai lần nhập mật khẩu không khớp.')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'owner@example.test']);
    }

    public function test_customer_uses_shared_login_and_cannot_access_admin(): void
    {
        $customer = User::factory()->create();

        $this->get('/admin')->assertRedirect(route('login'));
        $this->post('/login', [
            'login' => $customer->username,
            'password' => 'password',
            'is_owner' => true,
        ])->assertRedirect('/')->assertSessionMissing('url.intended');

        $this->assertAuthenticatedAs($customer);
        $this->get('/')->assertOk()->assertSee('Đăng xuất')->assertDontSee('Quản trị')
            ->assertSee('Bạn đã đăng nhập thành công.')
            ->assertSee('<p class="nav-account">'.e($customer->name).'</p>', false);
        $this->get('/admin')->assertForbidden();
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_only_sets_remember_cookie_when_selected_and_logout_clears_it(): void
    {
        $user = User::factory()->create(['remember_token' => null]);
        $cookie = Auth::guard()->getRecallerName();
        $credentials = ['login' => $user->username, 'password' => 'password'];

        $this->post('/login', $credentials)->assertRedirect(route('home'))->assertCookieMissing($cookie);
        $this->assertNull($user->fresh()->remember_token);
        $this->post('/logout');

        $response = $this->post('/login', $credentials + ['remember' => '1'])
            ->assertRedirect(route('home'))->assertCookie($cookie);
        $token = $user->fresh()->getRememberToken();
        $this->assertNotEmpty($token);

        $this->withCookie($cookie, $response->getCookie($cookie)->getValue())
            ->post('/logout')->assertCookieExpired($cookie);
        $this->assertNotSame($token, $user->fresh()->getRememberToken());
    }

    public function test_login_limits_repeated_failed_attempts(): void
    {
        $user = User::factory()->create();
        $credentials = ['email' => $user->email, 'password' => 'wrong-password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', $credentials)->assertSessionHasErrors('login');
            $this->assertGuest();
        }

        $this->post('/login', $credentials)->assertTooManyRequests();
    }

    public function test_account_limit_is_shared_by_email_and_username_across_ips(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.($attempt + 1)])
                ->post('/login', [
                    'login' => $attempt % 2 === 0 ? $owner->email : $owner->username,
                    'password' => 'wrong-password',
                ])->assertSessionHasErrors('login');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.30'])
            ->post('/login', ['login' => $owner->email, 'password' => 'password'])
            ->assertSessionHasErrors(['login' => 'Quá nhiều lần đăng nhập. Hãy thử lại sau ít phút.']);
        $this->assertGuest();

        $this->travel(6)->minutes();
        $this->post('/login', ['login' => $owner->username, 'password' => 'password'])
            ->assertRedirect(route('admin'));
    }
}
