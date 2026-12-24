<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use App\Services\AdminCounts;
use App\Services\CloudinaryUploader;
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
                ->with('category')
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
            'categories' => Category::orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(ProductRequest $request, CloudinaryUploader $uploader): RedirectResponse|JsonResponse
    {
        $data = $request->safe()->only(['stock_code', 'name', 'category_id', 'image_url', 'unit_price']);
        if ($request->hasFile('image')) {
            try {
                $data['image_url'] = $uploader->upload($request->file('image'), 'product_images');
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
            'categories' => Category::orderBy('name')->get(['id', 'code', 'name']),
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

    public function update(ProductRequest $request, Product $product, CloudinaryUploader $uploader): RedirectResponse|JsonResponse
    {
        $oldImageUrl = $product->image_url;
        $data = $request->safe()->only(['name', 'category_id', 'image_url', 'unit_price']);
        if ($request->hasFile('image')) {
            try {
                $data['image_url'] = $uploader->upload($request->file('image'), 'product_images');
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

        if ($oldImageUrl !== ($data['image_url'] ?? $oldImageUrl)) {
            $uploader->destroyByUrl($oldImageUrl);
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
        $query->with(['skus', 'category'])->orderByDesc('is_active')->orderByDesc('id')->chunk(500, function ($chunk) use (&$rows): void {
            foreach ($chunk as $product) {
                $rows[] = [
                    $product->stock_code,
                    $product->name,
                    $product->category?->name,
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
