<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_registration_creates_only_a_customer(): void
    {
        $this->get('/register')->assertOk()->assertSee('novalidate');
        $this->post('/register', $this->credentials() + ['is_owner' => true])
            ->assertRedirect(route('home'));

        $user = User::where('email', 'customer@example.test')->firstOrFail();
        $this->assertSame('Khach_Hang', $user->username);
        $this->assertFalse($user->is_owner);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('sample08', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertForbidden();
        $this->post('/logout')->assertRedirect(route('login'));
        $this->post('/login', ['login' => 'Khach_Hang', 'password' => 'sample08'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_reports_duplicate_email_and_keeps_existing_account(): void
    {
        $owner = User::factory()->create(['email' => 'customer@example.test', 'is_owner' => true]);

        $this->from('/register')->post('/register', $this->credentials())
            ->assertRedirect('/register')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->assertSame($owner->password, $owner->fresh()->password);
    }

    public function test_registration_checks_username_and_password_confirmation(): void
    {
        User::factory()->create(['username' => 'Khach_Hang']);
        $credentials = $this->credentials();
        $credentials['password_confirmation'] = 'different08';

        $this->from('/register')->post('/register', $credentials)
            ->assertRedirect('/register')->assertSessionHasErrors([
                'username',
                'password' => 'Hai lần nhập mật khẩu không khớp.',
                'password_confirmation' => 'Hai lần nhập mật khẩu không khớp.',
            ]);
        $page = $this->get('/register')->assertOk();
        foreach (['password', 'password_confirmation'] as $field) {
            $this->assertMatchesRegularExpression(
                '/id="'.$field.'"[^>]*aria-invalid="true"[^>]*aria-describedby="[^"]*'.$field.'-error"/',
                $page->getContent(),
            );
        }
        $this->assertDatabaseCount('users', 1);
    }

    public function test_empty_form_and_invalid_email_get_vietnamese_errors(): void
    {
        $this->from('/register')->post('/register', [])
            ->assertSessionHasErrors(['name', 'username', 'email', 'password', 'password_confirmation']);

        $this->post('/register', ['email' => 'bad-email'])
            ->assertSessionHasErrors(['email' => 'Nhập địa chỉ email hợp lệ, tối đa 255 ký tự.']);
    }

    private function credentials(): array
    {
        return [
            'name' => 'Khách hàng',
            'username' => 'Khach_Hang',
            'email' => 'customer@example.test',
            'password' => 'sample08',
            'password_confirmation' => 'sample08',
        ];
    }
}
