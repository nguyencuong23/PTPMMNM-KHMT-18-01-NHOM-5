<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    private function createCustomer(string $suffix = '1', string $name = 'Khách Hàng'): User
    {
        return User::factory()->create([
            'name' => $name,
            'username' => 'buyer'.$suffix,
            'email' => 'buyer'.$suffix.'@example.com',
            'is_owner' => false,
        ]);
    }

    private function createProduct(string $code = 'RV-01', string $name = 'Bình giữ nhiệt', string $price = '150000', bool $active = true): Product
    {
        $product = Product::create([
            'stock_code' => $code,
            'name' => $name,
            'unit_price' => $price,
            'is_active' => $active,
        ]);
        $product->skus()->where('is_primary', true)->update(['stock' => 10, 'is_active' => true]);

        return $product->fresh('skus');
    }

    private function createOrderFor(User $user, Product $product, ?string $status = 'pending'): Order
    {
        $order = Order::create([
            'order_code' => 'DH-'.strtoupper(Str::random(10)),
            'user_id' => $user->id,
            'total_amount' => $product->unit_price,
            'ordered_at' => now(),
            'status' => $status,
            'shipping_status' => $status === 'cancelled' ? 'cancelled' : 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'stock_code' => $product->stock_code,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => $product->unit_price,
        ]);

        return $order;
    }

    public function test_guests_cannot_submit_update_or_delete_reviews_but_can_read_them(): void
    {
        $buyer = $this->createCustomer('1', 'Nguyễn Minh');
        $product = $this->createProduct();
        $this->createOrderFor($buyer, $product, 'pending');

        $review = ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'rating' => 5,
            'comment' => 'Sản phẩm rất tốt, đóng gói cẩn thận.',
        ]);

        $this->get(route('products.show', $product->id))
            ->assertOk()
            ->assertSee('Nguyễn Minh')
            ->assertSee('Đã mua hàng')
            ->assertSee('Sản phẩm rất tốt, đóng gói cẩn thận.')
            ->assertSee('Đăng nhập để đánh giá');

        $this->post(route('products.reviews.store', $product->id), [
            'rating' => 5,
            'comment' => 'Nội dung đánh giá hợp lệ dài hơn 10 ký tự.',
        ])->assertRedirect(route('login'));

        $this->put(route('reviews.update', $review), [
            'rating' => 4,
            'comment' => 'Thử sửa khi chưa đăng nhập.',
        ])->assertRedirect(route('login'));

        $this->delete(route('reviews.destroy', $review))
            ->assertRedirect(route('login'));
    }

    public function test_customer_who_has_not_purchased_product_cannot_review(): void
    {
        $user = $this->createCustomer();
        $product = $this->createProduct();

        $this->actingAs($user)
            ->get(route('products.show', $product->id))
            ->assertOk()
            ->assertDontSee('Viết đánh giá của bạn')
            ->assertSee('Chỉ khách hàng đã đặt mua sản phẩm này');

        $this->actingAs($user)
            ->post(route('products.reviews.store', $product->id), [
                'rating' => 5,
                'comment' => 'Chưa mua nhưng cố gửi đánh giá lên máy chủ.',
            ])
            ->assertRedirect(route('products.show', $product->id).'#danh-gia')
            ->assertSessionHas('error');

        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_customer_with_only_cancelled_failed_or_approved_cancellation_order_cannot_review(): void
    {
        $product = $this->createProduct();

        $cancelledBuyer = $this->createCustomer('c1');
        $this->createOrderFor($cancelledBuyer, $product, 'cancelled');

        $failedBuyer = $this->createCustomer('c2');
        $this->createOrderFor($failedBuyer, $product, 'delivery_failed');

        $approvedCancelBuyer = $this->createCustomer('c3');
        $approvedOrder = $this->createOrderFor($approvedCancelBuyer, $product, 'pending');
        DB::table('order_cancellations')->insert([
            'order_id' => $approvedOrder->id,
            'reason' => 'Đặt nhầm',
            'status' => 'approved',
            'requested_at' => now(),
        ]);

        foreach ([$cancelledBuyer, $failedBuyer, $approvedCancelBuyer] as $buyer) {
            $this->actingAs($buyer)
                ->post(route('products.reviews.store', $product->id), [
                    'rating' => 4,
                    'comment' => 'Đơn đã hủy nên không được phép đánh giá.',
                ])
                ->assertRedirect(route('products.show', $product->id).'#danh-gia')
                ->assertSessionHas('error');
        }

        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_verified_buyer_can_create_review_and_cannot_create_duplicate(): void
    {
        $buyer = $this->createCustomer('ok', 'Trần Lan');
        $product = $this->createProduct();
        $this->createOrderFor($buyer, $product, 'pending');

        $this->actingAs($buyer)
            ->get(route('products.show', $product->id))
            ->assertOk()
            ->assertSee('Viết đánh giá của bạn');

        $this->actingAs($buyer)
            ->post(route('products.reviews.store', $product->id), [
                'rating' => 5,
                'comment' => '  Chất lượng rất ổn áp, giao nhanh và đúng mô tả!  ',
            ])
            ->assertRedirect(route('products.show', $product->id).'#danh-gia')
            ->assertSessionHas('status', 'Cảm ơn bạn đã gửi đánh giá sản phẩm.');

        $this->assertDatabaseHas('product_reviews', [
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'rating' => 5,
            'comment' => 'Chất lượng rất ổn áp, giao nhanh và đúng mô tả!',
        ]);

        // Duplicate second review attempt is rejected
        $this->actingAs($buyer)
            ->post(route('products.reviews.store', $product->id), [
                'rating' => 3,
                'comment' => 'Thử gửi thêm đánh giá thứ hai cho cùng sản phẩm.',
            ])
            ->assertRedirect(route('products.show', $product->id).'#danh-gia')
            ->assertSessionHas('error');

        $this->assertDatabaseCount('product_reviews', 1);

        // Homepage card shows rating summary
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('5,0')
            ->assertSee('(1)');
    }

    public function test_review_validation_blocks_invalid_rating_comment_and_escapes_xss(): void
    {
        $buyer = $this->createCustomer();
        $product = $this->createProduct();
        $this->createOrderFor($buyer, $product, 'confirmed');

        // Rating out of range (0 and 6) + whitespace-only comment
        $this->actingAs($buyer)
            ->post(route('products.reviews.store', $product->id), [
                'rating' => 0,
                'comment' => '         ',
            ])
            ->assertRedirect(route('products.show', $product->id).'#danh-gia')
            ->assertSessionHasErrors(['rating', 'comment']);

        $this->actingAs($buyer)
            ->post(route('products.reviews.store', $product->id), [
                'rating' => 6,
                'comment' => 'Quá ngắn',
            ])
            ->assertRedirect(route('products.show', $product->id).'#danh-gia')
            ->assertSessionHasErrors(['rating', 'comment']);

        $this->actingAs($buyer)
            ->post(route('products.reviews.store', $product->id), [
                'rating' => 4,
                'comment' => str_repeat('a', 1001),
            ])
            ->assertRedirect(route('products.show', $product->id).'#danh-gia')
            ->assertSessionHasErrors(['comment']);

        // XSS payload is saved safely and escaped in Blade output
        $xssComment = '<script>alert("xss")</script> Dùng rất tốt và bền.';
        $this->actingAs($buyer)
            ->post(route('products.reviews.store', $product->id), [
                'rating' => 4,
                'comment' => $xssComment,
            ])
            ->assertRedirect(route('products.show', $product->id).'#danh-gia')
            ->assertSessionHas('status');

        $this->get(route('products.show', $product->id))
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_buyer_can_edit_and_delete_own_review_and_others_get_403(): void
    {
        $alice = $this->createCustomer('a', 'Alice');
        $bob = $this->createCustomer('b', 'Bob');
        $product = $this->createProduct();
        $this->createOrderFor($alice, $product, 'completed');

        $review = ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $alice->id,
            'rating' => 4,
            'comment' => 'Đánh giá ban đầu khá ổn áp.',
        ]);

        // Bob cannot update (even with invalid payload) or delete Alice's review
        $this->actingAs($bob)
            ->put(route('reviews.update', $review), [
                'rating' => 1,
                'comment' => '',
            ])
            ->assertForbidden();

        $this->actingAs($bob)
            ->delete(route('reviews.destroy', $review))
            ->assertForbidden();

        // Alice updates her review
        $this->actingAs($alice)
            ->put(route('reviews.update', $review), [
                'rating' => 5,
                'comment' => 'Sau một tuần dùng thấy rất đáng tiền!',
            ])
            ->assertRedirect(route('products.show', $product->id).'#danh-gia')
            ->assertSessionHas('status', 'Đã cập nhật đánh giá của bạn.');

        $this->assertDatabaseHas('product_reviews', [
            'id' => $review->id,
            'rating' => 5,
            'comment' => 'Sau một tuần dùng thấy rất đáng tiền!',
        ]);

        // Alice deletes her review
        $this->actingAs($alice)
            ->delete(route('reviews.destroy', $review))
            ->assertRedirect(route('products.show', $product->id).'#danh-gia')
            ->assertSessionHas('status', 'Đã xóa đánh giá của bạn.');

        $this->assertDatabaseMissing('product_reviews', ['id' => $review->id]);
    }

    public function test_star_rating_filter_and_summary_calculation(): void
    {
        $product = $this->createProduct();
        $u1 = $this->createCustomer('f1', 'Người Một');
        $u2 = $this->createCustomer('f2', 'Người Hai');

        ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $u1->id,
            'rating' => 5,
            'comment' => 'Tuyệt vời năm sao luôn nhé!',
        ]);
        ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $u2->id,
            'rating' => 3,
            'comment' => 'Bình thường tạm ổn trong tầm giá.',
        ]);

        // Average of 5 and 3 is 4,0
        $this->get(route('products.show', $product->id))
            ->assertOk()
            ->assertSee('4,0')
            ->assertSee('2 đánh giá')
            ->assertSee('Tuyệt vời năm sao luôn nhé!')
            ->assertSee('Bình thường tạm ổn trong tầm giá.');

        // Filter 5 stars
        $this->get(route('products.show', ['id' => $product->id, 'rating' => 5]))
            ->assertOk()
            ->assertSee('Tuyệt vời năm sao luôn nhé!')
            ->assertDontSee('Bình thường tạm ổn trong tầm giá.');

        // Filter 1 star -> empty message
        $this->get(route('products.show', ['id' => $product->id, 'rating' => 1]))
            ->assertOk()
            ->assertSee('Chưa có đánh giá 1 sao nào cho sản phẩm này.');
    }

    public function test_out_of_range_review_page_redirects_and_hidden_product_review_change_avoids_404(): void
    {
        $product = $this->createProduct();
        $buyer = $this->createCustomer('p1', 'Khách Hàng');
        $review = ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'rating' => 5,
            'comment' => 'Sản phẩm dùng rất tốt và bền đẹp.',
        ]);

        $this->get(route('products.show', ['id' => $product->id, 'review_page' => 99]))
            ->assertRedirect(route('products.show', $product->id).'#danh-gia');

        $product->update(['is_active' => false]);

        $this->actingAs($buyer)
            ->put(route('reviews.update', $review), [
                'rating' => 4,
                'comment' => 'Cập nhật lại đánh giá sau khi dùng thêm.',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHas('status');

        $this->actingAs($buyer)
            ->delete(route('reviews.destroy', $review))
            ->assertRedirect(route('home'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('product_reviews', ['id' => $review->id]);
    }
}
