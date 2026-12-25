<?php

namespace Tests\Feature;

use App\Jobs\TrainRecommendations;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecommendationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_pair_detail_validates_responses_and_handles_outages(): void
    {
        $valid = ['invoices' => ['A1'], 'first_total' => 1, 'second_total' => 2];
        Http::fakeSequence()->push($valid)->push([], 404)->push(['invalid'])->pushFailedConnection();
        $api = app(\App\Services\Recommender::class);
        $pending = $api->startDetail('A', 'B');
        $this->assertSame($valid, $pending());
        $this->assertSame([], $api->detail('A', 'B'));
        $this->assertNull($api->detail('A', 'B'));
        $this->assertNull($api->detail('A', 'B'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        new Product;
        Product::created(function ($product) {
            $product->skus()->update(['stock' => 999]);
        });
    }

    public function test_request_returns_before_training_and_rejects_duplicates(): void
    {
        $url = '/admin/recommendations';
        Http::fake();
        $this->actingAs(User::factory()->create(['is_owner' => true]));
        $this->post($url, ['source' => 'all'])->assertRedirect($url);
        $this->getJson($url.'/progress')->assertJsonPath('stage', 'queued');
        $this->post($url, ['source' => 'demo'])->assertSessionHas('error');
        $this->assertDatabaseCount('jobs', 1);
        $queue = config('queue.connections.recommendations.queue');
        $this->assertDatabaseHas('jobs', ['queue' => $queue]);
        config(['queue.connections.recommendations.queue' => 'other-machine']);
        $this->getJson($url.'/progress')->assertJsonPath('stage', 'finished');
        config(['queue.connections.recommendations.queue' => $queue]);
        Http::assertNothingSent();
        $this->travel(121)->seconds();
        $this->getJson($url.'/progress')->assertJsonPath('stage', 'finished');
        $this->get($url)->assertSee('Yêu cầu đã hết hạn');
        $this->artisan('queue:work recommendations --once')->assertSuccessful();
        $this->assertDatabaseCount('failed_jobs', 1);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/train'));
    }

    public function test_timeout_releases_the_queue_and_displays_a_retry_message(): void
    {
        config(['queue.connections.recommendations.driver' => 'sync']);
        Http::fake(['*/train' => Http::failedConnection(), '*/pairs*' => Http::response([], 503)]);
        $this->artisan('demo:seed-invoices')->assertSuccessful();
        $this->actingAs(User::factory()->create(['is_owner' => true]))
            ->post('/admin/recommendations', ['source' => 'demo'])->assertRedirect();
        $this->get('/admin/recommendations')->assertSee('hết thời gian chờ Python');
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/publish/'));
        $this->getJson('/admin/recommendations/progress')->assertJsonPath('stage', 'finished');
    }

    public function test_only_owner_can_train_with_selected_history(): void
    {
        config(['queue.connections.recommendations.driver' => 'sync']);
        $url = '/admin/recommendations';
        $this->actingAs(User::factory()->create())->post($url)->assertForbidden();
        $this->post($url.'/evaluate')->assertForbidden();
        $this->get($url)->assertForbidden();
        $this->getJson($url.'/progress')->assertForbidden();
        $this->get($url.'/pair?first=A&second=B')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_owner' => true]));
        $this->post($url, ['source' => 'other', 'until' => 'invalid'])->assertSessionHasErrors(['source', 'until']);
        $this->artisan('demo:seed-invoices')->assertSuccessful();
        Http::fake(fn ($request) => str_contains($request->url(), '/publish/')
            ? Http::response(['run_id' => basename($request->url())]) : Http::response([
                'run_id' => $request['run_id'], 'until' => $request['until'],
                'source' => $request['source'], 'invoices' => count((array) $request['invoices']),
            ]));
        $this->post($url, ['source' => 'imported'])->assertRedirect();
        $this->assertStringContainsString('Không có hóa đơn', cache(TrainRecommendations::key('result.'.session('recommendation_run')))['error']);
        Http::assertNothingSent();
        foreach (['1234', 'C1234'] as $code) {
            $invoice = Invoice::create(['invoice_no' => $code, 'invoice_date' => '2011-01-01']);
            $invoice->items()->create(['stock_code' => '1001', 'quantity' => 3, 'unit_price' => 10]);
        }
        foreach (['demo' => 10, 'imported' => 1, 'all' => 11] as $source => $count) {
            $this->post($url, compact('source'))->assertSessionHas('status');
            Http::assertSent(fn ($request) => ($request['source'] ?? null) === $source && count((array) $request['invoices']) === $count);
        }
        $this->post($url, ['source' => 'all', 'until' => '2010-01-06'])->assertSessionHas('status');
        Http::assertSent(fn ($request) => ($request['source'] ?? null) === 'imported'
            && $request['sold']['1001'] === 3 && $request['invoices']['1234'] === ['1001']);
        Http::assertSent(fn ($request) => ($request['until'] ?? null) === '2010-01-06' && count((array) $request['invoices']) === 6);
    }

    public function test_cart_filters_before_limiting_and_handles_failed_service(): void
    {
        $user = User::factory()->create();
        foreach (['A', 'H', 'X', 'Y', 'Z', 'W'] as $code) {
            $product = Product::factory()->create(['stock_code' => $code, 'is_active' => $code !== 'H']);
            if ($code === 'W') {
                $product->skus()->update(['stock' => 0]);
            }
            if ($code === 'A') {
                $user->cartItems()->create(['product_id' => $product->id, 'sku_id' => $product->skus()->first()->id, 'quantity' => 2]);
            }
        }
        Http::fakeSequence()->push([
            'codes' => ['A', 'H', 'missing', 'W', 'Y', 'Y', 'X', 'Z'],
            'basis' => ['Y' => 'A'],
        ])->pushStatus(503);
        $this->actingAs($user)->get('/cart')->assertViewHas('suggestions',
            fn ($items) => array_column($items, 'stock_code') === ['Y', 'X', 'Z'])
            ->assertDontSee('Xem hóa đơn mua cùng');
        Http::assertSent(fn ($request) => $request->data() === ['codes' => ['A']]);
        $this->post('/cart/selection', ['line' => $user->cartItems()->sole()->id, 'checked' => 1, 'page' => 1])->assertRedirect();
        $this->get('/cart')->assertSee('Thử lại')->assertSee('Tiếp tục đặt hàng');
    }

    public function test_product_page_add_fetches_current_codes_and_cart_rechecks_availability(): void
    {
        Http::fakeSequence()->push(['codes' => ['C', 'D']]);
        $user = User::factory()->create();
        $first = Product::factory()->create(['stock_code' => 'A']);
        $second = Product::factory()->create(['stock_code' => 'B']);
        $hidden = Product::factory()->create(['stock_code' => 'C']);
        Product::factory()->create(['stock_code' => 'D']);
        $user->cartItems()->create(['product_id' => $first->id, 'sku_id' => $first->skus()->first()->id, 'quantity' => 2]);
        $this->actingAs($user)->from("/products/$second->id")->post("/cart/$second->id")
            ->assertRedirect("/products/$second->id");
        Http::assertSent(fn ($request) => $request['codes'] === ['A', 'B']);
        $hidden->update(['is_active' => false]);
        $this->get('/cart')->assertViewHas('suggestions', fn ($items) => array_column($items, 'stock_code') === ['D']);
        Http::assertSentCount(1);
    }

    public function test_empty_unknown_and_hidden_items_do_not_offer_a_product(): void
    {
        Http::fakeSequence()->push(['codes' => []])->push(['codes' => ['HIDDEN']]);
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->get('/cart')->assertDontSee('Có thể bạn cũng thích')->assertDontSee('Thử lại');
        Http::assertNothingSent();
        $new = Product::factory()->create(['stock_code' => 'NEW']);
        Product::factory()->hidden()->create(['stock_code' => 'HIDDEN']);
        $buyer->cartItems()->create(['product_id' => $new->id, 'sku_id' => $new->skus()->first()->id, 'quantity' => 1]);
        $this->get('/cart')->assertDontSee('Có thể bạn cũng thích');
        $this->get('/cart')->assertDontSee('Có thể bạn cũng thích')->assertDontSee('Thêm vào giỏ');
    }

    public function test_connection_failure_keeps_the_cart_usable(): void
    {
        Http::fake(['*/recommend' => Http::failedConnection()]);
        $buyer = User::factory()->create();
        $item = Product::factory()->create(['unit_price' => 12000]);
        $buyer->cartItems()->create(['product_id' => $item->id, 'sku_id' => $item->skus()->first()->id, 'quantity' => 1]);
        $this->actingAs($buyer)->get('/cart')->assertOk()
            ->assertSee('href="'.route('cart').'">Thử lại</a>', false);
        $this->patch("/cart/$item->id", ['action' => 'plus'])->assertRedirect('/cart');
        $this->post('/cart/selection', ['line' => $buyer->cartItems()->sole()->id, 'checked' => 1, 'page' => 1])->assertRedirect();
        $this->get('/cart')->assertSee('24.000 đ')->assertSee('Thử lại')->assertSee('Tiếp tục đặt hàng');
        $this->patch("/cart/$item->id", ['action' => 'remove'])->assertRedirect('/cart');
        $this->get('/cart')->assertDontSee('Có thể bạn cũng thích')->assertDontSee('Thử lại');
    }

    public function test_demo_requests_do_not_consume_login_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->get('/demo/products')->assertOk();
        }

        $this->post('/login', [])->assertSessionHasErrors('login')->assertRedirect();
    }

    public function test_public_demo_limits_sellable_suggestions_and_keeps_invoices_private(): void
    {
        $source = Product::factory()->create(['stock_code' => 'A']);
        $empty = Product::factory()->create(['stock_code' => 'EMPTY']);
        $empty->skus()->update(['stock' => 0]);
        foreach (['B', 'C', 'D', 'E'] as $code) {
            Product::factory()->create(['stock_code' => $code]);
        }
        $this->get('/demo')->assertOk();
        $this->getJson('/demo/products')->assertJsonCount(5)->assertJsonMissing(['stock_code' => 'EMPTY']);
        $this->getJson('/demo/products/'.$empty->id)->assertNotFound();
        $responses = Http::fakeSequence()->push(['codes' => ['A', 'EMPTY', 'B', 'C', 'D', 'E']]);
        foreach (['B', 'C', 'D'] as $code) {
            $responses->push(['invoices' => ['PRIVATE-'.$code], 'first_total' => 4, 'second_total' => 2]);
        }
        $responses->push(['codes' => []])->pushStatus(503);
        $url = '/demo/products/'.$source->id;
        $this->getJson($url)->assertOk()->assertJsonCount(3)->assertJsonPath('0.stock_code', 'B')
            ->assertJsonPath('2.stock_code', 'D')->assertJsonPath('0.total', 4)->assertDontSee('PRIVATE');
        $this->getJson($url)->assertExactJson([]);
        $this->getJson($url)->assertStatus(503);
    }

    public function test_demo_through_isolated_python_api(): void
    {
        if (! getenv('TEST_RECOMMENDER_URL')) {
            $this->markTestSkipped('Cần dịch vụ Python riêng cho kiểm thử.');
        }
        config(['services.recommender.url' => getenv('TEST_RECOMMENDER_URL')]);
        config(['queue.connections.recommendations.driver' => 'sync']);
        $this->artisan('demo:seed-invoices')->assertSuccessful();
        $this->actingAs(User::factory()->create(['is_owner' => true]))
            ->post('/admin/recommendations', ['source' => 'demo'])->assertSessionHas('status');
        $url = '/admin/recommendations';
        $pair = $url.'/pair?first=DEMO-BC&second=DEMO-KDR';
        $this->getJson('/demo/products/'.Product::whereStockCode('DEMO-BC')->firstOrFail()->id)
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.stock_code', 'DEMO-KDR')
            ->assertJsonPath('0.together', 6)->assertJsonPath('0.total', 8)->assertDontSee('DEMO001');
        $this->get($url.'?code=demo-bc')->assertSee('6 hóa đơn')->assertSee('DEMO-BC');
        $this->get($pair)->assertSee('6 hóa đơn mua cùng')->assertSee('8 hóa đơn có Bàn chải')
            ->assertSee('DEMO006')->assertDontSee('DEMO007');
        $invoice = Invoice::create(['invoice_no' => 'EXTRA011', 'invoice_date' => '2010-01-11']);
        foreach (['DEMO-BC', 'DEMO-BC', 'DEMO-KDR'] as $sku) {
            $invoice->items()->create(['stock_code' => $sku, 'quantity' => 2, 'unit_price' => 1]);
        }
        $this->get($pair)->assertDontSee('EXTRA011');
        $this->post($url, ['source' => 'all', 'until' => '2010-01-10']);
        $this->get($url);
        $view = $this->get($url)->assertSee('value="2010-01-10"', false);
        $this->post($url.'/evaluate', ['run_id' => 'stale'])->assertSessionHas('error');
        $this->post($url.'/evaluate', ['run_id' => $view->viewData('stats')['run_id']])->assertRedirect();
        $this->get($url)->assertSee('100,00%')->assertSee('1/1 hóa đơn');
        $this->get($pair)->assertSee('6 hóa đơn mua cùng');
        $this->get($pair)->assertSee('6 hóa đơn mua cùng')->assertDontSee('EXTRA011');
        $this->post($url, ['source' => 'all']);
        $this->get($pair)->assertSee('7 hóa đơn mua cùng')->assertSee(route('admin.invoices.show', $invoice));
        $this->get(route('admin.invoices.show', $invoice))->assertOk()->assertSee('EXTRA011');
        Sku::query()->update(['stock' => 10]);
        $this->post('/cart/'.Product::whereStockCode('DEMO-BC')->firstOrFail()->id);
        $this->get('/cart')->assertSee('Kem đánh răng')->assertSee('Thêm vào giỏ')->assertSee('Xem hóa đơn mua cùng');
        $this->post('/cart/'.Product::whereStockCode('DEMO-KDR')->firstOrFail()->id);
        $this->get('/cart')->assertSee('37.000 đ')->assertDontSee('Có thể bạn cũng thích');
    }

    public function test_sidebar_splits_in_invoice_and_outside_invoice_recommendations(): void
    {
        Http::fake([
            '*/pairs*' => Http::response([
                'stats' => [],
                'page' => 1,
                'total' => 0,
                'items' => [],
            ]),
            '*/embeddings/status' => Http::response([]),
        ]);

        $owner = User::factory()->create(['is_owner' => true]);
        $inInvoice = Product::factory()->create(['stock_code' => 'IN-INV-1', 'name' => 'Ấm trà có hóa đơn', 'is_active' => true]);
        $outsideA = Product::factory()->create(['stock_code' => 'OUT-1', 'name' => 'Chuột không dây mới', 'is_active' => true]);
        $outsideB = Product::factory()->create(['stock_code' => 'OUT-2', 'name' => 'Bàn phím cơ mới', 'is_active' => true]);
        Product::factory()->create(['stock_code' => 'OUT-HIDDEN', 'name' => 'Sản phẩm đang ẩn', 'is_active' => false]);

        $invoice = Invoice::create(['invoice_no' => 'INV-SPLIT-1', 'invoice_date' => '2026-01-10']);
        $invoice->items()->create(['stock_code' => $inInvoice->stock_code, 'quantity' => 1, 'unit_price' => 10]);

        $this->actingAs($owner)
            ->get(route('admin.recommendations.index'))
            ->assertOk()
            ->assertSee('Gợi ý mua cùng')
            ->assertSee('Trong hóa đơn')
            ->assertSee('Ngoài hóa đơn')
            ->assertDontSee('<span>Phân tích</span>', false);

        $this->actingAs($owner)
            ->get(route('admin.recommendations.embeddings'))
            ->assertOk()
            ->assertSee('Gợi ý mua cùng · Ngoài hóa đơn')
            ->assertSee('2 sản phẩm chưa có trong hóa đơn')
            ->assertSee($outsideA->name)
            ->assertSee($outsideB->name)
            ->assertDontSee($inInvoice->name)
            ->assertDontSee('Sản phẩm đang ẩn');

        $this->actingAs($owner)
            ->get(route('admin.recommendations.embeddings', ['q' => 'Chuột']))
            ->assertOk()
            ->assertSee($outsideA->name)
            ->assertDontSee($outsideB->name);
    }

    public function test_embeddings_handles_disconnected_python_service(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $buyer = User::factory()->create(['is_owner' => false]);
        Product::factory()->create(['stock_code' => 'EX-MOUSE', 'name' => 'Chuột không dây', 'is_active' => true]);

        $this->actingAs($buyer)->post(route('admin.recommendations.embeddings.train'))->assertForbidden();
        $this->actingAs($buyer)->getJson(route('admin.recommendations.embeddings.similar', ['code' => 'EX-MOUSE']))->assertForbidden();

        Http::fake([
            '*/embeddings/status' => Http::failedConnection(),
            '*/embeddings/train' => Http::failedConnection(),
        ]);
        $this->actingAs($owner)
            ->get(route('admin.recommendations.embeddings'))
            ->assertOk()
            ->assertSee('Chưa kết nối được dịch vụ Python');
        $this->actingAs($owner)
            ->post(route('admin.recommendations.embeddings.train'))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_owner_can_train_and_preview_embeddings(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $mouse = Product::factory()->create(['stock_code' => 'EX-MOUSE', 'name' => 'Chuột không dây', 'is_active' => true]);
        $pad = Product::factory()->create(['stock_code' => 'EX-PAD', 'name' => 'Lót chuột', 'is_active' => true]);
        Product::factory()->create(['stock_code' => 'EX-HIDDEN', 'name' => 'Sản phẩm ẩn', 'is_active' => false]);

        $stats = [
            'model' => 'sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2',
            'count' => 2,
            'top_k' => 1,
            'updated_at' => '2026-12-25T04:00:00+00:00',
        ];
        Http::fake([
            '*/embeddings/train' => Http::response($stats),
            '*/embeddings/status' => Http::response($stats),
            '*/embeddings/similar*' => Http::response([
                'code' => 'EX-MOUSE',
                'items' => [
                    ['code' => 'EX-PAD', 'score' => 0.9123],
                    ['code' => 'EX-HIDDEN', 'score' => 0.8],
                ],
            ]),
        ]);

        $this->actingAs($owner)
            ->post(route('admin.recommendations.embeddings.train'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Đã cập nhật chỉ mục Embedding cho 2 sản phẩm.');

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/embeddings/train')) {
                return false;
            }
            $codes = array_column($request['items'], 'code');
            sort($codes);

            return $codes === ['EX-MOUSE', 'EX-PAD'];
        });

        $this->actingAs($owner)
            ->get(route('admin.recommendations.embeddings'))
            ->assertOk()
            ->assertSee('Đã lập chỉ mục')
            ->assertSee('sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2')
            ->assertSee('Xem gợi ý');

        $this->actingAs($owner)
            ->getJson(route('admin.recommendations.embeddings.similar', ['code' => 'EX-MOUSE']))
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.stock_code', $pad->stock_code)
            ->assertJsonPath('items.0.score_pct', '91,2%');

        $this->assertNotNull($mouse->id);
    }

    public function test_owner_can_update_embedding_threshold(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $buyer = User::factory()->create(['is_owner' => false]);

        $this->actingAs($buyer)
            ->post(route('admin.recommendations.embeddings.threshold'), ['min_score_pct' => 60])
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('admin.recommendations.embeddings.threshold'), ['min_score_pct' => 101])
            ->assertSessionHasErrors('min_score_pct');

        Http::fake([
            '*/embeddings/threshold' => Http::response([
                'model' => 'sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2',
                'count' => 10,
                'top_k' => 9,
                'min_score' => 0.6,
                'updated_at' => '2026-12-25T04:00:00+00:00',
            ]),
        ]);

        $this->actingAs($owner)
            ->post(route('admin.recommendations.embeddings.threshold'), ['min_score_pct' => 60])
            ->assertRedirect()
            ->assertSessionHas('status', 'Đã cập nhật ngưỡng tương đồng thành 60%.');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/embeddings/threshold')
            && $request['min_score'] == 0.6);
    }

    public function test_cart_sends_per_item_and_paginates_suggestions_with_load_more(): void
    {
        $user = User::factory()->create();
        $a = Product::factory()->create(['stock_code' => 'ITEM-A']);
        $b = Product::factory()->create(['stock_code' => 'ITEM-B']);
        $user->cartItems()->create(['product_id' => $a->id, 'sku_id' => $a->skus()->first()->id, 'quantity' => 1]);
        $user->cartItems()->create(['product_id' => $b->id, 'sku_id' => $b->skus()->first()->id, 'quantity' => 1]);

        $codes = array_map(fn ($i) => sprintf('SUG-%02d', $i), range(1, 12));
        foreach ($codes as $code) {
            Product::factory()->create(['stock_code' => $code, 'name' => $code]);
        }

        Http::fake(['*/recommend' => Http::response(['codes' => $codes, 'basis' => []])]);

        $response = $this->actingAs($user)->get('/cart')->assertOk();
        $response->assertViewHas('suggestions', fn ($items) => count($items) === 10);
        $response->assertSee('Xem thêm');
        $response->assertDontSee('Xem thêm (');
        $response->assertSee('data-next-offset="10"', false);

        Http::assertSent(fn ($request) => ($request['codes'] ?? null) === ['ITEM-A', 'ITEM-B']
            && ($request['per_item'] ?? false) === true);

        $more = $this->actingAs($user)->getJson('/cart/suggestions?offset=10')->assertOk();
        $more->assertJsonPath('next_offset', null);
        $html = $more->json('html');
        $this->assertStringContainsString('SUG-11', $html);
        $this->assertStringContainsString('SUG-12', $html);
        Http::assertSentCount(1);
    }
}
