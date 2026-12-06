<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->get('/login')->assertOk()->assertSee('Đăng nhập quản trị');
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
            ->expectsQuestion('Mật khẩu mới', 'sample-password')
            ->expectsQuestion('Nhập lại mật khẩu', 'sample-password')
            ->assertSuccessful();

        $owner = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($owner->is_owner);
        $this->assertSame('shop_owner', $owner->username);
        $this->assertNotSame('sample-password', $owner->password);

        $this->post('/login', ['login' => 'SHOP_OWNER', 'password' => 'sample-password'])
            ->assertRedirect(route('admin'));
        $this->assertAuthenticatedAs($owner);
        $this->get('/admin')->assertOk()->assertSee($owner->name);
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

    public function test_login_rejects_non_owner_and_limits_repeated_attempts(): void
    {
        $user = User::factory()->create();
        $credentials = ['email' => $user->email, 'password' => 'password', 'is_owner' => true];

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post('/login', $credentials)->assertSessionHasErrors('login');
            $this->assertGuest();
        }

        $this->post('/login', $credentials)->assertTooManyRequests();
    }
}
