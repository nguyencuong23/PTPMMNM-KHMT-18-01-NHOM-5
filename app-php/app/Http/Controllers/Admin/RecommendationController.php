<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\TrainRecommendations;
use App\Models\Product;
use App\Services\Recommender;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RecommendationController extends Controller
{
    private const SOURCES = [
        'all' => 'Tất cả hóa đơn',
        'imported' => 'Hóa đơn đã nhập (trừ demo)',
        'demo' => '10 hóa đơn demo',
    ];

    public function index(Request $request, Recommender $api)
    {
        $active = Cache::get(TrainRecommendations::key('active'));
        $id = session('recommendation_run');
        if ($id && ($active['id'] ?? null) !== $id) {
            session()->forget('recommendation_run');
            $result = Cache::get(TrainRecommendations::key('result.'.$id));
            if ($result && ! $result['error']) {
                session()->now('status', $result['evaluation'] ? 'Đã đánh giá gợi ý.' : 'Đã cập nhật gợi ý trong giỏ hàng.');
            } else {
                session()->now('error', $result['error'] ?? TrainRecommendations::EXPIRED);
            }
        }

        $code = strtoupper(trim($request->string('code')->limit(32, '')->toString()));
        $data = $api->pairs(['code' => $code, 'page' => max(1, $request->integer('page'))]);
        $pairs = new LengthAwarePaginator($data['items'] ?? [], $data['total'] ?? 0, 20, $data['page'] ?? 1,
            ['path' => $request->url()]);
        $pairs->appends(['code' => $code])->fragment('pairs');
        $names = Product::whereIn('stock_code', $pairs->getCollection()->flatMap(
            fn ($pair) => [$pair['first'], $pair['second']]
        )->uniqueStrict())->pluck('name', 'stock_code');

        return view('admin.recommendations', compact('active', 'pairs', 'names', 'code') + [
            'sources' => self::SOURCES, 'stats' => $data['stats'] ?? null,
            'evaluation' => Cache::get(TrainRecommendations::key('evaluation.'.($data['stats']['run_id'] ?? ''))),
        ]);
    }

    public function embeddings(Request $request, Recommender $api)
    {
        $q = trim($request->string('q')->limit(100, '')->toString());

        $totalActive = Product::active()->count();
        $inInvoiceCount = Product::active()
            ->whereExists(fn ($sub) => $sub->selectRaw('1')
                ->from('invoice_items')
                ->whereColumn('invoice_items.stock_code', 'products.stock_code'))
            ->count();
        $outsideCount = max(0, $totalActive - $inInvoiceCount);

        $products = Product::active()
            ->whereNotExists(fn ($sub) => $sub->selectRaw('1')
                ->from('invoice_items')
                ->whereColumn('invoice_items.stock_code', 'products.stock_code'))
            ->when($q !== '', fn ($query) => $query->matchingSearch($q))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $embeddingStats = $api->embeddingStatus();

        return view('admin.recommendations-embeddings', compact('products', 'q', 'totalActive', 'inInvoiceCount', 'outsideCount', 'embeddingStats'));
    }

    public function trainEmbeddings(Recommender $api)
    {
        // shortcut: chạy đồng bộ qua HTTP timeout 600s, chuyển sang queue nếu danh mục vượt 20.000 sản phẩm.
        set_time_limit(600);

        $items = Product::active()
            ->with('category')
            ->get(['id', 'stock_code', 'name', 'category_id'])
            ->map(fn (Product $product) => [
                'code' => $product->stock_code,
                'text' => mb_substr(trim($product->name.' | '.$product->categoryLabel()), 0, 500),
            ])
            ->values()
            ->all();

        if (! $items) {
            return back()->with('error', 'Không có sản phẩm đang bán để tạo chỉ mục.');
        }

        $result = $api->trainEmbeddings($items);
        if ($result === null) {
            return back()->with('error', 'Không thể tạo chỉ mục Embedding. Kiểm tra dịch vụ app-python rồi thử lại.');
        }
        if (! empty($result['conflict'])) {
            return back()->with('error', 'Đang có tiến trình tạo chỉ mục Embedding. Hãy chờ hoàn tất.');
        }

        return back()->with('status', 'Đã cập nhật chỉ mục Embedding cho '.number_format($result['count'], 0, ',', '.').' sản phẩm.');
    }

    public function updateEmbeddingThreshold(Request $request, Recommender $api)
    {
        $input = $request->validate([
            'min_score_pct' => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            'min_score_pct.*' => 'Hãy nhập ngưỡng từ 0 đến 100.',
        ]);

        $result = $api->updateEmbeddingThreshold(round($input['min_score_pct'] / 100, 2));
        if ($result === null) {
            return back()->withInput()->with('error', 'Không thể cập nhật ngưỡng tương đồng. Kiểm tra dịch vụ app-python rồi thử lại.');
        }

        return back()->with('status', 'Đã cập nhật ngưỡng tương đồng thành '.$input['min_score_pct'].'%.');
    }

    public function similarEmbeddings(Request $request, Recommender $api)
    {
        $input = $request->validate([
            'code' => 'required|string|max:32',
        ]);

        $similar = $api->similarEmbeddings($input['code']);
        if ($similar === null) {
            return response()->json(['message' => 'Chưa kết nối được dịch vụ Python.'], 503);
        }

        $codes = array_column($similar, 'code');
        $products = $codes
            ? Product::active()->whereIn('stock_code', $codes)->get(['id', 'stock_code', 'name', 'unit_price'])->keyBy('stock_code')
            : collect();

        $items = [];
        foreach ($similar as $row) {
            $product = $products->get($row['code']);
            if (! $product) {
                continue;
            }
            $items[] = [
                'stock_code' => $product->stock_code,
                'name' => $product->name,
                'price' => $product->formattedUnitPrice(),
                'score_pct' => number_format($row['score'] * 100, 1, ',', '.').'%',
                'edit_url' => route('admin.products.edit', $product),
            ];
            if (count($items) === 5) {
                break;
            }
        }

        return response()->json(['items' => $items]);
    }

    public function show(Request $request, Recommender $api)
    {
        $input = $request->validate([
            'first' => 'required|string|max:32',
            'second' => 'required|string|max:32|different:first',
        ]);
        $first = $input['first'];
        $second = $input['second'];
        $pendingDetail = $api->startDetail($first, $second);
        $names = Product::whereIn('stock_code', [$first, $second])->pluck('name', 'stock_code');

        $detail = $pendingDetail();

        return view('admin.pair', compact('first', 'second', 'names', 'detail'));
    }

    public function progress(Recommender $api)
    {
        $active = Cache::get(TrainRecommendations::key('active'));
        if (($active['stage'] ?? null) === 'training') {
            $active = $api->progress() ?? $active;
        }

        return response()->json($active ?? ['stage' => 'finished'])->header('Cache-Control', 'no-store');
    }

    public function train(Request $request)
    {
        $input = $request->validate([
            'source' => ['required', 'string', Rule::in(array_keys(self::SOURCES))],
            'until' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'source.*' => 'Hãy chọn nguồn hóa đơn trong danh sách.',
            'until.*' => 'Hãy chọn ngày hợp lệ.',
        ]);

        return $this->enqueue($request, $input);
    }

    public function evaluate(Request $request, Recommender $api)
    {
        $stats = $api->pairs([])['stats'] ?? [];
        if (empty($stats['until']) || empty($stats['run_id']) || $stats['run_id'] !== $request->input('run_id')) {
            return back()->with('error', 'Hãy tải lại trang và kiểm tra mốc ngày của bộ gợi ý đang dùng.');
        }

        return $this->enqueue($request, $stats, $stats['run_id']);
    }

    private function enqueue(Request $request, array $input, ?string $evaluate = null)
    {
        $id = (string) Str::uuid();
        $queued = ['id' => $id, 'stage' => 'queued', 'evaluate' => $evaluate] + $input;
        if (! Cache::add(TrainRecommendations::key('active'), $queued, 120)) {
            return back()->withInput()->with('error', 'Đang có một lần tính gợi ý. Hãy chờ hoàn tất.');
        }

        try {
            TrainRecommendations::dispatch($id, $input['source'], $input['until'] ?? null, $evaluate);
        } catch (\Throwable $e) {
            Cache::forget(TrainRecommendations::key('active'));
            report($e);
            return back()->withInput()->with('error', 'Không thể đưa yêu cầu vào hàng đợi. Hãy thử lại.');
        }
        $request->session()->put('recommendation_run', $id);

        return redirect()->route('admin.recommendations.index')->withInput()->with('status',
            $evaluate ? 'Đã gửi yêu cầu đánh giá.' : 'Đã gửi yêu cầu tính gợi ý.');
    }
}
