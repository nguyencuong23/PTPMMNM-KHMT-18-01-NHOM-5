<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Models\Sku;
use App\Services\ExcelSpreadsheetService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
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

        $summary = $summaryQuery
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) as active')
            ->first();

        $totalCount = (int) ($summary->total ?? 0);
        $activeCount = (int) ($summary->active ?? 0);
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

        $storeTotal = $search === '' ? $totalCount : Product::count();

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
        $product = new Product($request->safe()->only(['stock_code', 'name', 'unit_price']));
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
        try {
            DB::transaction(fn () => $product->update($request->safe()->only(['name', 'unit_price'])));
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
            ['stock_code', 'name', 'unit_price', 'is_active'],
            [
                ['SP-DEMO-01', 'Kem đánh răng thảo dược 150g', 35000, 1],
                ['SP-DEMO-02', 'Bàn chải lông mềm', 22000, 1],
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
        $query->orderByDesc('is_active')->orderByDesc('id')->chunk(500, function ($chunk) use (&$rows): void {
            foreach ($chunk as $product) {
                $rows[] = [
                    $product->stock_code,
                    $product->name,
                    (float) $product->unit_price,
                    $product->statusLabel(),
                ];
            }
        });

        return $excel->downloadXlsx(
            'danh-sach-san-pham.xlsx',
            ['Mã SP', 'Tên sản phẩm', 'Đơn giá', 'Trạng thái'],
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

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach (array_slice($rows, 1) as $row) {
            $code = strtoupper(trim((string) ($row[$codeIdx] ?? '')));
            $name = trim((string) ($row[$nameIdx] ?? ''));
            $rawPrice = str_replace([',', ' '], ['.', ''], trim((string) ($row[$priceIdx] ?? '')));
            $price = is_numeric($rawPrice) ? (float) $rawPrice : -1;

            if ($code === '' || $name === '' || $price < 0) {
                $skipped++;

                continue;
            }

            $isActive = true;
            if ($activeIdx !== false && isset($row[$activeIdx]) && $row[$activeIdx] !== '') {
                $rawActive = mb_strtolower(trim((string) $row[$activeIdx]));
                $isActive = ! in_array($rawActive, ['0', 'false', 'no', 'ẩn', 'đã ẩn', 'hidden'], true);
            }

            if (mb_strlen($code) > 32 || $price > 9999999999.99) {
                $skipped++;

                continue;
            }
            try {
                $record = DB::transaction(fn () => Product::updateOrCreate(['stock_code' => $code], [
                    'name' => $name, 'unit_price' => $price, 'is_active' => $isActive,
                ]));
                $record->wasRecentlyCreated ? $created++ : $updated++;
            } catch (UniqueConstraintViolationException) {
                $skipped++;
            }
        }

        if ($created === 0 && $updated === 0) {
            return redirect()
                ->route('admin.products.index')
                ->with('error', 'Không có dòng hợp lệ nào được nhập. Vui lòng kiểm tra lại dữ liệu.');
        }

        $msg = "Đã nhập xong: thêm mới {$created}, cập nhật {$updated} sản phẩm".($skipped > 0 ? " (bỏ qua {$skipped} dòng lỗi)." : '.');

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
