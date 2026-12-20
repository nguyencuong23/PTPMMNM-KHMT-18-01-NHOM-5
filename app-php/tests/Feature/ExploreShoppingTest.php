<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExploreShoppingTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        config(['living' => ['kitchen' => ['ABSENT' => 'jar', '21527' => 'teapot', 'HIDDEN' => 'bowl', 'DISABLED' => 'box']]]);
        $this->product = Product::factory()->create(['stock_code' => '21527', 'unit_price' => '1000.50']);
        $this->product->skus()->update(['stock' => 2]);
    }

    public function test_buyer_can_return_to_the_apartment_without_accepting_an_external_destination(): void
    {
        $user = User::factory()->create(['password' => bcrypt('pass-for-test'), 'is_owner' => false]);
        $credentials = ['login' => $user->email, 'password' => 'pass-for-test'];
        $this->post(route('login.store'), $credentials + ['living' => '21527'])
            ->assertRedirect(route('explore.3d', ['sku' => '21527']));
        auth()->logout();
        $this->post(route('login.store'), $credentials + ['living' => 'https://example.invalid'])
            ->assertRedirect(route('home'));
    }

    public function test_scene_only_maps_public_products_and_preserves_anchor_indices_and_verified_skus(): void
    {
        Product::factory()->create(['stock_code' => 'HIDDEN', 'is_active' => false]);
        $disabled = Product::factory()->create(['stock_code' => 'DISABLED']);
        $disabled->skus()->update(['is_active' => false]);
        $this->product->skus()->create(['code' => 'ALT', 'label' => 'Hộp', 'unit_price' => 3000, 'stock' => null]);
        $items = $this->get(route('explore.3d'))->assertOk()->viewData('items');
        $this->assertCount(1, $items);
        $this->assertSame(1, $items[0]['index']);
        $this->assertSame('21527', $items[0]['code']);
        $this->assertSame(1000.5, $items[0]['price']);
        $this->assertCount(2, $items[0]['skus']);
        $this->assertFalse($items[0]['imageVerified']);
        $this->assertFalse($items[0]['skus'][1]['canBuy']);
    }

    public function test_real_cart_accepts_two_skus_updates_mini_cart_and_rejects_invalid_values(): void
    {
        $first = $this->product->skus()->firstOrFail();
        $second = $this->product->skus()->create(['code' => 'SECOND', 'label' => 'Bộ hai', 'stock' => 3, 'unit_price' => 1500]);
        $url = route('cart.add', $this->product);
        $this->postJson($url, ['sku_id' => $first->id])->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->postJson($url, ['sku_id' => $first->id, 'quantity' => 2, 'quoted_price' => '1000.50'])
            ->assertOk()->assertJsonPath('quantity', 2)->assertJsonPath('ok', true);
        $mini = $this->postJson($url, ['sku_id' => $second->id, 'quantity' => 1])->assertOk()
            ->assertJsonPath('quantity', 3)->json('miniCart');
        $this->assertStringContainsString('Bộ hai', $mini);
        $this->postJson($url, ['sku_id' => $first->id])->assertUnprocessable();
        $this->postJson($url, ['sku_id' => $second->id, 'quoted_price' => '1.25'])->assertUnprocessable();
        $this->postJson($url, ['sku_id' => $second->id, 'quantity' => 0])->assertJsonValidationErrors('quantity');
        $this->product->skus()->whereKey($second->id)->update(['stock' => 0]);
        $this->postJson($url, ['sku_id' => $second->id])->assertUnprocessable();
        $this->assertDatabaseHas('cart_items', ['sku_id' => $first->id, 'quantity' => 2]);
        $this->assertDatabaseHas('cart_items', ['sku_id' => $second->id, 'quantity' => 1]);
    }

    public function test_python_results_link_mapped_items_and_fall_back_to_catalog_links(): void
    {
        $mapped = Product::factory()->create(['stock_code' => '21535']);
        $other = Product::factory()->create(['stock_code' => 'OTHER']);
        $mapped->skus()->update(['stock' => 3]);
        $other->skus()->update(['stock' => 0]);
        $other->skus()->create(['code' => 'OTHER-2', 'label' => 'Bộ hai', 'stock' => 2, 'unit_price' => 1500]);
        Product::factory()->create(['stock_code' => 'EMPTY'])->skus()->update(['stock' => 0]);
        config(['living.kitchen' => ['21527' => 'teapot', '21535' => 'jug']]);
        Product::factory()->create(['stock_code' => 'HIDDEN'])->skus()->update(['stock' => 3, 'is_active' => false]);
        Product::factory()->create(['stock_code' => 'ZERO'])->skus()->update(['stock' => 3, 'unit_price' => 0]);
        Http::fakeSequence()->push(['codes' => ['EMPTY', 'HIDDEN', 'ZERO', '21535', 'OTHER']])->push(['codes' => []])->push([], 503);
        $route = route('explore.related', $this->product->id);
        $this->getJson($route)->assertOk()->assertJsonPath('available', true)
            ->assertJsonPath('items.0.code', '21535')->assertJsonPath('items.0.url', route('products.show', $mapped))
            ->assertJsonPath('items.1.code', null)->assertJsonPath('items.1.url', route('products.show', $other));
        $this->getJson($route)->assertOk()->assertJson(['available' => true, 'items' => []]);
        $this->getJson($route)->assertOk()->assertJson(['available' => false, 'items' => []]);
        $this->getJson(route('explore.related', $other))->assertNotFound();
    }
}
