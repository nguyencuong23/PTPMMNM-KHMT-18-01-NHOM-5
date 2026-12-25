<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvoiceImportPreviewRequest;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\AdminCounts;
use App\Services\ExcelSpreadsheetService;
use App\Services\SalesCsvImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class InvoiceController extends Controller
{
    private const PREVIEW_SESSION_KEY = 'invoice_import_preview';

    public function index(Request $request): View|RedirectResponse
    {
        $bounds = AdminCounts::invoiceBounds();
        $filters = $this->parseListFilters($request, $bounds);
        $search = $filters['q'];

        $rawPage = $request->query('page');
        $parsedPage = $rawPage === null
            ? 1
            : (is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false);

        if ($rawPage !== null && ($parsedPage === false || $parsedPage < 1)) {
            $request->session()->reflash();

            return redirect()->route('admin.invoices.index', $this->buildListParamsFromFilters($filters, 1));
        }

        $requestedPage = (int) $parsedPage;

        $hasAggFilter = $this->hasAggregateFilters($filters);
        $isAggSort = in_array($filters['sort'], ['lines', 'qty', 'total'], true);
        $onlySearchFilter = $search !== ''
            && $filters['code'] === ''
            && $filters['date_from'] === null
            && $filters['date_to'] === null
            && ! $hasAggFilter;
        $noFilters = $search === ''
            && $filters['code'] === ''
            && $filters['date_from'] === null
            && $filters['date_to'] === null
            && ! $hasAggFilter;

        if ($hasAggFilter || $isAggSort) {
            $aggBase = $this->buildAggregateQuery($filters);
            $filteredTotal = DB::query()->fromSub((clone $aggBase)->select('invoices.id'), 'filtered')->count();
        } else {
            $summaryQuery = Invoice::query();
            $this->applyBaseFilters($summaryQuery, $filters);
            $filteredTotal = ($noFilters || $onlySearchFilter)
                ? AdminCounts::invoices($summaryQuery, $search)
                : $summaryQuery->count();
        }

        $perPage = 25;
        $lastPage = max(1, (int) ceil($filteredTotal / $perPage));

        if ($requestedPage > $lastPage) {
            $request->session()->reflash();

            return redirect()->route('admin.invoices.index', $this->buildListParamsFromFilters($filters, $lastPage));
        }

        $sortMap = [
            'code' => 'invoice_no',
            'date' => 'invoice_date',
            'lines' => 'items_count',
            'qty' => 'total_quantity',
            'total' => 'total_amount',
        ];
        $sortCol = $filters['sort'];
        $sortDir = $filters['dir'];
        $column = $sortCol !== null ? $sortMap[$sortCol] : 'invoice_date';
        $direction = $sortDir ?? 'desc';

        if ($filteredTotal === 0) {
            $items = new Collection;
        } elseif ($hasAggFilter || $isAggSort) {
            $items = $this->buildAggregateQuery($filters)
                ->select('invoices.id', 'invoices.invoice_no', 'invoices.invoice_date')
                ->selectRaw('COUNT(line.id) as items_count, COALESCE(SUM(line.quantity), 0) as total_quantity, COALESCE(SUM(line.quantity * line.unit_price), 0) as total_amount')
                ->orderBy($column, $direction)
                ->orderByDesc('invoices.id')
                ->forPage($requestedPage, $perPage)
                ->get();
        } else {
            $query = Invoice::query();
            $this->applyBaseFilters($query, $filters);
            $query->orderBy($column, $direction)->orderByDesc('id');

            // Limit the page before joining line items, then restore its order after grouping.
            $page = $query->forPage($requestedPage, $perPage);
            $items = Invoice::query()->fromSub($page, 'i')
                ->leftJoin('invoice_items as line', 'line.invoice_id', '=', 'i.id')
                ->select('i.id', 'i.invoice_no', 'i.invoice_date')
                ->selectRaw('COUNT(line.id) as items_count, COALESCE(SUM(line.quantity), 0) as total_quantity, COALESCE(SUM(line.quantity * line.unit_price), 0) as total_amount')
                ->groupBy('i.id', 'i.invoice_no', 'i.invoice_date')
                ->orderBy("i.$column", $direction)
                ->orderByDesc('i.id')->get();
        }

        $invoices = (new LengthAwarePaginator(
            $items,
            $filteredTotal,
            $perPage,
            $requestedPage,
            ['path' => Paginator::resolveCurrentPath()]
        ))->withQueryString();

        $storeTotal = $noFilters ? $filteredTotal : AdminCounts::invoices();

        return view('admin.invoices.index', [
            'invoices' => $invoices,
            'search' => $search,
            'filters' => $filters,
            'bounds' => $bounds,
            'sortCol' => $sortCol,
            'sortDir' => $sortDir,
            'storeTotal' => $storeTotal,
            'productCount' => AdminCounts::products()['total'],
        ]);
    }

    public function createImport(Request $request, SalesCsvImportService $service): View|RedirectResponse
    {
        if ($request->query('upload_error') === 'too_large') {
            return redirect()
                ->route('admin.invoices.import')
                ->with('error', 'Tệp tải lên vượt quá giới hạn dung lượng cho phép của máy chủ.');
        }

        $preview = null;
        $previewToken = null;
        $originalName = null;
        $errorPaginator = null;
        $invoicePaginator = null;
        $activeTab = 'invoices';

        $sessionData = $request->session()->get(self::PREVIEW_SESSION_KEY);
        if (is_array($sessionData) && is_string($sessionData['token'] ?? null)) {
            $cached = $service->loadPreviewCache($sessionData['token']);
            if ($cached !== null) {
                $preview = $cached;
                $previewToken = $sessionData['token'];
                $originalName = (string) ($sessionData['original_name'] ?? '');
                $perPage = (int) ($cached['preview_page_size'] ?? SalesCsvImportService::PREVIEW_PAGE_SIZE);

                $requestedTab = $request->query('tab');
                $defaultTab = ((int) ($cached['new_invoices_count'] ?? 0) > 0 || (int) ($cached['error_count'] ?? 0) === 0)
                    ? 'invoices'
                    : 'errors';
                $activeTab = in_array($requestedTab, ['invoices', 'errors'], true)
                    ? (string) $requestedTab
                    : $defaultTab;

                $errorPaginator = $this->paginatePreviewList(
                    $cached['errors'] ?? [],
                    $this->parsePositivePage($request->query('error_page')),
                    $perPage,
                    'error_page',
                    'preview-tabs'
                );

                $invoicePaginator = $this->paginatePreviewList(
                    $cached['preview_invoices'] ?? [],
                    $this->parsePositivePage($request->query('invoice_page')),
                    $perPage,
                    'invoice_page',
                    'preview-tabs'
                );
            } else {
                $request->session()->forget(self::PREVIEW_SESSION_KEY);
            }
        }

        return view('admin.invoices.import', [
            'preview' => $preview,
            'previewToken' => $previewToken,
            'originalName' => $originalName,
            'activeTab' => $activeTab,
            'errorPaginator' => $errorPaginator,
            'invoicePaginator' => $invoicePaginator,
            'productCount' => AdminCounts::products()['total'],
            'invoiceCount' => AdminCounts::invoices(),
        ]);
    }

    public function previewImport(InvoiceImportPreviewRequest $request, SalesCsvImportService $service): RedirectResponse|JsonResponse
    {
        $this->cleanupPreviousPreview($request, $service);

        $uploaded = $service->storeTemporaryUpload($request->file('import_file'));

        try {
            $preview = $service->previewFromPath($uploaded['path'], $uploaded['extension']);
            $service->savePreviewCache($uploaded['token'], $preview);
        } catch (ValidationException $exception) {
            $service->deleteTemporaryFile($uploaded['path']);
            $service->deletePreviewCache($uploaded['token']);

            throw $exception;
        } catch (Throwable $exception) {
            $service->deleteTemporaryFile($uploaded['path']);
            $service->deletePreviewCache($uploaded['token']);
            report($exception);

            throw ValidationException::withMessages([
                'import_file' => 'Không thể đọc tệp vừa tải lên. Vui lòng kiểm tra lại định dạng.',
            ]);
        }

        $request->session()->put(self::PREVIEW_SESSION_KEY, [
            'token' => $uploaded['token'],
            'extension' => $uploaded['extension'],
            'original_name' => $uploaded['original_name'],
        ]);

        return $request->expectsJson()
            ? response()->json(['redirect' => route('admin.invoices.import')])
            : redirect()->route('admin.invoices.import');
    }

    public function resetImport(Request $request, SalesCsvImportService $service): RedirectResponse
    {
        $this->cleanupPreviousPreview($request, $service);

        return redirect()->route('admin.invoices.import');
    }

    public function confirmImport(Request $request, SalesCsvImportService $service): RedirectResponse
    {
        $sessionData = $request->session()->get(self::PREVIEW_SESSION_KEY);
        $submittedToken = $request->input('token');

        if (! is_array($sessionData)
            || ! is_string($submittedToken)
            || ! hash_equals((string) ($sessionData['token'] ?? ''), $submittedToken)) {
            return redirect()
                ->route('admin.invoices.import')
                ->with('error', 'Phiên xem trước đã hết hạn hoặc không hợp lệ. Vui lòng tải lại tệp.');
        }

        $lock = Cache::lock('invoice-import:global', 300);
        if (! $lock->get()) {
            return redirect()
                ->route('admin.invoices.index')
                ->with('status', 'Yêu cầu nhập tệp đang được xử lý.');
        }

        $extension = (string) ($sessionData['extension'] ?? 'csv');
        $path = $service->resolveTemporaryPath($submittedToken, $extension);

        $request->session()->forget(self::PREVIEW_SESSION_KEY);
        $request->session()->save();

        if ($path === null) {
            $lock->release();

            return redirect()
                ->route('admin.invoices.import')
                ->with('error', 'Tệp tạm để nhập không còn tồn tại. Vui lòng tải lại tệp.');
        }

        try {
            $result = $service->importFromPath($path, $extension);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.invoices.import')
                ->with('error', 'Quá trình nhập hóa đơn bị gián đoạn. Một phần hóa đơn có thể đã được lưu; bạn có thể tải lại tệp để tiếp tục (hóa đơn trùng sẽ tự bỏ qua).');
        } finally {
            $service->deleteTemporaryFile($path);
            $service->deletePreviewCache($submittedToken);
            $lock->release();
        }

        if ($result['imported_invoices'] === 0) {
            $message = $result['skipped_duplicates'] > 0
                ? "Không có hóa đơn mới nào được nhập (đã bỏ qua {$result['skipped_duplicates']} hóa đơn trùng)."
                : 'Không có hóa đơn hợp lệ nào được nhập.';

            return redirect()->route('admin.invoices.index')->with('status', $message);
        }

        $message = "Đã nhập {$result['imported_invoices']} hóa đơn ({$result['imported_items']} dòng hàng) vào danh sách hóa đơn.";
        if ($result['skipped_duplicates'] > 0) {
            $message .= " Đã bỏ qua {$result['skipped_duplicates']} hóa đơn trùng.";
        }

        return redirect()->route('admin.invoices.index')->with('status', $message);
    }

    public function show(Request $request, Invoice $invoice): View
    {
        $invoice->load(['items' => fn ($query) => $query->orderBy('id'), 'items.product']);

        $returnParams = $this->extractListParams(
            $request->query('q'),
            $request->query('page'),
        );

        return view('admin.invoices.show', [
            'invoice' => $invoice,
            'returnParams' => $returnParams,
            'productCount' => AdminCounts::products()['total'],
            'invoiceCount' => AdminCounts::invoices(),
        ]);
    }

    private function cleanupPreviousPreview(Request $request, SalesCsvImportService $service): void
    {
        $previous = $request->session()->pull(self::PREVIEW_SESSION_KEY);
        if (is_array($previous)) {
            $oldToken = isset($previous['token']) ? (string) $previous['token'] : null;
            $oldPath = $service->resolveTemporaryPath(
                $oldToken,
                isset($previous['extension']) ? (string) $previous['extension'] : null,
            );
            $service->deleteTemporaryFile($oldPath);
            $service->deletePreviewCache($oldToken);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginatePreviewList(
        array $rows,
        int $requestedPage,
        int $perPage,
        string $pageName,
        string $fragment
    ): LengthAwarePaginator {
        $total = count($rows);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($requestedPage, $lastPage));
        $slice = $total > 0 ? array_slice($rows, ($page - 1) * $perPage, $perPage) : [];

        return (new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $page,
            [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        ))->withQueryString()->fragment($fragment);
    }

    private function parsePositivePage(mixed $rawPage): int
    {
        $parsed = is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false;

        return $parsed !== false && $parsed >= 1 ? (int) $parsed : 1;
    }

    /**
     * @param  Builder<Invoice>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
        $lowerLike = '%'.mb_strtolower($escaped, 'UTF-8').'%';

        $query->whereRaw("LOWER(invoice_no) LIKE ? ESCAPE '!'", [$lowerLike]);
    }

    private function normalizeSearch(mixed $search): string
    {
        return is_string($search) ? trim($search) : '';
    }

    /**
     * @param  array{max_lines: int, max_qty: int, max_total: int}  $bounds
     * @return array{
     *     q: string,
     *     code: string,
     *     date_from: ?string,
     *     date_to: ?string,
     *     lines_min: ?int,
     *     lines_max: ?int,
     *     qty_min: ?int,
     *     qty_max: ?int,
     *     total_min: ?int,
     *     total_max: ?int,
     *     sort: ?string,
     *     dir: ?string
     * }
     */
    private function parseListFilters(Request $request, array $bounds): array
    {
        $parseDate = static function (mixed $raw): ?string {
            if (! is_string($raw)) {
                return null;
            }
            $value = trim($raw);
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return null;
            }
            [$year, $month, $day] = array_map('intval', explode('-', $value));

            return checkdate($month, $day, $year) ? $value : null;
        };

        $parseRange = static function (mixed $rawMin, mixed $rawMax, int $maxBound): array {
            $parseOne = static function (mixed $raw) use ($maxBound): ?int {
                if ($raw === null || $raw === '' || ! is_scalar($raw) || $maxBound <= 0) {
                    return null;
                }
                $parsed = filter_var($raw, FILTER_VALIDATE_INT);

                return $parsed === false ? null : max(0, min($maxBound, $parsed));
            };

            $min = $parseOne($rawMin);
            $max = $parseOne($rawMax);
            if ($min !== null && $min <= 0) {
                $min = null;
            }
            if ($max !== null && $max >= $maxBound) {
                $max = null;
            }
            if ($min !== null && $max !== null && $min > $max) {
                [$min, $max] = [$max, $min];
            }

            return [$min, $max];
        };

        $dateFrom = $parseDate($request->query('date_from'));
        $dateTo = $parseDate($request->query('date_to'));
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        [$linesMin, $linesMax] = $parseRange($request->query('lines_min'), $request->query('lines_max'), $bounds['max_lines']);
        [$qtyMin, $qtyMax] = $parseRange($request->query('qty_min'), $request->query('qty_max'), $bounds['max_qty']);
        [$totalMin, $totalMax] = $parseRange($request->query('total_min'), $request->query('total_max'), $bounds['max_total']);

        $rawSort = $request->query('sort');
        $sortCol = is_string($rawSort) && in_array($rawSort, ['code', 'date', 'lines', 'qty', 'total'], true) ? $rawSort : null;
        $sortDir = $sortCol !== null
            ? (strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc')
            : null;

        return [
            'q' => $this->normalizeSearch($request->query('q')),
            'code' => $this->normalizeSearch($request->query('code')),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'lines_min' => $linesMin,
            'lines_max' => $linesMax,
            'qty_min' => $qtyMin,
            'qty_max' => $qtyMax,
            'total_min' => $totalMin,
            'total_max' => $totalMax,
            'sort' => $sortCol,
            'dir' => $sortDir,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function hasAggregateFilters(array $filters): bool
    {
        foreach (['lines_min', 'lines_max', 'qty_min', 'qty_max', 'total_min', 'total_max'] as $key) {
            if ($filters[$key] !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Builder<Invoice>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyBaseFilters(Builder $query, array $filters): void
    {
        $this->applySearch($query, (string) $filters['q']);
        if ($filters['code'] !== '') {
            $this->applySearch($query, (string) $filters['code']);
        }
        if ($filters['date_from'] !== null) {
            $query->where('invoices.invoice_date', '>=', $filters['date_from'].' 00:00:00');
        }
        if ($filters['date_to'] !== null) {
            $query->where('invoices.invoice_date', '<=', $filters['date_to'].' 23:59:59');
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Invoice>
     */
    private function buildAggregateQuery(array $filters): Builder
    {
        $query = Invoice::query()
            ->leftJoin('invoice_items as line', 'line.invoice_id', '=', 'invoices.id')
            ->groupBy('invoices.id', 'invoices.invoice_no', 'invoices.invoice_date');

        $this->applyBaseFilters($query, $filters);

        if ($filters['lines_min'] !== null) {
            $query->havingRaw('COUNT(line.id) >= ?', [$filters['lines_min']]);
        }
        if ($filters['lines_max'] !== null) {
            $query->havingRaw('COUNT(line.id) <= ?', [$filters['lines_max']]);
        }
        if ($filters['qty_min'] !== null) {
            $query->havingRaw('COALESCE(SUM(line.quantity), 0) >= ?', [$filters['qty_min']]);
        }
        if ($filters['qty_max'] !== null) {
            $query->havingRaw('COALESCE(SUM(line.quantity), 0) <= ?', [$filters['qty_max']]);
        }
        if ($filters['total_min'] !== null) {
            $query->havingRaw('COALESCE(SUM(line.quantity * line.unit_price), 0) >= ?', [$filters['total_min']]);
        }
        if ($filters['total_max'] !== null) {
            $query->havingRaw('COALESCE(SUM(line.quantity * line.unit_price), 0) <= ?', [$filters['total_max']]);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|string>
     */
    private function buildListParamsFromFilters(array $filters, int $page): array
    {
        $params = [];
        foreach (['q', 'code', 'date_from', 'date_to', 'lines_min', 'lines_max', 'qty_min', 'qty_max', 'total_min', 'total_max', 'sort', 'dir'] as $key) {
            $val = $filters[$key] ?? null;
            if ($val !== null && $val !== '') {
                $params[$key] = $val;
            }
        }
        if ($page > 1) {
            $params['page'] = $page;
        }

        return $params;
    }

    /**
     * @return array<string, int|string>
     */
    private function buildListParams(string $search, int $page): array
    {
        $params = [];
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
            'mau-import-hoa-don.xlsx',
            ['InvoiceNo', 'StockCode', 'Description', 'Quantity', 'InvoiceDate', 'UnitPrice'],
            [
                ['HD-DEMO-001', 'DEMO-KDR', 'Kem đánh răng', 2, '2026-12-18 10:30:00', 25000],
                ['HD-DEMO-001', 'DEMO-BC', 'Bàn chải', 1, '2026-12-18 10:30:00', 15000],
            ]
        );
    }

    public function export(Request $request, ExcelSpreadsheetService $excel): BinaryFileResponse
    {
        $bounds = AdminCounts::invoiceBounds();
        $filters = $this->parseListFilters($request, $bounds);

        return $excel->downloadXlsx(
            'danh-sach-hoa-don.xlsx',
            ['Mã HĐ', 'Ngày hóa đơn', 'Số dòng hàng', 'Tổng số lượng', 'Tổng tiền (GBP)'],
            $this->exportRows($filters)
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function exportRows(array $filters): \Generator
    {
        $sortMap = [
            'code' => 'invoice_no',
            'date' => 'invoice_date',
            'lines' => 'items_count',
            'qty' => 'total_quantity',
            'total' => 'total_amount',
        ];
        $hasAgg = $this->hasAggregateFilters($filters) || in_array($filters['sort'], ['lines', 'qty', 'total'], true);
        $column = $filters['sort'] !== null ? $sortMap[$filters['sort']] : 'invoice_date';
        $direction = $filters['dir'] ?? 'desc';

        if ($hasAgg) {
            $invoices = $this->buildAggregateQuery($filters)
                ->select('invoices.id', 'invoices.invoice_no', 'invoices.invoice_date')
                ->selectRaw('COUNT(line.id) as items_count, COALESCE(SUM(line.quantity), 0) as total_quantity, COALESCE(SUM(line.quantity * line.unit_price), 0) as total_amount')
                ->orderBy($column, $direction)
                ->orderByDesc('invoices.id');
        } else {
            $invoices = Invoice::query();
            $this->applyBaseFilters($invoices, $filters);
            $invoices->orderBy($column, $direction)->orderByDesc('id');
        }

        for ($page = 1; ; $page++) {
            $items = $invoices->forPage($page, 500)->get();
            if ($items->isEmpty()) {
                break;
            }

            if (! $hasAgg) {
                $this->attachTotals($items);
            }
            foreach ($items as $invoice) {
                yield [
                    $invoice->invoice_no,
                    $invoice->formattedInvoiceDate(),
                    (int) $invoice->items_count,
                    (int) $invoice->total_quantity,
                    round((float) $invoice->total_amount, 2),
                ];
            }
        }
    }

    private function attachTotals(Collection $items): void
    {
        if ($items->isNotEmpty()) {
            $aggregates = InvoiceItem::query()
                ->whereIn('invoice_id', $items->pluck('id')->all())
                ->groupBy('invoice_id')
                ->selectRaw('invoice_id, COUNT(*) as items_count, COALESCE(SUM(quantity), 0) as total_quantity, COALESCE(SUM(quantity * unit_price), 0) as total_amount')
                ->get()
                ->keyBy('invoice_id');

            foreach ($items as $invoice) {
                $stats = $aggregates->get($invoice->id);
                $invoice->setAttribute('items_count', (int) ($stats->items_count ?? 0));
                $invoice->setAttribute('total_quantity', (int) ($stats->total_quantity ?? 0));
                $invoice->setAttribute('total_amount', (float) ($stats->total_amount ?? 0));
            }
        }
    }

    /**
     * @return array<string, int|string>
     */
    private function extractListParams(mixed $search, mixed $page): array
    {
        $parsedPage = is_scalar($page) ? filter_var($page, FILTER_VALIDATE_INT) : false;

        return $this->buildListParams(
            $this->normalizeSearch($search),
            $parsedPage !== false && $parsedPage > 1 ? $parsedPage : 1,
        );
    }
}
