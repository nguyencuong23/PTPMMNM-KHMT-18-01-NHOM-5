<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GeminiChatService
{
    private const SESSION_KEY = 'chatbot_session_token';

    /**
     * @var list<string>
     */
    private const STOP_WORDS = [
        'toi', 'tôi', 'minh', 'mình', 'ban', 'bạn', 'shop', 'tiem', 'tiệm',
        'cho', 'xem', 'tim', 'tìm', 'kiem', 'kiếm', 'mua', 'goi', 'gợi', 'y', 'ý',
        'co', 'có', 'khong', 'không', 'nao', 'nào', 'la', 'là', 'gi', 'gì', 'va', 'và',
        'voi', 'với', 'cua', 'của', 'duoi', 'dưới', 'tren', 'trên', 'tam', 'tầm',
        'khoang', 'khoảng', 'tu', 'từ', 'den', 'đến', 'hang', 'hàng', 'con', 'còn',
        'san', 'sản', 'pham', 'phẩm', 'do', 'đồ', 'dung', 'dùng', 'mon', 'món',
        'gia', 'giá', 'bao', 'nhieu', 'nhiêu', 'nghin', 'nghìn', 'ngan', 'ngàn',
        'vnd', 'đ', 'd', 'k', 'nha', 'nhe', 'nhé', 'oi', 'ơi', 'ạ', 'a', 'xin',
        'tu', 'tư', 'van', 'vấn', 'giup', 'giúp', 'minh', 'nào', 'hien', 'hiện',
        'tai', 'tại', 'chinh', 'chính', 'sach', 'sách', 'duoc', 'được', 'can', 'cần',
        'trong', 'mot', 'một', 'cac', 'các', 'nhung', 'những', 'cai', 'cái',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function history(Request $request, ?User $user): array
    {
        $conversation = $this->findConversation($request, $user);
        if (! $conversation) {
            return [];
        }

        $messages = $conversation->messages()
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->reverse()
            ->values();

        return $messages->map(fn (ChatMessage $message): array => $this->serializeMessage($message))->all();
    }

    /**
     * @return array{
     *     user_message: array<string, mixed>,
     *     assistant_message: array<string, mixed>,
     *     source: string
     * }
     */
    public function reply(Request $request, ?User $user, string $rawMessage): array
    {
        $conversation = $this->findOrCreateConversation($request, $user);
        $messageText = $this->sanitizePrompt($rawMessage);

        $recentMessages = $conversation->messages()
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->reverse()
            ->values();

        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $messageText,
        ]);

        $intent = $this->analyzeIntent($messageText);
        $matchedProducts = $intent['show_products']
            ? $this->searchProducts($messageText, $intent['budget'])
            : collect();
        $activeVouchers = $intent['asks_voucher'] ? $this->activeVouchers() : collect();
        $recentOrders = ($intent['asks_order'] && $user !== null) ? $this->recentOrdersForUser($user) : collect();

        $source = 'local';
        $replyText = $this->callGemini($recentMessages, $messageText, $user, $matchedProducts, $activeVouchers, $recentOrders, $intent);

        if ($replyText !== null) {
            $source = 'gemini';
        } else {
            $replyText = $this->buildFallbackReply($user, $matchedProducts, $activeVouchers, $recentOrders, $intent);
        }

        $assistantMessage = $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $replyText,
            'product_ids' => $matchedProducts->isNotEmpty()
                ? $matchedProducts->pluck('id')->map(fn ($id): int => (int) $id)->values()->all()
                : null,
        ]);

        $conversation->touch();

        return [
            'user_message' => $this->serializeMessage($userMessage),
            'assistant_message' => $this->serializeMessage($assistantMessage),
            'source' => $source,
        ];
    }

    public function clear(Request $request, ?User $user): void
    {
        $conversation = $this->findConversation($request, $user);
        if ($conversation) {
            $conversation->delete();
        }
    }

    /**
     * @param  array<int, int|string>  $productIds
     * @return list<array<string, mixed>>
     */
    public function hydrateProducts(array $productIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productIds), fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $products = Product::query()
            ->active()
            ->with(['category:id,name,image_url', 'skus' => fn ($q) => $q->where('is_active', true)])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $result = [];
        foreach ($ids as $id) {
            $product = $products->get($id);
            if (! $product) {
                continue;
            }
            $result[] = $this->formatProductCard($product);
        }

        return $result;
    }

    private function findConversation(Request $request, ?User $user): ?ChatConversation
    {
        if ($user !== null) {
            return ChatConversation::query()
                ->where('user_id', $user->id)
                ->latest('updated_at')
                ->first();
        }

        $token = $request->session()->get(self::SESSION_KEY);
        if (! is_string($token) || $token === '') {
            return null;
        }

        return ChatConversation::query()
            ->whereNull('user_id')
            ->where('session_token', hash('sha256', $token))
            ->latest('updated_at')
            ->first();
    }

    private function findOrCreateConversation(Request $request, ?User $user): ChatConversation
    {
        $existing = $this->findConversation($request, $user);
        if ($existing !== null) {
            return $existing;
        }

        if ($user !== null) {
            return ChatConversation::query()->create([
                'user_id' => $user->id,
            ]);
        }

        $token = $request->session()->get(self::SESSION_KEY);
        if (! is_string($token) || $token === '') {
            $token = Str::random(40);
            $request->session()->put(self::SESSION_KEY, $token);
        }

        return ChatConversation::query()->create([
            'user_id' => null,
            'session_token' => hash('sha256', $token),
        ]);
    }

    private function sanitizePrompt(string $text): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $clean) ?? '');
    }

    /**
     * @return array{
     *     budget: ?float,
     *     asks_voucher: bool,
     *     asks_policy: bool,
     *     asks_order: bool,
     *     show_products: bool
     * }
     */
    private function analyzeIntent(string $message): array
    {
        $lower = mb_strtolower($message);
        $budget = $this->extractBudget($lower);

        $asksVoucher = $this->containsAny($lower, ['voucher', 'mã giảm', 'ma giam', 'ưu đãi', 'uu dai', 'khuyến mãi', 'khuyen mai', 'freeship', 'giảm giá', 'giam gia']);
        $asksPolicy = $this->containsAny($lower, ['giao hàng', 'giao hang', 'phí giao', 'phi giao', 'vận chuyển', 'van chuyen', 'cod', 'thanh toán', 'thanh toan', 'tích điểm', 'tich diem', 'hạng', 'hang thanh vien', 'đổi trả', 'doi tra', 'chính sách', 'chinh sach', 'hủy đơn', 'huy don']);
        $asksOrder = $this->containsAny($lower, ['đơn hàng', 'don hang', 'đơn của tôi', 'don cua toi', 'đơn mua', 'don mua', 'dh-', 'trạng thái đơn', 'trang thai don']);
        $asksProduct = $budget !== null || $this->containsAny($lower, ['gợi ý', 'goi y', 'tìm', 'tim', 'mua', 'sản phẩm', 'san pham', 'còn hàng', 'con hang', 'giá', 'gia', 'bàn chải', 'kem', 'khăn', 'cốc', 'bình', 'đèn', 'túi', 'hộp', 'chăm sóc', 'gia dụng', 'món', 'đồ dùng', 'dưới', 'duoi']);

        return [
            'budget' => $budget,
            'asks_voucher' => $asksVoucher,
            'asks_policy' => $asksPolicy,
            'asks_order' => $asksOrder,
            'show_products' => $asksProduct || (! $asksVoucher && ! $asksPolicy && ! $asksOrder),
        ];
    }

    private function extractBudget(string $lower): ?float
    {
        if (preg_match('/(?:dưới|duoi|tầm|tam|khoảng|khoang|tối đa|toi da|<=|<)\s*(\d+(?:[.,]\d+)?)\s*(k|nghìn|nghin|ngàn|ngan|tr|triệu|trieu|đ|d|vnđ|vnd)?/u', $lower, $matches)) {
            $value = (float) str_replace(',', '.', $matches[1]);
            $unit = $matches[2] ?? '';

            if (in_array($unit, ['tr', 'triệu', 'trieu'], true)) {
                return $value * 1000000;
            }
            if (in_array($unit, ['k', 'nghìn', 'nghin', 'ngàn', 'ngan'], true) || ($unit === '' && $value > 0 && $value < 1000)) {
                return $value * 1000;
            }

            return $value;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(k|nghìn|nghin|ngàn|ngan)/u', $lower, $matches)) {
            return (float) str_replace(',', '.', $matches[1]) * 1000;
        }

        return null;
    }

    /**
     * @param  list<string>  $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Collection<int, Product>
     */
    private function searchProducts(string $message, ?float $budget): Collection
    {
        $keywords = $this->extractKeywords($message);

        $candidates = Product::query()
            ->active()
            ->with(['category:id,name,image_url', 'skus' => fn ($q) => $q->where('is_active', true)])
            ->orderByDesc('id')
            ->get()
            ->filter(function (Product $product) use ($budget): bool {
                $sellable = $product->skus->filter(fn ($sku): bool => $sku->sellable());
                if ($sellable->isEmpty()) {
                    return false;
                }
                if ($budget !== null) {
                    return $sellable->contains(fn ($sku): bool => (float) $sku->unit_price <= $budget);
                }

                return true;
            })
            ->values();

        if ($keywords !== []) {
            $scored = $candidates->map(function (Product $product) use ($keywords): array {
                $haystack = mb_strtolower($product->name.' '.$product->categoryLabel().' '.$product->stock_code);
                $haystackAscii = Str::ascii($haystack);
                $score = 0;

                foreach ($keywords as $word) {
                    $ascii = Str::ascii($word);
                    if (str_contains($haystack, $word)) {
                        $score += 3;
                    } elseif ($ascii !== '' && str_contains($haystackAscii, $ascii)) {
                        $score += 2;
                    }
                }

                return ['product' => $product, 'score' => $score];
            });

            $matched = $scored->filter(fn (array $row): bool => $row['score'] > 0)
                ->sortByDesc('score')
                ->pluck('product')
                ->take(4)
                ->values();

            if ($matched->isNotEmpty()) {
                return $matched;
            }
        }

        return $candidates->sortBy(function (Product $product): float {
            $minPrice = $product->skus->filter(fn ($sku): bool => $sku->sellable())->min('unit_price');

            return (float) ($minPrice ?? 0);
        })->take(4)->values();
    }

    /**
     * @return list<string>
     */
    private function extractKeywords(string $message): array
    {
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', mb_strtolower($message)) ?? '';
        $parts = preg_split('/\s+/u', trim($clean)) ?: [];
        $keywords = [];

        foreach ($parts as $part) {
            if (mb_strlen($part) < 2 || is_numeric($part)) {
                continue;
            }
            if (preg_match('/^\d+(k|đ|d)$/u', $part)) {
                continue;
            }
            if (in_array($part, self::STOP_WORDS, true)) {
                continue;
            }
            $keywords[] = $part;
        }

        return array_values(array_unique(array_slice($keywords, 0, 8)));
    }

    /**
     * @return Collection<int, Voucher>
     */
    private function activeVouchers(): Collection
    {
        return Voucher::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Voucher $voucher): bool => $voucher->statusKey() === 'active')
            ->take(5)
            ->values();
    }

    /**
     * @return Collection<int, Order>
     */
    private function recentOrdersForUser(User $user): Collection
    {
        return $user->orders()
            ->orderByDesc('ordered_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();
    }

    /**
     * @param  Collection<int, ChatMessage>  $recentMessages
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, Voucher>  $vouchers
     * @param  Collection<int, Order>  $orders
     * @param  array<string, mixed>  $intent
     */
    private function callGemini(
        Collection $recentMessages,
        string $messageText,
        ?User $user,
        Collection $products,
        Collection $vouchers,
        Collection $orders,
        array $intent,
    ): ?string {
        $apiKey = trim((string) config('services.gemini.api_key', ''));
        if ($apiKey === '') {
            return null;
        }

        $model = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $endpoint = rtrim((string) config('services.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models'), '/');
        $timeout = max(3, (int) config('services.gemini.timeout', 12));

        $systemText = $this->buildSystemInstruction($user, $products, $vouchers, $orders, $intent);
        $contents = [];

        foreach ($recentMessages as $msg) {
            $role = $msg->role === 'assistant' ? 'model' : 'user';
            if ($contents === [] && $role !== 'user') {
                continue;
            }
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => Str::limit((string) $msg->content, 800, '')]],
            ];
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $messageText]],
        ];

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->post("{$endpoint}/{$model}:generateContent", [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemText]],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'maxOutputTokens' => 350,
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('Gemini API returned error status.', ['status' => $response->status()]);

                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');
            if (! is_string($text) || trim($text) === '') {
                return null;
            }

            return trim(Str::limit($text, 1200, ''));
        } catch (Throwable $exception) {
            Log::warning('Gemini API request failed.', ['error' => $exception->getMessage()]);

            return null;
        }
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, Voucher>  $vouchers
     * @param  Collection<int, Order>  $orders
     * @param  array<string, mixed>  $intent
     */
    private function buildSystemInstruction(
        ?User $user,
        Collection $products,
        Collection $vouchers,
        Collection $orders,
        array $intent,
    ): string {
        $lines = [
            'Bạn là Trợ lý mua sắm của cửa hàng trực tuyến Tiệm Thiết Yếu (chuyên đồ dùng thiết yếu hằng ngày).',
            'Luôn trả lời bằng tiếng Việt tự nhiên, lịch sự, ngắn gọn (dưới 120 từ), KHÔNG dùng emoji và KHÔNG bịa thông tin.',
            'CHỈ sử dụng dữ liệu cửa hàng được cung cấp dưới đây. Không bao giờ tự tạo giá bán, mã giảm giá, mã hàng hoặc số lượng tồn kho ngoài danh sách.',
            'Chính sách cửa hàng: Thanh toán COD khi nhận hàng (hoặc chuyển khoản nếu được hỗ trợ); phí giao tính theo tỉnh/thành và phường/xã tại trang /checkout; tích 1 điểm thưởng cho mỗi 10.000 VNĐ trên đơn hoàn tất & đã thanh toán (Hạng Thành viên < 500.000 VNĐ, Hạng Bạc từ 500.000 VNĐ, Hạng Vàng từ 2.000.000 VNĐ).',
        ];

        if ($products->isNotEmpty()) {
            $lines[] = 'Sản phẩm còn hàng phù hợp (dữ liệu thật từ cơ sở dữ liệu):';
            foreach ($products as $product) {
                $card = $this->formatProductCard($product);
                $lines[] = "- {$card['name']} (mã {$card['stock_code']}, danh mục {$card['category']}, giá {$card['price_label']}, {$card['stock_label']}).";
            }
        } elseif ($intent['show_products']) {
            $lines[] = 'Không tìm thấy sản phẩm còn hàng khớp chính xác yêu cầu/ngân sách trong cơ sở dữ liệu.';
        }

        if ($vouchers->isNotEmpty()) {
            $lines[] = 'Mã giảm giá đang hoạt động:';
            foreach ($vouchers as $voucher) {
                $lines[] = "- {$voucher->code}: {$voucher->benefitLabel()} ({$voucher->conditionLabel()}).";
            }
        } elseif ($intent['asks_voucher']) {
            $lines[] = 'Hiện chưa có mã giảm giá nào đang hoạt động.';
        }

        if ($intent['asks_order']) {
            if ($user === null) {
                $lines[] = 'Khách chưa đăng nhập nên không thể tra cứu đơn hàng cá nhân. Mời khách đăng nhập tại /login.';
            } elseif ($orders->isNotEmpty()) {
                $lines[] = 'Đơn hàng gần nhất của khách đang đăng nhập:';
                foreach ($orders as $order) {
                    $lines[] = "- {$order->order_code}: trạng thái {$order->statusLabel()}, tổng {$order->formattedTotalAmount()}.";
                }
            } else {
                $lines[] = 'Khách hiện chưa có đơn hàng nào.';
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, Voucher>  $vouchers
     * @param  Collection<int, Order>  $orders
     * @param  array<string, mixed>  $intent
     */
    private function buildFallbackReply(
        ?User $user,
        Collection $products,
        Collection $vouchers,
        Collection $orders,
        array $intent,
    ): string {
        $parts = [];

        if ($intent['asks_voucher']) {
            if ($vouchers->isNotEmpty()) {
                $list = $vouchers->map(fn (Voucher $v): string => "{$v->code} ({$v->benefitLabel()}, {$v->conditionLabel()})")->implode('; ');
                $parts[] = "Hiện Tiệm Thiết Yếu đang có các mã giảm giá: {$list}. Bạn nhập mã ở bước thanh toán để hệ thống tính lại tổng tiền.";
            } else {
                $parts[] = 'Hiện cửa hàng chưa có mã giảm giá nào đang hoạt động. Bạn có thể theo dõi thêm tại trang thanh toán khi có chương trình mới.';
            }
        }

        if ($intent['asks_order']) {
            if ($user === null) {
                $parts[] = 'Để kiểm tra trạng thái đơn hàng của bạn, vui lòng đăng nhập tài khoản rồi mở mục Đơn hàng của tôi.';
            } elseif ($orders->isNotEmpty()) {
                $latest = $orders->first();
                $parts[] = "Đơn gần nhất của bạn là {$latest->order_code} ({$latest->statusLabel()}, tổng {$latest->formattedTotalAmount()}). Bạn có thể xem chi tiết trong mục Đơn hàng của tôi.";
            } else {
                $parts[] = 'Tài khoản của bạn hiện chưa có đơn hàng nào. Khi đặt hàng xong, trạng thái sẽ được cập nhật liên tục ở chuông Thông báo.';
            }
        }

        if ($intent['asks_policy']) {
            $parts[] = 'Cửa hàng hỗ trợ thanh toán COD khi nhận hàng, phí giao hàng tính chính xác theo tỉnh/thành và phường/xã tại trang thanh toán. Mỗi 10.000 VNĐ trên đơn hoàn tất & đã thanh toán sẽ tích +1 điểm thưởng (Hạng Bạc từ 500.000 VNĐ, Hạng Vàng từ 2.000.000 VNĐ).';
        }

        if ($intent['show_products']) {
            if ($products->isNotEmpty()) {
                $budgetNote = $intent['budget'] !== null
                    ? ' trong tầm giá tối đa '.number_format((float) $intent['budget'], 0, ',', '.').' VNĐ'
                    : '';
                $parts[] = "Dưới đây là {$products->count()} sản phẩm đang bán còn hàng{$budgetNote} phù hợp với nhu cầu của bạn:";
            } else {
                $parts[] = 'Mình chưa tìm thấy sản phẩm còn hàng khớp chính xác với yêu cầu vừa rồi. Bạn thử đổi từ khóa hoặc tăng mức giá tham khảo nhé.';
            }
        }

        if ($parts === []) {
            return 'Mình có thể hỗ trợ tìm sản phẩm còn hàng theo mức giá, kiểm tra mã giảm giá đang hoạt động, chính sách giao hàng/tích điểm hoặc tóm tắt đơn hàng gần nhất của bạn.';
        }

        return implode("\n\n", $parts);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMessage(ChatMessage $message): array
    {
        $productIds = is_array($message->product_ids) ? $message->product_ids : [];

        return [
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'created_at' => $message->formattedCreatedAt(),
            'products' => $productIds !== [] ? $this->hydrateProducts($productIds) : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProductCard(Product $product): array
    {
        $sellable = $product->skus->filter(fn ($sku): bool => $sku->sellable());
        $totalStock = (int) $sellable->sum('stock');
        $photo = $product->photoPath();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'stock_code' => $product->stock_code,
            'category' => $product->categoryLabel(),
            'price_label' => $product->catalogPrice(),
            'stock_label' => $totalStock > 0 ? "Còn {$totalStock} sản phẩm" : 'Hết hàng',
            'image_url' => preg_match('#^https?://#i', $photo) ? $photo : asset($photo),
            'url' => route('products.show', $product->id, false),
        ];
    }
}
