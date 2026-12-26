<?php

namespace Tests\Feature;

use App\Http\Controllers\CompareController;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompareTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_empty_compare_page_renders_empty_state(): void
    {
        $this->get(route('compare.index'))
            ->assertOk()
            ->assertSee('So sánh sản phẩm')
            ->assertSee('Chưa có sản phẩm nào trong bảng so sánh');
    }

    public function test_user_can_toggle_up_to_three_products_and_fourth_is_blocked(): void
    {
        $products = [];
        for ($i = 1; $i <= 4; $i++) {
            $products[] = Product::create([
                'stock_code' => 'CMP-0'.$i,
                'name' => 'Sản phẩm so sánh '.$i,
                'unit_price' => 25000 * $i,
                'is_active' => true,
            ]);
        }

        foreach (array_slice($products, 0, 3) as $p) {
            $this->from(route('home'))
                ->post(route('compare.toggle', $p->id))
                ->assertRedirect(route('home'))
                ->assertSessionHas('status');
        }

        $this->assertSame(
            [$products[0]->id, $products[1]->id, $products[2]->id],
            session(CompareController::SESSION_KEY)
        );

        // 4th product is rejected with clear error
        $this->from(route('home'))
            ->post(route('compare.toggle', $products[3]->id))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', 'Chỉ có thể so sánh tối đa 3 sản phẩm cùng lúc.');

        $this->assertCount(3, session(CompareController::SESSION_KEY));

        // Toggling an existing product removes it
        $this->from(route('home'))
            ->post(route('compare.toggle', $products[1]->id))
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Đã bỏ sản phẩm khỏi danh sách so sánh.');

        $this->assertSame([$products[0]->id, $products[2]->id], session(CompareController::SESSION_KEY));
    }

    public function test_compare_rejects_hidden_or_missing_product_and_prunes_hidden_on_view(): void
    {
        $active = Product::create(['stock_code' => 'CMP-ACT', 'name' => 'Cốc gốm', 'unit_price' => 60000, 'is_active' => true]);
        $hidden = Product::create(['stock_code' => 'CMP-HID', 'name' => 'Sản phẩm ẩn', 'unit_price' => 50000, 'is_active' => false]);

        $this->from(route('home'))
            ->post(route('compare.toggle', $hidden->id))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', 'Sản phẩm không tồn tại hoặc đã ngừng bán.');

        $this->from(route('home'))
            ->post(route('compare.toggle', 999999))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', 'Sản phẩm không tồn tại hoặc đã ngừng bán.');

        // Add active product, then hide it and open /compare -> automatically pruned
        $this->post(route('compare.toggle', $active->id));
        $active->update(['is_active' => false]);

        $this->get(route('compare.index'))
            ->assertOk()
            ->assertSee('Chưa có sản phẩm nào trong bảng so sánh');

        $this->assertSame([], session(CompareController::SESSION_KEY));
    }

    public function test_compare_page_displays_prices_ratings_and_supports_remove_and_clear(): void
    {
        $user = User::factory()->create();
        $p1 = Product::create(['stock_code' => 'CMP-R1', 'name' => 'Bàn chải tre cao cấp', 'unit_price' => 35000, 'is_active' => true]);
        $p2 = Product::create(['stock_code' => 'CMP-R2', 'name' => 'Kem đánh răng bạc hà', 'unit_price' => 48000, 'is_active' => true]);

        ProductReview::create([
            'product_id' => $p1->id,
            'user_id' => $user->id,
            'rating' => 5,
            'comment' => 'Rất tốt và lông bàn chải mềm mại.',
        ]);

        $this->post(route('compare.toggle', $p1->id));
        $this->post(route('compare.toggle', $p2->id));

        // Floating compare bar appears on homepage
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('So sánh ngay');

        // Compare table shows both products and rating
        $this->get(route('compare.index'))
            ->assertOk()
            ->assertSee('Bàn chải tre cao cấp')
            ->assertSee('Kem đánh răng bạc hà')
            ->assertSee('CMP-R1')
            ->assertSee('CMP-R2')
            ->assertSee('5,0/5 (1)')
            ->assertSee('Chưa có đánh giá');

        // Remove single item
        $this->delete(route('compare.destroy', $p1->id))
            ->assertRedirect(route('compare.index'))
            ->assertSessionHas('status', 'Đã bỏ sản phẩm khỏi bảng so sánh.');

        $this->assertSame([$p2->id], session(CompareController::SESSION_KEY));

        // Clear all
        $this->from(route('compare.index'))
            ->delete(route('compare.clear'))
            ->assertRedirect(route('compare.index'))
            ->assertSessionHas('status', 'Đã xóa danh sách so sánh.');

        $this->assertNull(session(CompareController::SESSION_KEY));
    }
}
