<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $statusFilter = $this->normalizeStatus($request->query('status'));
        $search = $this->normalizeSearch($request->query('q'));
        $groups = $this->availableGroups();
        $requestedGroup = $this->normalizeGroup($request->query('group'));
        $groupFilter = array_key_exists($requestedGroup, $groups) ? $requestedGroup : '';

        $rawPage = $request->query('page');
        $parsedPage = $rawPage === null
            ? 1
            : (is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false);

        if ($rawPage !== null && ($parsedPage === false || $parsedPage < 1)) {
            $request->session()->reflash();

            return redirect()->route('admin.products.index', $this->buildListParams($statusFilter, $groupFilter, $search, 1));
        }

        $requestedPage = (int) $parsedPage;

        $query = Product::query();
        $this->applyGroupFilter($query, $groupFilter);
        $this->applySearch($query, $search);

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'hidden') {
            $query->where('is_active', false);
        }

        $products = $query
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        if ($requestedPage > $products->lastPage()) {
            $request->session()->reflash();

            return redirect()->route(
                'admin.products.index',
                $this->buildListParams($statusFilter, $groupFilter, $search, $products->lastPage())
            );
        }

        $summaryQuery = Product::query();
        $this->applyGroupFilter($summaryQuery, $groupFilter);
        $this->applySearch($summaryQuery, $search);

        $summary = $summaryQuery
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) as active')
            ->first();

        $totalCount = (int) ($summary->total ?? 0);
        $activeCount = (int) ($summary->active ?? 0);
        $hiddenCount = $totalCount - $activeCount;
        $storeTotal = ($search === '' && $groupFilter === '') ? $totalCount : Product::count();

        return view('admin.products.index', [
            'products' => $products,
            'statusFilter' => $statusFilter,
            'groupFilter' => $groupFilter,
            'groups' => $groups,
            'search' => $search,
            'storeTotal' => $storeTotal,
            'counts' => [
                'all' => $totalCount,
                'active' => $activeCount,
                'hidden' => $hiddenCount,
            ],
        ]);
    }

    public function hide(Request $request, Product $product): RedirectResponse
    {
        $returnParams = $this->extractReturnParams($request);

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
        $returnParams = $this->extractReturnParams($request);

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

    /**
     * @return array<string, int>
     */
    private function availableGroups(): array
    {
        $codes = Product::query()
            ->toBase()
            ->whereRaw("(stock_code LIKE '%-%' OR stock_code LIKE '%!_%' ESCAPE '!')")
            ->select(['id', 'stock_code'])
            ->lazyById();

        $groups = [];
        foreach ($codes as $product) {
            if (preg_match('/^([A-Za-z0-9]+)[-_]/', $product->stock_code, $matches) === 1) {
                $prefix = strtoupper($matches[1]);
                $groups[$prefix] = ($groups[$prefix] ?? 0) + 1;
            }
        }

        ksort($groups);

        return $groups;
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applyGroupFilter(Builder $query, string $group): void
    {
        if ($group === '') {
            return;
        }

        $query->where(function (Builder $builder) use ($group): void {
            $builder->whereRaw("UPPER(stock_code) LIKE ? ESCAPE '!'", [$group.'-%'])
                ->orWhereRaw("UPPER(stock_code) LIKE ? ESCAPE '!'", [$group.'!_%']);
        });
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

    private function normalizeGroup(mixed $group): string
    {
        if (! is_string($group)) {
            return '';
        }

        $normalized = strtoupper(trim($group));

        return preg_match('/^[A-Z0-9]+$/', $normalized) === 1 ? $normalized : '';
    }

    private function normalizeSearch(mixed $search): string
    {
        return is_string($search) ? trim($search) : '';
    }

    /**
     * @return array<string, int|string>
     */
    private function buildListParams(string $status, string $group, string $search, int $page): array
    {
        $params = [];

        if ($status !== 'all') {
            $params['status'] = $status;
        }
        if ($group !== '') {
            $params['group'] = $group;
        }
        if ($search !== '') {
            $params['q'] = $search;
        }
        if ($page > 1) {
            $params['page'] = $page;
        }

        return $params;
    }

    /**
     * @return array<string, int|string>
     */
    private function extractReturnParams(Request $request): array
    {
        $status = $this->normalizeStatus($request->input('status'));
        $group = $this->normalizeGroup($request->input('group'));
        $search = $this->normalizeSearch($request->input('q'));
        $rawPage = $request->input('page');
        $parsedPage = is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false;
        $page = $parsedPage !== false && $parsedPage > 1 ? $parsedPage : 1;

        return $this->buildListParams($status, $group, $search, $page);
    }
}
