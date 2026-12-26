<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\RecentlyViewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecentlyViewedTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_viewing_products_records_recency_order_without_duplicates_and_excludes_current_on_pdp(): void
    {
        $p1 = Product::create(['stock_code' => 'RV-01', 'name' => 'Cốc sứ trắng', 'unit_price' => 45000, 'is_active' => true]);
        $p2 = Product::create(['stock_code' => 'RV-02', 'name' => 'Bàn chải tre', 'unit_price' => 30000, 'is_active' => true]);
        $p3 = Product::create(['stock_code' => 'RV-03', 'name' => 'Khăn mặt sợi tre', 'unit_price' => 55000, 'is_active' => true]);

        $this->get(route('products.show', $p1->id))->assertOk()->assertDontSee('Sản phẩm đã xem gần đây');
        $this->get(route('products.show', $p2->id))->assertOk()->assertSee('Sản phẩm đã xem gần đây')->assertSee('Cốc sứ trắng');
        $this->get(route('products.show', $p3->id))->assertOk();
        // Viewing p1 again moves p1 to the front without duplicating
        $this->get(route('products.show', $p1->id))->assertOk();

        $this->assertSame([$p1->id, $p3->id, $p2->id], session(RecentlyViewed::SESSION_KEY));

        $home = $this->get(route('home'))->assertOk()->assertSee('Sản phẩm đã xem gần đây');
        $html = $home->getContent();
        $sectionStart = strpos($html, 'id="recently-viewed-title"');
        $this->assertNotFalse($sectionStart);
        $slice = substr($html, $sectionStart);
        $this->assertLessThan(strpos($slice, 'Khăn mặt sợi tre'), strpos($slice, 'Cốc sứ trắng'));
        $this->assertLessThan(strpos($slice, 'Bàn chải tre'), strpos($slice, 'Khăn mặt sợi tre'));
    }

    public function test_recently_viewed_caps_at_max_items_and_hides_inactive_products(): void
    {
        $products = [];
        for ($i = 1; $i <= 10; $i++) {
            $products[] = Product::create([
                'stock_code' => 'RV-CAP-'.$i,
                'name' => 'Sản phẩm xem '.$i,
                'unit_price' => 10000 * $i,
                'is_active' => true,
            ]);
        }

        foreach ($products as $product) {
            $this->get(route('products.show', $product->id))->assertOk();
        }

        $stored = session(RecentlyViewed::SESSION_KEY);
        $this->assertCount(RecentlyViewed::MAX_ITEMS, $stored);
        $this->assertSame($products[9]->id, $stored[0]);
        $this->assertNotContains($products[0]->id, $stored);

        // Hiding a viewed product removes it from displayed recently viewed list
        $products[9]->update(['is_active' => false]);
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Sản phẩm xem 10')
            ->assertSee('Sản phẩm xem 9');
    }

    public function test_user_can_clear_recently_viewed_history(): void
    {
        $p1 = Product::create(['stock_code' => 'RV-CLR-1', 'name' => 'Đèn ngủ nhỏ', 'unit_price' => 95000, 'is_active' => true]);
        $this->get(route('products.show', $p1->id))->assertOk();
        $this->assertSame([$p1->id], session(RecentlyViewed::SESSION_KEY));

        $this->from(route('home'))
            ->delete(route('recently-viewed.clear'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Đã xóa lịch sử sản phẩm đã xem.');

        $this->assertNull(session(RecentlyViewed::SESSION_KEY));
        $this->get(route('home'))->assertOk()->assertDontSee('Sản phẩm đã xem gần đây');
    }
}
