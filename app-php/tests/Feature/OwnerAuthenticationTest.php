<?php

namespace Tests\Feature;

use App\Models\User;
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
            ->expectsQuestion('Email', 'owner@example.test')
            ->expectsQuestion('Mật khẩu mới', 'sample-password')
            ->assertSuccessful();

        $owner = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($owner->is_owner);
        $this->assertNotSame('sample-password', $owner->password);

        $this->post('/login', ['email' => $owner->email, 'password' => 'sample-password'])
            ->assertRedirect(route('admin'));
        $this->assertAuthenticatedAs($owner);
        $this->get('/admin')->assertOk()->assertSee($owner->name);
        $this->get('/logout')->assertMethodNotAllowed();
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_login_rejects_non_owner_and_limits_repeated_attempts(): void
    {
        $user = User::factory()->create();
        $credentials = ['email' => $user->email, 'password' => 'password', 'is_owner' => true];

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post('/login', $credentials)->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        $this->post('/login', $credentials)->assertTooManyRequests();
    }
}
