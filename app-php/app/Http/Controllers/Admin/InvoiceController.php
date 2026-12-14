<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvoiceImportPreviewRequest;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Services\SalesCsvImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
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
        $filteredTotal = $summaryQuery->count();

        $perPage = 25;
        $lastPage = max(1, (int) ceil($filteredTotal / $perPage));

        if ($requestedPage > $lastPage) {
            $request->session()->reflash();

            return redirect()->route('admin.invoices.index', $this->buildListParams($search, $lastPage));
        }

        $query = Invoice::query();
        $this->applySearch($query, $search);

        $items = $filteredTotal > 0
            ? $query
                ->orderByDesc('invoice_date')
                ->orderByDesc('id')
                ->forPage($requestedPage, $perPage)
                ->get()
            : new Collection;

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

        $invoices = (new LengthAwarePaginator(
            $items,
            $filteredTotal,
            $perPage,
            $requestedPage,
            ['path' => Paginator::resolveCurrentPath()]
        ))->withQueryString();

        $storeTotal = $search === '' ? $filteredTotal : Invoice::count();

        return view('admin.invoices.index', [
            'invoices' => $invoices,
            'search' => $search,
            'storeTotal' => $storeTotal,
            'productCount' => Product::count(),
        ]);
    }

    public function createImport(): View
    {
        return view('admin.invoices.import', [
            'preview' => null,
            'previewToken' => null,
            'originalName' => null,
            'productCount' => Product::count(),
            'invoiceCount' => Invoice::count(),
        ]);
    }

    public function previewImport(InvoiceImportPreviewRequest $request, SalesCsvImportService $service): View
    {
        $this->cleanupPreviousPreview($request, $service);

        $uploaded = $service->storeTemporaryUpload($request->file('import_file'));

        try {
            $preview = $service->previewFromPath($uploaded['path'], $uploaded['extension']);
        } catch (ValidationException $exception) {
            $service->deleteTemporaryFile($uploaded['path']);

            throw $exception;
        } catch (Throwable $exception) {
            $service->deleteTemporaryFile($uploaded['path']);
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

        return view('admin.invoices.import', [
            'preview' => $preview,
            'previewToken' => $uploaded['token'],
            'originalName' => $uploaded['original_name'],
            'productCount' => Product::count(),
            'invoiceCount' => Invoice::count(),
        ]);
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

        $lock = Cache::lock('invoice-import:'.$submittedToken, 300);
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
                ->with('error', 'Không thể nhập hóa đơn. Đã giữ nguyên dữ liệu cũ, vui lòng thử lại.');
        } finally {
            $service->deleteTemporaryFile($path);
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
            'productCount' => Product::count(),
            'invoiceCount' => Invoice::count(),
        ]);
    }

    private function cleanupPreviousPreview(Request $request, SalesCsvImportService $service): void
    {
        $previous = $request->session()->pull(self::PREVIEW_SESSION_KEY);
        if (is_array($previous)) {
            $oldPath = $service->resolveTemporaryPath(
                isset($previous['token']) ? (string) $previous['token'] : null,
                isset($previous['extension']) ? (string) $previous['extension'] : null,
            );
            $service->deleteTemporaryFile($oldPath);
        }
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
