<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_guests_and_non_owners_cannot_delete_products(): void
    {
        $product = Product::factory()->create(['stock_code' => 'XP-01']);

        $this->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('login'));

        $customer = User::factory()->create(['is_owner' => false]);
        $this->actingAs($customer)
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_owner_can_delete_product_from_admin_list(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::factory()->create([
            'stock_code' => 'XP-01',
            'name' => 'Xà phòng rửa tay',
            'unit_price' => '18000.00',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Xóa')
            ->assertSee('data-delete-modal', false)
            ->assertSee(route('admin.products.destroy', $product), false);

        $this->actingAs($owner)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã xóa sản phẩm "Xà phòng rửa tay".');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);

        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Đã xóa sản phẩm &quot;Xà phòng rửa tay&quot;.', false)
            ->assertSee('Chưa có sản phẩm nào')
            ->assertDontSee('XP-01');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Xà phòng rửa tay')
            ->assertDontSee('XP-01');
    }
}
