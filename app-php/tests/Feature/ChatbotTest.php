<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    private function createSellableProduct(string $name, float $price, int $stock = 10, bool $active = true): Product
    {
        $product = Product::factory()->create([
            'name' => $name,
            'unit_price' => $price,
            'is_active' => $active,
        ]);

        $sku = $product->skus()->firstOrFail();
        $sku->update([
            'unit_price' => $price,
            'stock' => $stock,
            'is_active' => $active,
        ]);

        return $product;
    }

    public function test_gemini_api_integration_uses_header_key_grounds_products_and_persists_db_history(): void
    {
        config()->set('services.gemini.api_key', 'test-secret-gemini-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');
        config()->set('services.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models');

        $match = $this->createSellableProduct('Bàn chải tre lông mềm', 45000, 12, true);
        $this->createSellableProduct('Bình giữ nhiệt cao cấp', 250000, 5, true);
        $this->createSellableProduct('Bàn chải đã ẩn', 30000, 8, false);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'Mình gợi ý Bàn chải tre lông mềm giá 45.000 VNĐ đang còn 12 sản phẩm.']],
                    ],
                ]],
            ], 200),
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('chatbot.send'), [
                'message' => 'Gợi ý bàn chải dưới 100k',
            ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source', 'gemini')
            ->assertJsonPath('user_message.role', 'user')
            ->assertJsonPath('assistant_message.role', 'assistant')
            ->assertJsonPath('assistant_message.content', 'Mình gợi ý Bàn chải tre lông mềm giá 45.000 VNĐ đang còn 12 sản phẩm.');

        $productIds = collect($response->json('assistant_message.products'))->pluck('id')->all();
        $this->assertSame([$match->id], $productIds);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return str_contains($request->url(), 'gemini-3.5-flash-lite:generateContent')
                && $request->hasHeader('x-goog-api-key', 'test-secret-gemini-key')
                && str_contains(json_encode($request->data(), JSON_UNESCAPED_UNICODE) ?: '', 'Bàn chải tre lông mềm');
        });

        $conversation = ChatConversation::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($conversation);
        $this->assertSame(2, $conversation->messages()->count());

        $this->actingAs($user)
            ->getJson(route('chatbot.history'))
            ->assertOk()
            ->assertJsonPath('gemini_configured', true)
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.1.products.0.id', $match->id);
    }

    public function test_fallback_works_without_api_key_and_reads_active_vouchers(): void
    {
        config()->set('services.gemini.api_key', '');
        Http::fake();

        Voucher::query()->create([
            'code' => 'TIEM20K',
            'name' => 'Giảm 20.000đ',
            'type' => Voucher::TYPE_FIXED,
            'value' => 20000,
            'min_order_amount' => 100000,
            'is_active' => true,
        ]);

        Voucher::query()->create([
            'code' => 'OLD50K',
            'name' => 'Mã đã tắt',
            'type' => Voucher::TYPE_FIXED,
            'value' => 50000,
            'min_order_amount' => 0,
            'is_active' => false,
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('chatbot.send'), [
                'message' => 'Hiện có mã giảm giá nào?',
            ]);

        $response->assertOk()
            ->assertJsonPath('source', 'local');

        $reply = (string) $response->json('assistant_message.content');
        $this->assertStringContainsString('TIEM20K', $reply);
        $this->assertStringNotContainsString('OLD50K', $reply);
        Http::assertNothingSent();
    }

    public function test_fallback_triggers_gracefully_when_gemini_returns_error(): void
    {
        config()->set('services.gemini.api_key', 'broken-key');
        $this->createSellableProduct('Khăn mặt cotton', 35000, 10, true);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'quota exceeded'], 429),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('chatbot.send'), [
                'message' => 'Tìm khăn dưới 50k',
            ])
            ->assertOk()
            ->assertJsonPath('source', 'local')
            ->assertJsonCount(1, 'assistant_message.products');
    }

    public function test_conversation_history_is_isolated_between_users_and_can_be_cleared(): void
    {
        config()->set('services.gemini.api_key', '');
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->actingAs($userA)
            ->postJson(route('chatbot.send'), ['message' => 'Câu hỏi riêng của A'])
            ->assertOk();

        // User B must see empty history
        $this->actingAs($userB)
            ->getJson(route('chatbot.history'))
            ->assertOk()
            ->assertJsonCount(0, 'messages');

        // User B clearing history does not affect User A
        $this->actingAs($userB)
            ->deleteJson(route('chatbot.history'))
            ->assertOk();

        $this->assertSame(2, ChatMessage::query()->count());

        // User A clears own history cleanly
        $this->actingAs($userA)
            ->deleteJson(route('chatbot.history'))
            ->assertOk();

        $this->assertSame(0, ChatConversation::query()->where('user_id', $userA->id)->count());
        $this->assertSame(0, ChatMessage::query()->count());
    }

    public function test_validation_and_xss_payload_are_handled_safely(): void
    {
        config()->set('services.gemini.api_key', '');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('chatbot.send'), ['message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        $this->actingAs($user)
            ->postJson(route('chatbot.send'), ['message' => str_repeat('a', 501)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        $payload = '<script>alert(1)</script>';
        $res = $this->actingAs($user)
            ->postJson(route('chatbot.send'), ['message' => $payload])
            ->assertOk();

        $this->assertSame($payload, $res->json('user_message.content'));
    }
}
