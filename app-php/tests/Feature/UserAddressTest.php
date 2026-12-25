<?php

namespace Tests\Feature;

use App\Cart;
use App\Models\Product;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserAddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('shipping_methods')->insert([
            'name' => 'Giao hàng',
            'province' => 'Hà Nội',
            'fee' => 0,
            'is_active' => true,
        ]);
        Http::fake(['*/recommend' => Http::response(['codes' => []])]);
    }

    private function validPayload(array $override = []): array
    {
        return array_merge([
            'recipient_name' => 'Nguyễn Văn A',
            'phone' => '0912345678',
            'province' => 'Hà Nội',
            'ward' => 'Phường Ba Đình',
            'address' => '123 Đường Hoàng Hoa Thám',
        ], $override);
    }

    public function test_guests_cannot_access_addresses(): void
    {
        $this->get('/addresses')->assertRedirect('/login');
        $this->post('/addresses', $this->validPayload())->assertRedirect('/login');
    }

    public function test_crud_and_default_promotion_work(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // First address automatically becomes default.
        $this->post('/addresses', $this->validPayload())->assertRedirect('/addresses');
        $first = $user->addresses()->firstOrFail();
        $this->assertTrue($first->is_default);

        // Second address is not default unless requested.
        $this->post('/addresses', $this->validPayload([
            'recipient_name' => 'Trần Thị B',
            'phone' => '0987654321',
            'ward' => 'Phường Hoàn Kiếm',
            'address' => '45 Phố Tràng Tiền',
        ]))->assertRedirect('/addresses');
        $second = $user->addresses()->where('id', '!=', $first->id)->firstOrFail();
        $this->assertFalse($second->is_default);

        // Switching default updates both rows.
        $this->patch("/addresses/{$second->id}/default")->assertRedirect('/addresses');
        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);

        // Editing the current default keeps it default even without checkbox.
        $this->put("/addresses/{$second->id}", $this->validPayload([
            'recipient_name' => 'Trần Thị B (mới)',
            'ward' => 'Phường Cầu Giấy',
        ]))->assertRedirect('/addresses');
        $this->assertTrue($second->fresh()->is_default);
        $this->assertSame('Trần Thị B (mới)', $second->fresh()->recipient_name);

        // Deleting default promotes the remaining address.
        $this->delete("/addresses/{$second->id}")->assertRedirect('/addresses');
        $this->assertDatabaseCount('user_addresses', 1);
        $this->assertTrue($first->fresh()->is_default);
    }

    public function test_users_cannot_modify_other_users_addresses(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $address = UserAddress::saveForUser($owner, $this->validPayload());

        $this->actingAs($other);
        $this->put("/addresses/{$address->id}", $this->validPayload())->assertForbidden();
        $this->patch("/addresses/{$address->id}/default")->assertForbidden();
        $this->delete("/addresses/{$address->id}")->assertForbidden();
        $this->assertDatabaseHas('user_addresses', ['id' => $address->id, 'user_id' => $owner->id]);
    }

    public function test_validation_rejects_invalid_phone_and_mismatched_ward(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/addresses', $this->validPayload([
            'phone' => '123',
            'ward' => 'Phường Không Tồn Tại',
        ]))->assertSessionHasErrors(['phone', 'ward']);
        $this->assertDatabaseCount('user_addresses', 0);
    }

    public function test_checkout_prefills_default_and_saves_without_duplicates(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $product->skus()->update(['stock' => 20]);
        $user->cartItems()->create([
            'product_id' => $product->id,
            'sku_id' => $product->skus()->first()->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user);
        $addr1 = UserAddress::saveForUser($user, $this->validPayload());
        UserAddress::saveForUser($user, $this->validPayload([
            'recipient_name' => 'Địa chỉ 2',
            'ward' => 'Phường Hoàn Kiếm',
            'address' => '10 Phố Huế',
        ]));

        // Checkout prefills default address and renders Sổ địa chỉ quick-fill dropdown.
        $this->get('/checkout')
            ->assertOk()
            ->assertSee('value="'.$addr1->phone.'"', false)
            ->assertSee('value="'.$addr1->address.'"', false)
            ->assertSee('data-address-menu', false)
            ->assertSee('data-address-option', false)
            ->assertSee('Xem chi tiết', false);

        // Placing order with save_address=1 and identical address does not duplicate.
        $priced = Cart::price($user);
        $methodId = DB::table('shipping_methods')->value('id');
        $this->post('/checkout', array_merge($this->validPayload(), [
            'shipping_method_id' => $methodId,
            'payment_method' => 'cod',
            'checkout_key' => (string) Str::uuid(),
            'version' => $priced['version'],
            'quoted_fee' => 0,
            'save_address' => '1',
        ]))->assertRedirect();
        $this->assertDatabaseCount('user_addresses', 2);

        // Placing order with save_address=1 and new address stores it as default.
        $user->cartItems()->create([
            'product_id' => $product->id,
            'sku_id' => $product->skus()->first()->id,
            'quantity' => 1,
        ]);
        $priced = Cart::price($user);
        $this->post('/checkout', array_merge($this->validPayload([
            'recipient_name' => 'Người nhận mới',
            'phone' => '0901112233',
            'ward' => 'Phường Láng',
            'address' => '99 Đường Láng',
        ]), [
            'shipping_method_id' => $methodId,
            'payment_method' => 'cod',
            'checkout_key' => (string) Str::uuid(),
            'version' => $priced['version'],
            'quoted_fee' => 0,
            'save_address' => '1',
        ]))->assertRedirect();

        $this->assertDatabaseCount('user_addresses', 3);
        $this->assertDatabaseHas('user_addresses', [
            'user_id' => $user->id,
            'recipient_name' => 'Người nhận mới',
            'phone' => '0901112233',
            'is_default' => 1,
        ]);
        $this->assertFalse($addr1->fresh()->is_default);
    }

    public function test_max_three_addresses_limit_is_enforced(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $product->skus()->update(['stock' => 20]);
        $methodId = DB::table('shipping_methods')->value('id');

        $this->actingAs($user);
        $first = UserAddress::saveForUser($user, $this->validPayload(['recipient_name' => 'ĐC 1']));
        $second = UserAddress::saveForUser($user, $this->validPayload(['recipient_name' => 'ĐC 2']));
        UserAddress::saveForUser($user, $this->validPayload(['recipient_name' => 'ĐC 3']));

        // Cannot create a 4th address via /addresses.
        $this->post('/addresses', $this->validPayload(['recipient_name' => 'ĐC 4']))
            ->assertRedirect('/addresses')
            ->assertSessionHas('error');
        $this->assertDatabaseCount('user_addresses', 3);

        // At 3/3, /addresses hides the add form.
        $this->get('/addresses')->assertOk()->assertSee('3/3')->assertDontSee('data-address-form', false);

        // Checkout with a brand-new address still places the order without adding a 4th row.
        $user->cartItems()->create([
            'product_id' => $product->id,
            'sku_id' => $product->skus()->first()->id,
            'quantity' => 1,
        ]);
        $priced = Cart::price($user);
        $this->post('/checkout', array_merge($this->validPayload([
            'recipient_name' => 'ĐC 4 Mới',
            'ward' => 'Phường Láng',
            'address' => '99 Đường Láng',
        ]), [
            'shipping_method_id' => $methodId,
            'payment_method' => 'cod',
            'checkout_key' => (string) Str::uuid(),
            'version' => $priced['version'],
            'quoted_fee' => 0,
            'save_address' => '1',
        ]))->assertRedirect()->assertSessionHas('status');
        $this->assertDatabaseCount('user_addresses', 3);
        $this->assertTrue($first->fresh()->is_default);

        // Checkout matching an existing address still promotes it to default at 3/3.
        $user->cartItems()->create([
            'product_id' => $product->id,
            'sku_id' => $product->skus()->first()->id,
            'quantity' => 1,
        ]);
        $priced = Cart::price($user);
        $this->post('/checkout', array_merge($this->validPayload([
            'recipient_name' => 'ĐC 2',
        ]), [
            'shipping_method_id' => $methodId,
            'payment_method' => 'cod',
            'checkout_key' => (string) Str::uuid(),
            'version' => $priced['version'],
            'quoted_fee' => 0,
            'save_address' => '1',
        ]))->assertRedirect();
        $this->assertDatabaseCount('user_addresses', 3);
        $this->assertTrue($second->fresh()->is_default);
        $this->assertFalse($first->fresh()->is_default);
    }
}
