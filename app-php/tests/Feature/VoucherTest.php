<?php

namespace Tests\Feature;

use App\Cart;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $buyer;

    private int $productId;

    private int $skuId;

    private int $shippingMethodId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['is_owner' => true]);
        $this->buyer = User::factory()->create();

        $product = Product::factory()->create(['is_active' => true]);
        $this->productId = $product->id;
        $this->skuId = DB::table('skus')->insertGetId([
            'product_id' => $product->id,
            'code' => 'VOUCHER-SKU-1',
            'label' => 'Hộp',
            'unit_price' => '100000.00',
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->shippingMethodId = DB::table('shipping_methods')->insertGetId([
            'name' => 'Giao tiêu chuẩn',
            'province' => 'Đà Nẵng',
            'ward' => 'Phường Hải Châu',
            'fee' => '30000.00',
            'is_active' => true,
        ]);
    }

    private function addCartItem(User $user, int $quantity = 2): void
    {
        DB::table('cart_items')->insert([
            'user_id' => $user->id,
            'product_id' => $this->productId,
            'sku_id' => $this->skuId,
            'quoted_price' => '100000.00',
            'quantity' => $quantity,
        ]);
    }

    private function checkoutPayload(User $user, array $overrides = []): array
    {
        return array_replace([
            'recipient_name' => 'Nguyễn Văn A',
            'phone' => '0901234567',
            'province' => 'Đà Nẵng',
            'ward' => 'Phường Hải Châu',
            'address' => '15 Trần Phú',
            'note' => '',
            'shipping_method_id' => $this->shippingMethodId,
            'payment_method' => 'cod',
            'quoted_fee' => '30000.00',
            'checkout_key' => (string) Str::uuid(),
            'version' => Cart::price($user)['version'],
        ], $overrides);
    }

    public function test_non_owner_cannot_manage_vouchers(): void
    {
        $this->actingAs($this->buyer)->get('/admin/vouchers')->assertForbidden();
        $this->actingAs($this->buyer)->post('/admin/vouchers', [])->assertForbidden();
    }

    public function test_owner_can_create_edit_toggle_and_delete_vouchers(): void
    {
        $this->actingAs($this->owner)->get('/admin/vouchers')->assertOk()->assertSee('Mã giảm giá');
        $this->actingAs($this->owner)->get('/admin/vouchers/create')->assertOk();

        // Create percent voucher with max cap
        $this->actingAs($this->owner)->post('/admin/vouchers', [
            'code' => 'giam15',
            'name' => 'Giảm 15% tối đa 50k',
            'type' => Voucher::TYPE_PERCENT,
            'value' => '15',
            'max_discount' => '50000',
            'min_order_amount' => '100000',
            'usage_limit' => '100',
            'per_user_limit' => '2',
            'is_active' => '1',
        ])->assertRedirect('/admin/vouchers')->assertSessionHas('status');

        $voucher = Voucher::where('code', 'GIAM15')->firstOrFail();
        $this->assertSame('15.00', (string) $voucher->value);
        $this->assertSame('50000.00', (string) $voucher->max_discount);

        // Reject duplicate code (case-insensitive)
        $this->actingAs($this->owner)->post('/admin/vouchers', [
            'code' => 'Giam15',
            'name' => 'Trùng mã',
            'type' => Voucher::TYPE_FIXED,
            'value' => '10000',
            'min_order_amount' => '0',
        ])->assertSessionHasErrors('code');

        // Reject invalid percent > 100 and expires before starts
        $this->actingAs($this->owner)->post('/admin/vouchers', [
            'code' => 'BADPCT',
            'name' => 'Lỗi %',
            'type' => Voucher::TYPE_PERCENT,
            'value' => '120',
            'starts_at' => '2026-12-31T12:00',
            'expires_at' => '2026-12-30T12:00',
        ])->assertSessionHasErrors(['value', 'expires_at']);

        // Update voucher
        $this->actingAs($this->owner)->put('/admin/vouchers/'.$voucher->id, [
            'code' => 'GIAM15',
            'name' => 'Giảm 20% tối đa 60k',
            'type' => Voucher::TYPE_PERCENT,
            'value' => '20',
            'max_discount' => '60000',
            'min_order_amount' => '150000',
            'usage_limit' => '50',
            'per_user_limit' => '1',
            'is_active' => '1',
        ])->assertRedirect('/admin/vouchers')->assertSessionHas('status');

        $voucher->refresh();
        $this->assertSame('20.00', (string) $voucher->value);
        $this->assertSame('60000.00', (string) $voucher->max_discount);

        // Toggle active status
        $this->actingAs($this->owner)->patch('/admin/vouchers/'.$voucher->id.'/toggle')->assertSessionHas('status');
        $this->assertFalse($voucher->fresh()->is_active);

        // Delete unused voucher
        $this->actingAs($this->owner)->delete('/admin/vouchers/'.$voucher->id)->assertRedirect('/admin/vouchers');
        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
    }

    public function test_preview_endpoint_validates_and_calculates_all_voucher_types(): void
    {
        $this->addCartItem($this->buyer, 2); // subtotal = 200,000

        Voucher::create([
            'code' => 'PCT25CAP40',
            'name' => 'Giảm 25% tối đa 40k',
            'type' => Voucher::TYPE_PERCENT,
            'value' => '25.00',
            'max_discount' => '40000.00',
            'min_order_amount' => '100000.00',
            'is_active' => true,
        ]);

        Voucher::create([
            'code' => 'FREESHIPALL',
            'name' => 'Miễn 100% ship',
            'type' => Voucher::TYPE_FREESHIP,
            'value' => null,
            'min_order_amount' => '50000.00',
            'is_active' => true,
        ]);

        Voucher::create([
            'code' => 'FREESHIP15K',
            'name' => 'Giảm 15k ship',
            'type' => Voucher::TYPE_FREESHIP,
            'value' => '15000.00',
            'min_order_amount' => '0',
            'is_active' => true,
        ]);

        Voucher::create([
            'code' => 'MIN500K',
            'name' => 'Đơn từ 500k',
            'type' => Voucher::TYPE_FIXED,
            'value' => '50000.00',
            'min_order_amount' => '500000.00',
            'is_active' => true,
        ]);

        Voucher::create([
            'code' => 'EXPIRED1',
            'name' => 'Hết hạn',
            'type' => Voucher::TYPE_FIXED,
            'value' => '10000.00',
            'expires_at' => now()->subMinute(),
            'is_active' => true,
        ]);

        $this->actingAs($this->buyer);

        // Checkout page shows available eligible & ineligible vouchers (excludes expired)
        $this->get('/checkout')
            ->assertOk()
            ->assertSee('PCT25CAP40')
            ->assertSee('FREESHIPALL')
            ->assertSee('MIN500K')
            ->assertDontSee('EXPIRED1');

        // Percent with cap: 25% of 200k = 50k, capped at 40k
        $this->postJson('/checkout/voucher', [
            'code' => 'pct25cap40',
            'shipping_method_id' => $this->shippingMethodId,
        ])->assertOk()->assertJson([
            'ok' => true,
            'code' => 'PCT25CAP40',
            'discount_cents' => 4000000,
            'discount_decimal' => '40000.00',
        ]);

        // Full freeship: reduces 30,000 shipping fee completely
        $this->postJson('/checkout/voucher', [
            'code' => 'FREESHIPALL',
            'shipping_method_id' => $this->shippingMethodId,
        ])->assertOk()->assertJson([
            'ok' => true,
            'discount_cents' => 3000000,
            'discount_decimal' => '30000.00',
        ]);

        // Capped freeship: reduces 15,000 out of 30,000 shipping fee
        $this->postJson('/checkout/voucher', [
            'code' => 'FREESHIP15K',
            'shipping_method_id' => $this->shippingMethodId,
        ])->assertOk()->assertJson([
            'ok' => true,
            'discount_cents' => 1500000,
            'discount_decimal' => '15000.00',
        ]);

        // Min order not met
        $this->postJson('/checkout/voucher', [
            'code' => 'MIN500K',
            'shipping_method_id' => $this->shippingMethodId,
        ])->assertStatus(422)->assertJson(['ok' => false]);

        // Expired
        $this->postJson('/checkout/voucher', [
            'code' => 'EXPIRED1',
            'shipping_method_id' => $this->shippingMethodId,
        ])->assertStatus(422)->assertJson(['ok' => false]);

        // Unknown
        $this->postJson('/checkout/voucher', [
            'code' => 'DOESNOTEXIST',
            'shipping_method_id' => $this->shippingMethodId,
        ])->assertStatus(422)->assertJson(['ok' => false]);
    }

    public function test_checkout_applies_voucher_records_usage_and_prevents_reuse_or_deletion(): void
    {
        $this->addCartItem($this->buyer, 2); // subtotal = 200,000, shipping = 30,000

        $voucher = Voucher::create([
            'code' => 'SAVE35K',
            'name' => 'Giảm 35k',
            'type' => Voucher::TYPE_FIXED,
            'value' => '35000.00',
            'min_order_amount' => '100000.00',
            'usage_limit' => 2,
            'per_user_limit' => 1,
            'is_active' => true,
        ]);

        $payload = $this->checkoutPayload($this->buyer, [
            'voucher_code' => 'save35k',
            'quoted_discount' => '35000.00',
        ]);

        // Stale quoted_discount rejected
        $this->actingAs($this->buyer)
            ->post('/checkout', array_replace($payload, ['quoted_discount' => '50000.00']))
            ->assertSessionHasErrors('voucher_code');
        $this->assertDatabaseCount('orders', 0);

        // Valid checkout succeeds: 200,000 + 30,000 - 35,000 = 195,000
        $this->actingAs($this->buyer)
            ->post('/checkout', $payload)
            ->assertSessionHasNoErrors();

        $order = DB::table('orders')->sole();
        $this->assertSame('195000.00', number_format((float) $order->total_amount, 2, '.', ''));
        $this->assertSame('35000.00', number_format((float) $order->discount_amount, 2, '.', ''));
        $this->assertSame('SAVE35K', $order->voucher_code);
        $this->assertSame($voucher->id, (int) $order->voucher_id);

        // Replay with same checkout_key does not double-count voucher usage
        $this->actingAs($this->buyer)
            ->post('/checkout', $payload)
            ->assertRedirect('/orders/'.$order->order_code);

        $this->assertSame(1, $voucher->fresh()->used_count);
        $this->assertDatabaseCount('voucher_usages', 1);

        // Order detail page shows voucher code & discount
        $this->actingAs($this->buyer)
            ->get('/orders/'.$order->order_code)
            ->assertOk()
            ->assertSee('SAVE35K')
            ->assertSee('-35.000 đ');

        // Same buyer cannot reuse per_user_limit=1 voucher
        $this->addCartItem($this->buyer, 1);
        $this->actingAs($this->buyer)
            ->post('/checkout', $this->checkoutPayload($this->buyer, [
                'voucher_code' => 'SAVE35K',
                'quoted_discount' => '35000.00',
            ]))
            ->assertSessionHasErrors('voucher_code');

        // Admin cannot delete a voucher that already has usages
        $this->actingAs($this->owner)
            ->delete('/admin/vouchers/'.$voucher->id)
            ->assertSessionHas('error');
        $this->assertDatabaseHas('vouchers', ['id' => $voucher->id]);
    }

    public function test_global_usage_limit_blocks_second_buyer_and_cancellation_releases_quota(): void
    {
        $otherBuyer = User::factory()->create();
        $this->addCartItem($this->buyer, 1); // 100,000
        $this->addCartItem($otherBuyer, 1);  // 100,000

        $voucher = Voucher::create([
            'code' => 'ONLYONE',
            'name' => 'Chỉ 1 lượt',
            'type' => Voucher::TYPE_FREESHIP,
            'value' => null,
            'usage_limit' => 1,
            'per_user_limit' => 1,
            'is_active' => true,
        ]);

        // Buyer 1 takes the single slot (total = 100,000 + 30,000 - 30,000 = 100,000)
        $this->actingAs($this->buyer)
            ->post('/checkout', $this->checkoutPayload($this->buyer, [
                'voucher_code' => 'ONLYONE',
                'quoted_discount' => '30000.00',
            ]))
            ->assertSessionHasNoErrors();

        $order = DB::table('orders')->sole();
        $this->assertSame('100000.00', number_format((float) $order->total_amount, 2, '.', ''));
        $this->assertSame(1, $voucher->fresh()->used_count);

        // Buyer 2 is blocked because global usage_limit is exhausted
        $this->actingAs($otherBuyer)
            ->post('/checkout', $this->checkoutPayload($otherBuyer, [
                'voucher_code' => 'ONLYONE',
                'quoted_discount' => '30000.00',
            ]))
            ->assertSessionHasErrors('voucher_code');
        $this->assertDatabaseCount('orders', 1);

        // Admin cancels Buyer 1's order -> voucher quota is released
        $this->actingAs($this->owner)
            ->patch('/admin/sales/'.$order->order_code, [
                'action' => 'cancel',
                'event_note' => 'Khách yêu cầu hủy',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $voucher->fresh()->used_count);
        $this->assertNotNull(DB::table('voucher_usages')->where('order_id', $order->id)->value('released_at'));

        // Now Buyer 2 CAN use the voucher!
        $this->actingAs($otherBuyer)
            ->post('/checkout', $this->checkoutPayload($otherBuyer, [
                'voucher_code' => 'ONLYONE',
                'quoted_discount' => '30000.00',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $voucher->fresh()->used_count);
        $this->assertDatabaseCount('orders', 2);
    }
}
