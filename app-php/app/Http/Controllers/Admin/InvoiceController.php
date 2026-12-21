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
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class InvoiceController extends Controller
{
    private const PREVIEW_SESSION_KEY = 'invoice_import_preview';

    public function index(Request $request): View|RedirectResponse
    {
        $search = $this->normalizeSearch($request->query('q'));

        $rawPage = $request->query('page');
        $parsedPage = $rawPage === null
            ? 1
            : (is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false);

        if ($rawPage !== null && ($parsedPage === false || $parsedPage < 1)) {
            $request->session()->reflash();

            return redirect()->route('admin.invoices.index', $this->buildListParams($search, 1));
        }

        $requestedPage = (int) $parsedPage;

        $summaryQuery = Invoice::query();
        $this->applySearch($summaryQuery, $search);
        $filteredTotal = AdminCounts::invoices($summaryQuery, $search);

        $perPage = 25;
        $lastPage = max(1, (int) ceil($filteredTotal / $perPage));

        if ($requestedPage > $lastPage) {
            $request->session()->reflash();

            return redirect()->route('admin.invoices.index', $this->buildListParams($search, $lastPage));
        }

        $query = Invoice::query();
        $this->applySearch($query, $search);

        $sortCol = $request->query('sort');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $column = $sortCol === 'code' ? 'invoice_no' : 'invoice_date';
        $direction = in_array($sortCol, ['code', 'date'], true) ? $sortDir : 'desc';
        $query->orderBy($column, $direction)->orderByDesc('id');

        // Limit the page before joining line items, then restore its order after grouping.
        $page = $query->forPage($requestedPage, $perPage);
        $items = $filteredTotal > 0
            ? Invoice::query()->fromSub($page, 'i')
                ->leftJoin('invoice_items as line', 'line.invoice_id', '=', 'i.id')
                ->select('i.id', 'i.invoice_no', 'i.invoice_date')
                ->selectRaw('COUNT(line.id) as items_count, COALESCE(SUM(line.quantity), 0) as total_quantity, COALESCE(SUM(line.quantity * line.unit_price), 0) as total_amount')
                ->groupBy('i.id', 'i.invoice_no', 'i.invoice_date')
                ->orderBy("i.$column", $direction)
                ->orderByDesc('i.id')->get()
            : new Collection;

        $invoices = (new LengthAwarePaginator(
            $items,
            $filteredTotal,
            $perPage,
            $requestedPage,
            ['path' => Paginator::resolveCurrentPath()]
        ))->withQueryString();

        $storeTotal = $search === '' ? $filteredTotal : AdminCounts::invoices();

        return view('admin.invoices.index', [
            'invoices' => $invoices,
            'search' => $search,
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

        $message = "Đã nhập {$result['imported_invoices']} hóa đơn ({$result['imported_items']} dòng hàng) vào lịch sử bán.";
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
        $search = $this->normalizeSearch($request->query('q'));

        $query = Invoice::query();
        $this->applySearch($query, $search);

        return $excel->downloadXlsx(
            'danh-sach-hoa-don.xlsx',
            ['Mã HĐ', 'Ngày hóa đơn', 'Số dòng hàng', 'Tổng số lượng', 'Tổng tiền (GBP)'],
            $this->exportRows($query)
        );
    }

    private function exportRows(Builder $query): \Generator
    {
        $invoices = $query->orderByDesc('invoice_date')->orderByDesc('id');
        for ($page = 1; ; $page++) {
            $items = $invoices->forPage($page, 500)->get();
            if ($items->isEmpty()) {
                break;
            }

            $this->attachTotals($items);
            foreach ($items as $invoice) {
                yield [
                    $invoice->invoice_no,
                    $invoice->formattedInvoiceDate(),
                    $invoice->items_count,
                    $invoice->total_quantity,
                    round($invoice->total_amount, 2),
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
