<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_guests_cannot_access_profile_routes(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->put(route('profile.update'), ['name' => 'Test'])->assertRedirect(route('login'));
        $this->put(route('profile.password'), ['password' => '12345678'])->assertRedirect(route('login'));
    }

    public function test_user_can_view_and_update_profile_without_changing_role(): void
    {
        $user = User::factory()->create([
            'name' => 'Nguyễn Văn A',
            'username' => 'nguyenvana',
            'email' => 'vana@example.com',
            'is_owner' => false,
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Thông tin tài khoản')
            ->assertSee('Đổi mật khẩu')
            ->assertSee('value="Nguyễn Văn A"', false);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => '  Nguyễn Văn An  ',
                'username' => 'nguyenvanan',
                'email' => '  VANAN@EXAMPLE.COM  ',
                'is_owner' => true,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Đã cập nhật thông tin tài khoản thành công.');

        $user->refresh();
        $this->assertSame('Nguyễn Văn An', $user->name);
        $this->assertSame('nguyenvanan', $user->username);
        $this->assertSame('vanan@example.com', $user->email);
        $this->assertFalse($user->is_owner);
    }

    public function test_profile_update_rejects_duplicate_username_and_email_case_insensitively_and_allows_own(): void
    {
        $alice = User::factory()->create([
            'username' => 'Alice01',
            'email' => 'alice@example.com',
        ]);
        $bob = User::factory()->create([
            'username' => 'Bob02',
            'email' => 'bob@example.com',
        ]);

        $this->actingAs($bob)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => 'Bob Updated',
                'username' => 'alice01',
                'email' => 'ALICE@example.com',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors([
                'username' => 'Tên đăng nhập đã được sử dụng.',
                'email' => 'Email đã được sử dụng.',
            ]);

        // Keeping own username & email succeeds
        $this->actingAs($bob)
            ->put(route('profile.update'), [
                'name' => 'Bob Mới',
                'username' => 'Bob02',
                'email' => 'bob@example.com',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Bob Mới', $bob->fresh()->name);
    }

    public function test_profile_update_validates_invalid_inputs_and_escapes_xss(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => '',
                'username' => 'a!',
                'email' => 'not-an-email',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['name', 'username', 'email']);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => '<script>alert(1)</script> Tuấn',
                'username' => $user->username,
                'email' => $user->email,
            ])
            ->assertRedirect(route('profile.edit'));

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_user_can_change_password_and_invalid_password_cases_are_blocked(): void
    {
        $user = User::factory()->create([
            'password' => 'OldPass123!',
        ]);

        // Wrong current password
        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'WrongPass123!',
                'password' => 'NewPass123!',
                'password_confirmation' => 'NewPass123!',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);

        // Same password as current
        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'OldPass123!',
                'password' => 'OldPass123!',
                'password_confirmation' => 'OldPass123!',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['password' => 'Mật khẩu mới phải khác mật khẩu hiện tại.']);

        // Too short & mismatch
        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'OldPass123!',
                'password' => 'short',
                'password_confirmation' => 'other',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['password', 'password_confirmation']);

        // Valid change
        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'OldPass123!',
                'password' => 'NewSecurePass2026!',
                'password_confirmation' => 'NewSecurePass2026!',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Đã đổi mật khẩu thành công.');

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecurePass2026!', $user->password));
        $this->assertFalse(Hash::check('OldPass123!', $user->password));
    }
}
