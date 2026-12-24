<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Models\Sku;
use App\Services\AdminCounts;
use App\Services\ExcelSpreadsheetService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $statusFilter = $this->normalizeStatus($request->query('status'));
        $search = $this->normalizeSearch($request->query('q'));

        $rawPage = $request->query('page');
        $parsedPage = $rawPage === null
            ? 1
            : (is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false);

        if ($rawPage !== null && ($parsedPage === false || $parsedPage < 1)) {
            $request->session()->reflash();

            return redirect()->route('admin.products.index', $this->buildListParams($statusFilter, $search, 1));
        }

        $requestedPage = (int) $parsedPage;

        $summaryQuery = Product::query();
        $this->applySearch($summaryQuery, $search);

        $summary = AdminCounts::products($summaryQuery, $search);
        $totalCount = $summary['total'];
        $activeCount = $summary['active'];
        $hiddenCount = $totalCount - $activeCount;
        $filteredTotal = match ($statusFilter) {
            'active' => $activeCount,
            'hidden' => $hiddenCount,
            default => $totalCount,
        };

        $perPage = 25;
        $lastPage = max(1, (int) ceil($filteredTotal / $perPage));

        if ($requestedPage > $lastPage) {
            $request->session()->reflash();

            return redirect()->route(
                'admin.products.index',
                $this->buildListParams($statusFilter, $search, $lastPage)
            );
        }

        $query = Product::query();
        $this->applySearch($query, $search);

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'hidden') {
            $query->where('is_active', false);
        }

        $sortCol = $request->query('sort');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $sortMap = [
            'code' => 'stock_code',
            'name' => 'name',
            'price' => 'unit_price',
            'status' => 'is_active',
        ];

        if (is_string($sortCol) && isset($sortMap[$sortCol])) {
            $query->orderBy($sortMap[$sortCol], $sortDir)->orderByDesc('id');
        } else {
            $query->orderByDesc('is_active')->orderByDesc('id');
        }

        $items = $filteredTotal > 0
            ? $query
                ->forPage($requestedPage, $perPage)
                ->get()
            : new Collection;

        $products = (new LengthAwarePaginator(
            $items,
            $filteredTotal,
            $perPage,
            $requestedPage,
            ['path' => Paginator::resolveCurrentPath()]
        ))->withQueryString();

        $storeTotal = $search === '' ? $totalCount : AdminCounts::products()['total'];

        return view('admin.products.index', [
            'products' => $products,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'storeTotal' => $storeTotal,
            'counts' => [
                'all' => $totalCount,
                'active' => $activeCount,
                'hidden' => $hiddenCount,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.products.form', [
            'replayProductForm' => $this->replaysForm($request, 'create'),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->safe()->only(['stock_code', 'name', 'category', 'image_url', 'unit_price']);
        if ($request->hasFile('image')) {
            try {
                $data['image_url'] = $this->uploadImage($request->file('image'));
            } catch (ValidationException $exception) {
                $request->flashFormContext();
                throw $exception;
            }
        }

        $product = new Product($data);
        $product->is_active = true;

        try {
            DB::transaction(fn () => $product->save());
        } catch (UniqueConstraintViolationException $exception) {
            $request->flashFormContext();

            if (Sku::whereRaw('LOWER(code) = ?', [strtolower($product->stock_code)])->exists() || Product::whereRaw('LOWER(stock_code) = ?', [strtolower($product->stock_code)])->exists()) {
                throw ValidationException::withMessages([
                    'stock_code' => 'Mã hàng đã được sử dụng.',
                ]);
            }

            report($exception);

            return $this->saveFailure($request);
        } catch (QueryException $exception) {
            $request->flashFormContext();
            report($exception);

            return $this->saveFailure($request);
        }

        $redirect = redirect()
            ->route('admin.products.index')
            ->with('status', 'Đã thêm sản phẩm thành công.');

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function edit(Request $request, Product $product): View
    {
        $replayProductForm = $this->replaysForm($request, $product->getKey());

        return view('admin.products.form', [
            'product' => $product,
            'replayProductForm' => $replayProductForm,
            'returnParams' => $replayProductForm
                ? $this->extractListParams(
                    $request->old('return_status'),
                    $request->old('return_q'),
                    $request->old('return_page'),
                )
                : $this->extractListParams(
                    $request->query('status'),
                    $request->query('q'),
                    $request->query('page'),
                ),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse|JsonResponse
    {
        $data = $request->safe()->only(['name', 'category', 'image_url', 'unit_price']);
        if ($request->hasFile('image')) {
            try {
                $data['image_url'] = $this->uploadImage($request->file('image'));
            } catch (ValidationException $exception) {
                $request->flashFormContext();
                throw $exception;
            }
        }

        try {
            DB::transaction(fn () => $product->update($data));
        } catch (QueryException $exception) {
            $request->flashFormContext();
            report($exception);

            return $this->saveFailure($request);
        }

        $returnParams = $this->extractListParams(
            $request->input('return_status'),
            $request->input('return_q'),
            $request->input('return_page'),
        );

        $redirect = redirect()
            ->route('admin.products.index', $returnParams)
            ->with('status', 'Đã cập nhật sản phẩm thành công.');

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function hide(Request $request, Product $product): RedirectResponse
    {
        $returnParams = $this->extractListParams(
            $request->input('status'),
            $request->input('q'),
            $request->input('page'),
        );

        if (! $product->is_active) {
            return redirect()
                ->route('admin.products.index', $returnParams)
                ->with('status', 'Sản phẩm đã ở trạng thái Đã ẩn.');
        }

        try {
            $product->update(['is_active' => false]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.products.index', $returnParams)
            ->with('status', 'Đã ẩn sản phẩm "'.$product->name.'".');
    }

    public function unhide(Request $request, Product $product): RedirectResponse
    {
        $returnParams = $this->extractListParams(
            $request->input('status'),
            $request->input('q'),
            $request->input('page'),
        );

        if ($product->is_active) {
            return redirect()
                ->route('admin.products.index', $returnParams)
                ->with('status', 'Sản phẩm đã ở trạng thái Đang bán.');
        }

        try {
            $product->update(['is_active' => true]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.products.index', $returnParams)
            ->with('status', 'Đã bỏ ẩn sản phẩm "'.$product->name.'".');
    }

    private function uploadImage(UploadedFile $file): string
    {
        $cfg = config('services.cloudinary', []);
        foreach (['cloud_name', 'api_key', 'api_secret'] as $field) {
            if (! is_string($cfg[$field] ?? null) || trim($cfg[$field]) === '') {
                throw ValidationException::withMessages([
                    'image' => 'Chưa cấu hình Cloudinary trong tệp .env.',
                ]);
            }
        }

        $cloudName = trim($cfg['cloud_name']);
        $apiKey = trim($cfg['api_key']);
        $apiSecret = trim($cfg['api_secret']);
        $folder = trim((string) ($cfg['folder'] ?? 'products'));
        $timestamp = time();

        $signParams = array_filter([
            'folder' => $folder,
            'timestamp' => (string) $timestamp,
        ], fn (string $v): bool => $v !== '');
        ksort($signParams);
        $signature = sha1(
            collect($signParams)->map(fn (string $v, string $k): string => "{$k}={$v}")->implode('&').$apiSecret
        );

        try {
            $payload = [
                'api_key' => $apiKey,
                'timestamp' => $timestamp,
                'signature' => $signature,
            ];
            if ($folder !== '') {
                $payload['folder'] = $folder;
            }

            $stream = fopen($file->getRealPath(), 'r');
            try {
                $response = Http::timeout(20)
                    ->attach('file', $stream, $file->getClientOriginalName())
                    ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", $payload);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'image' => 'Không thể tải ảnh lên Cloudinary. Kiểm tra cấu hình và thử lại.',
            ]);
        }

        $secureUrl = $response->json('secure_url');
        if (! $response->successful() || ! is_string($secureUrl) || $secureUrl === '') {
            throw ValidationException::withMessages([
                'image' => 'Không thể tải ảnh lên Cloudinary. Kiểm tra cấu hình và thử lại.',
            ]);
        }

        return $secureUrl;
    }

    private function saveFailure(ProductRequest $request): RedirectResponse|JsonResponse
    {
        $message = 'Đã xảy ra lỗi. Vui lòng thử lại sau.';

        return $request->expectsJson()
            ? response()->json(['message' => $message], 500)
            : back()->withInput()->with('error', $message);
    }

    private function replaysForm(Request $request, int|string $formContext): bool
    {
        $session = $request->session();
        $previousForm = $session->get(ProductRequest::FORM_CONTEXT);

        if ($previousForm !== null && $previousForm !== $formContext) {
            $session->keep([ProductRequest::FORM_CONTEXT, '_old_input', 'errors', 'error']);
        }

        return $previousForm === $formContext;
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
        $like = '%'.$escaped.'%';
        $lowerLike = '%'.mb_strtolower($escaped, 'UTF-8').'%';

        $query->where(function (Builder $builder) use ($like, $lowerLike): void {
            $builder->whereRaw("LOWER(stock_code) LIKE ? ESCAPE '!'", [$lowerLike])
                ->orWhereRaw("name LIKE ? ESCAPE '!'", [$like]);
        });
    }

    private function normalizeStatus(mixed $status): string
    {
        return in_array($status, ['active', 'hidden'], true) ? (string) $status : 'all';
    }

    private function normalizeSearch(mixed $search): string
    {
        return is_string($search) ? trim($search) : '';
    }

    /**
     * @return array<string, int|string>
     */
    private function buildListParams(string $status, string $search, int $page): array
    {
        $params = [];

        if ($status !== 'all') {
            $params['status'] = $status;
        }
        if ($search !== '') {
            $params['q'] = $search;
        }
        if ($page > 1) {
            $params['page'] = $page;
        }

        return $params;
    }

    public function template(ExcelSpreadsheetService $excel): BinaryFileResponse
    {
        return $excel->downloadXlsx(
            'mau-import-san-pham.xlsx',
            ['stock_code', 'name', 'category', 'image_url', 'unit_price', 'is_active', 'stock_quantity'],
            [
                ['SP-DEMO-01', 'Kem đánh răng thảo dược 150g', 'Phụ kiện & chăm sóc cá nhân', '', 35000, 1, 50],
                ['SP-DEMO-02', 'Bàn chải lông mềm', 'Phụ kiện & chăm sóc cá nhân', '', 22000, 1, 20],
            ]
        );
    }

    public function export(Request $request, ExcelSpreadsheetService $excel): BinaryFileResponse
    {
        $statusFilter = $this->normalizeStatus($request->query('status'));
        $search = $this->normalizeSearch($request->query('q'));

        $query = Product::query();
        $this->applySearch($query, $search);

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'hidden') {
            $query->where('is_active', false);
        }

        $rows = [];
        $query->with('skus')->orderByDesc('is_active')->orderByDesc('id')->chunk(500, function ($chunk) use (&$rows): void {
            foreach ($chunk as $product) {
                $rows[] = [
                    $product->stock_code,
                    $product->name,
                    $product->category,
                    $product->image_url,
                    (float) $product->unit_price,
                    $product->statusLabel(),
                    $product->skus->firstWhere('is_primary', true)?->stock,
                ];
            }
        });

        return $excel->downloadXlsx(
            'danh-sach-san-pham.xlsx',
            ['Mã SP', 'Tên sản phẩm', 'Danh mục', 'URL ảnh', 'Đơn giá', 'Trạng thái', 'Tồn kho SKU gốc'],
            $rows
        );
    }

    public function import(Request $request, ExcelSpreadsheetService $excel): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ], [
            'file.required' => 'Vui lòng chọn tệp Excel hoặc CSV để nhập.',
            'file.mimes' => 'Chỉ hỗ trợ tệp định dạng .xlsx hoặc .csv.',
        ]);

        $uploaded = $validated['file'];

        try {
            $rows = $excel->readRows($uploaded->getRealPath(), (string) $uploaded->getClientOriginalExtension());
        } catch (Throwable) {
            return redirect()
                ->route('admin.products.index')
                ->with('error', 'Không thể đọc tệp Excel/CSV. Vui lòng dùng đúng tệp mẫu.');
        }

        if (count($rows) < 2) {
            return redirect()
                ->route('admin.products.index')
                ->with('error', 'Tệp không có dữ liệu sản phẩm để nhập.');
        }

        $header = array_map(fn (string $h): string => mb_strtolower(trim($h)), $rows[0]);
        $codeIdx = array_search('stock_code', $header, true);
        $nameIdx = array_search('name', $header, true);
        $priceIdx = array_search('unit_price', $header, true);
        $activeIdx = array_search('is_active', $header, true);

        if ($codeIdx === false || $nameIdx === false || $priceIdx === false) {
            return redirect()
                ->route('admin.products.index')
                ->with('error', 'Thiếu cột bắt buộc (stock_code, name, unit_price). Hãy tải tệp mẫu để đối chiếu.');
        }

        $stockIdx = array_search('stock_quantity', $header, true);
        $categoryIdx = array_search('category', $header, true);
        $imageUrlIdx = array_search('image_url', $header, true);
        $rules = ProductRequest::productRules() + [
            'stock_code' => ['required', 'alpha_dash:ascii', 'max:32'],
            'is_active' => ['boolean'],
            'stock_quantity' => ['integer', 'min:0', 'max:2147483647'],
        ];

        try {
            [$created, $updated] = DB::transaction(function () use ($rows, $rules, $codeIdx, $nameIdx, $priceIdx, $activeIdx, $stockIdx, $categoryIdx, $imageUrlIdx) {
                $created = $updated = 0;
                foreach (array_slice($rows, 1, null, true) as $i => $row) {
                    $data = [
                        'stock_code' => strtoupper($row[$codeIdx] ?? ''),
                        'name' => $row[$nameIdx] ?? '',
                        'unit_price' => str_replace(',', '.', $row[$priceIdx] ?? ''),
                    ];
                    if ($categoryIdx !== false) {
                        $category = trim((string) ($row[$categoryIdx] ?? ''));
                        $data['category'] = $category !== '' ? $category : null;
                    }
                    if ($imageUrlIdx !== false) {
                        $imageUrl = trim((string) ($row[$imageUrlIdx] ?? ''));
                        $data['image_url'] = $imageUrl !== '' ? $imageUrl : null;
                    }
                    if ($stockIdx !== false && ($row[$stockIdx] ?? '') !== '') {
                        $data['stock_quantity'] = $row[$stockIdx];
                    }
                    if ($activeIdx !== false && ($row[$activeIdx] ?? '') !== '') {
                        $data['is_active'] = match (mb_strtolower($row[$activeIdx])) {
                            '0', 'false', 'no', 'ẩn', 'đã ẩn', 'hidden' => false,
                            '1', 'true', 'yes', 'đang bán', 'active' => true,
                            default => null,
                        };
                    }

                    $validator = Validator::make($data, $rules);
                    if ($validator->fails()) {
                        $field = array_key_first($validator->failed());
                        throw ValidationException::withMessages(['file' => 'Dòng '.($i + 1).": cột {$field} không hợp lệ. Hãy sửa tệp và nhập lại."]);
                    }
                    $stock = $data['stock_quantity'] ?? null;
                    unset($data['stock_quantity']);
                    $product = Product::updateOrCreate(['stock_code' => $data['stock_code']], $data);
                    if ($stock !== null) {
                        $product->setPrimaryStock((int) $stock, auth()->id(), 'Nhập Excel sản phẩm');
                    }
                    $product->wasRecentlyCreated ? $created++ : $updated++;
                }

                return [$created, $updated];
            }, 3);
        } catch (ValidationException $e) {
            return back()->with('error', $e->errors()['file'][0]);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Không thể lưu sản phẩm. Chưa nhập dòng nào. Vui lòng thử lại sau.');
        }

        $msg = "Đã nhập xong: thêm mới {$created}, cập nhật {$updated} sản phẩm.";

        return redirect()->route('admin.products.index')->with('status', $msg);
    }

    /**
     * @return array<string, int|string>
     */
    private function extractListParams(mixed $status, mixed $search, mixed $page): array
    {
        $parsedPage = is_scalar($page) ? filter_var($page, FILTER_VALIDATE_INT) : false;

        return $this->buildListParams(
            $this->normalizeStatus($status),
            $this->normalizeSearch($search),
            $parsedPage !== false && $parsedPage > 1 ? $parsedPage : 1,
        );
    }
}
