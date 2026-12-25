<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeInterface;
use Generator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

class SalesCsvImportService
{
    public const FEE_CODES = ['POST', 'C2', 'DOT', 'M', 'AMAZONFEE', 'S', 'B', 'BANK CHARGES'];

    public const REQUIRED_COLUMNS = ['invoiceno', 'stockcode', 'quantity', 'invoicedate', 'unitprice'];

    public const PREVIEW_PAGE_SIZE = 50;

    private const MAX_XLSX_UNCOMPRESSED_BYTES = 350 * 1024 * 1024;

    private const TEMP_SUBDIR = 'app/private/csv-imports';

    private const TEMP_TTL_SECONDS = 7200;

    private const DATE_FORMATS = [
        'Y-m-d H:i:s',
        'Y-m-d H:i',
        'Y-m-d',
        'd/m/Y H:i:s',
        'd/m/Y H:i',
        'd/m/Y',
        'Y/m/d H:i:s',
        'Y/m/d H:i',
    ];

    /**
     * @return array{token: string, path: string, original_name: string, extension: string}
     */
    public function storeTemporaryUpload(UploadedFile $file): array
    {
        $directory = storage_path(self::TEMP_SUBDIR);
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        $this->purgeExpiredTempFiles($directory);

        $extension = $file->guessExtension() === 'xlsx'
            ? 'xlsx'
            : strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?? 'csv'));

        if (! in_array($extension, ['csv', 'txt', 'xlsx'], true)) {
            $extension = 'csv';
        }

        $token = bin2hex(random_bytes(20));
        $filename = $token.'.'.$extension;
        $file->move($directory, $filename);

        return [
            'token' => $token,
            'path' => $directory.DIRECTORY_SEPARATOR.$filename,
            'original_name' => basename($file->getClientOriginalName()),
            'extension' => $extension,
        ];
    }

    public function resolveTemporaryPath(?string $token, ?string $extension): ?string
    {
        if (! is_string($token) || ! preg_match('/\A[a-f0-9]{40}\z/', $token)) {
            return null;
        }

        if (! is_string($extension) || ! in_array($extension, ['csv', 'txt', 'xlsx'], true)) {
            return null;
        }

        $path = storage_path(self::TEMP_SUBDIR.DIRECTORY_SEPARATOR.$token.'.'.$extension);

        return is_file($path) ? $path : null;
    }

    public function deleteTemporaryFile(?string $path): void
    {
        if (is_string($path) && is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * @param  array<string, mixed>  $preview
     */
    public function savePreviewCache(string $token, array $preview): void
    {
        $path = $this->resolvePreviewCachePath($token);
        if ($path === null) {
            return;
        }

        file_put_contents($path, json_encode($preview, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function loadPreviewCache(?string $token): ?array
    {
        $path = $this->resolvePreviewCachePath($token);
        if ($path === null || ! is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function deletePreviewCache(?string $token): void
    {
        $path = $this->resolvePreviewCachePath($token);
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
    }

    private function resolvePreviewCachePath(?string $token): ?string
    {
        if (! is_string($token) || ! preg_match('/\A[a-f0-9]{40}\z/', $token)) {
            return null;
        }

        return storage_path(self::TEMP_SUBDIR.DIRECTORY_SEPARATOR.$token.'.preview.json');
    }

    /**
     * @return array<string, mixed>
     */
    public function previewFromPath(string $path, string $extension): array
    {
        // shortcut: synchronous parse for large 30MB XLSX; move to queue job if multi-user
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $parsed = $this->parseFile($path, $extension, collectItemsForAllInvoices: false);
        $groupedInvoices = $parsed['invoices'];

        $allInvoiceNos = array_values(array_map(
            fn (array $bucket): string => (string) $bucket['invoice_no'],
            $groupedInvoices
        ));
        $existingSet = $this->buildExistingInvoiceSet($allInvoiceNos);

        $newInvoicesCount = 0;
        $duplicateInvoicesCount = 0;
        $validRowsCount = 0;
        $duplicateRowsCount = 0;
        $previewInvoices = [];

        foreach ($groupedInvoices as $key => $invoiceData) {
            if (isset($existingSet[$key])) {
                $duplicateInvoicesCount++;
                $duplicateRowsCount += $invoiceData['items_count'];

                continue;
            }

            $newInvoicesCount++;
            $validRowsCount += $invoiceData['items_count'];

            $previewInvoices[] = [
                'invoice_no' => $invoiceData['invoice_no'],
                'invoice_date' => $invoiceData['invoice_date']->format('d/m/Y H:i'),
                'items_count' => $invoiceData['items_count'],
                'total_quantity' => $invoiceData['total_quantity'],
                'total_amount' => $invoiceData['total_amount'],
            ];
        }

        $skipped = $parsed['skipped'];
        $skipped['invalid_invoice'] = $parsed['total_data_rows'] - $validRowsCount - $duplicateRowsCount
            - $parsed['error_count'] - $skipped['total'];
        $skipped['total'] += $skipped['invalid_invoice'];

        return [
            'new_invoices_count' => $newInvoicesCount,
            'duplicate_invoices_count' => $duplicateInvoicesCount,
            'valid_rows_count' => $validRowsCount,
            'duplicate_rows_count' => $duplicateRowsCount,
            'skipped' => $skipped,
            'errors' => $parsed['errors'],
            'error_count' => $parsed['error_count'],
            'total_data_rows' => $parsed['total_data_rows'],
            'preview_invoices' => $previewInvoices,
            'preview_page_size' => self::PREVIEW_PAGE_SIZE,
        ];
    }

    /**
     * @return array{imported_invoices: int, imported_items: int, skipped_duplicates: int}
     */
    public function importFromPath(string $path, string $extension): array
    {
        // shortcut: synchronous import for large 30MB XLSX; move to queue job if multi-user
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $parsed = $this->parseFile($path, $extension, collectItemsForAllInvoices: true);
        $groupedInvoices = $parsed['invoices'];

        if ($groupedInvoices === []) {
            return [
                'imported_invoices' => 0,
                'imported_items' => 0,
                'skipped_duplicates' => 0,
            ];
        }

        $importedInvoices = 0;
        $importedItems = 0;
        $skippedDuplicates = 0;
        $now = now();

        foreach (array_chunk(array_keys($groupedInvoices), 200) as $keyChunk) {
            $batchBuckets = [];
            $batchInvoiceNos = [];

            foreach ($keyChunk as $key) {
                $bucket = $groupedInvoices[$key];
                unset($groupedInvoices[$key]);
                $batchBuckets[$key] = $bucket;
                $batchInvoiceNos[] = (string) $bucket['invoice_no'];
            }

            $batchStats = DB::transaction(function () use ($batchBuckets, $batchInvoiceNos, $now): array {
                $existingSet = $this->buildExistingInvoiceSet($batchInvoiceNos);
                $invoiceRecords = [];
                $itemsByKey = [];
                $batchSkipped = 0;

                foreach ($batchBuckets as $key => $bucket) {
                    if (isset($existingSet[$key])) {
                        $batchSkipped++;

                        continue;
                    }

                    $invoiceRecords[] = [
                        'invoice_no' => (string) $bucket['invoice_no'],
                        'invoice_date' => $bucket['invoice_date']->format('Y-m-d H:i:s'),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $itemsByKey[$key] = $bucket['items'];
                }

                if ($invoiceRecords === []) {
                    return ['invoices' => 0, 'items' => 0, 'skipped' => $batchSkipped];
                }

                Invoice::insert($invoiceRecords);
                AdminCounts::invalidate(Invoice::class);

                $newNos = array_values(array_map(
                    fn (array $record): string => (string) $record['invoice_no'],
                    $invoiceRecords
                ));
                $pairs = Invoice::query()
                    ->whereIn('invoice_no', $newNos)
                    ->pluck('id', 'invoice_no')
                    ->all();

                $invoiceIdByKey = [];
                foreach ($pairs as $no => $id) {
                    $invoiceIdByKey[$this->invoiceKey((string) $no)] = (int) $id;
                }

                $itemRecords = [];
                $batchItems = 0;
                foreach ($itemsByKey as $key => $items) {
                    $invoiceId = $invoiceIdByKey[$key] ?? null;
                    if ($invoiceId === null) {
                        continue;
                    }

                    foreach ($items as [$stockCode, $quantity, $unitPrice]) {
                        $itemRecords[] = [
                            'invoice_id' => $invoiceId,
                            'stock_code' => $stockCode,
                            'quantity' => $quantity,
                            'unit_price' => $unitPrice,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                        $batchItems++;

                        if (count($itemRecords) >= 500) {
                            InvoiceItem::insert($itemRecords);
                            $itemRecords = [];
                        }
                    }
                }

                if ($itemRecords !== []) {
                    InvoiceItem::insert($itemRecords);
                }

                return [
                    'invoices' => count($invoiceRecords),
                    'items' => $batchItems,
                    'skipped' => $batchSkipped,
                ];
            }, 3);

            $importedInvoices += $batchStats['invoices'];
            $importedItems += $batchStats['items'];
            $skippedDuplicates += $batchStats['skipped'];
        }

        return [
            'imported_invoices' => $importedInvoices,
            'imported_items' => $importedItems,
            'skipped_duplicates' => $skippedDuplicates,
        ];
    }

    /**
     * @return array{
     *     invoices: array<string, array<string, mixed>>,
     *     skipped: array{cancelled: int, returns: int, fees: int, total: int},
     *     errors: list<array{line: int, invoice_no: string, stock_code: string, reason: string}>,
     *     error_count: int,
     *     total_data_rows: int
     * }
     */
    private function parseFile(string $path, string $extension, bool $collectItemsForAllInvoices): array
    {
        $columnMap = null;
        $invoices = [];
        $invalid = [];
        $skipped = ['cancelled' => 0, 'returns' => 0, 'fees' => 0, 'total' => 0];
        $errors = [];
        $errorCount = 0;
        $totalDataRows = 0;

        foreach ($this->iterateRows($path, $extension) as $rowNumber => $rawRow) {
            if ($columnMap === null) {
                $columnMap = $this->resolveColumnMap($rawRow);

                continue;
            }

            if ($this->isEmptyRow($rawRow)) {
                continue;
            }

            $totalDataRows++;

            $rawInvoiceNo = $rawRow[$columnMap['invoiceno']] ?? null;
            $rawStockCode = $rawRow[$columnMap['stockcode']] ?? null;
            $rawQuantity = $rawRow[$columnMap['quantity']] ?? null;
            $rawInvoiceDate = $rawRow[$columnMap['invoicedate']] ?? null;
            $rawUnitPrice = $rawRow[$columnMap['unitprice']] ?? null;

            $invoiceNo = $this->scalarToTrimmedString($rawInvoiceNo);
            $stockCode = $this->scalarToTrimmedString($rawStockCode);

            if ($invoiceNo !== '' && str_starts_with(strtoupper($invoiceNo), 'C')) {
                $skipped['cancelled']++;
                $skipped['total']++;

                continue;
            }

            if ($this->isNegativeInteger($rawQuantity)) {
                $skipped['returns']++;
                $skipped['total']++;

                continue;
            }

            $upperStockCode = strtoupper($stockCode);
            if ($upperStockCode !== '' && in_array($upperStockCode, self::FEE_CODES, true)) {
                $skipped['fees']++;
                $skipped['total']++;

                continue;
            }

            $parsedRow = $this->validateAndExtractRow(
                $invoiceNo,
                $upperStockCode,
                $rawQuantity,
                $rawInvoiceDate,
                $rawUnitPrice
            );

            $key = $this->invoiceKey($invoiceNo);
            if (isset($parsedRow['invoice_date'], $invoices[$key])
                && $invoices[$key]['invoice_date'] != $parsedRow['invoice_date']) {
                $parsedRow['error'] = 'Ngày giờ không thống nhất giữa các dòng cùng mã hóa đơn.';
            }
            if (isset($parsedRow['error'])) {
                $invalid[$key] = true;
                $errorCount++;
                if (! $collectItemsForAllInvoices) {
                    $errors[] = [
                        'line' => $rowNumber,
                        'invoice_no' => $invoiceNo,
                        'stock_code' => $stockCode,
                        'reason' => $parsedRow['error'],
                    ];
                }

                continue;
            }

            if (isset($invalid[$key])) {
                continue;
            }
            if (! isset($invoices[$key])) {
                $invoices[$key] = [
                    'invoice_no' => $invoiceNo,
                    'invoice_date' => $parsedRow['invoice_date'],
                    'items_count' => 0,
                    'total_quantity' => 0,
                    'total_amount' => 0.0,
                    'items' => [],
                ];
            }

            $invoices[$key]['items_count']++;
            $invoices[$key]['total_quantity'] += $parsedRow['quantity'];
            $invoices[$key]['total_amount'] = round(
                $invoices[$key]['total_amount'] + ((float) $parsedRow['unit_price'] * $parsedRow['quantity']),
                2
            );

            if ($collectItemsForAllInvoices) {
                $invoices[$key]['items'][] = [
                    $upperStockCode,
                    $parsedRow['quantity'],
                    $parsedRow['unit_price'],
                ];
            }
        }

        if ($columnMap === null || $totalDataRows === 0) {
            throw ValidationException::withMessages([
                'import_file' => 'Tệp không có dòng dữ liệu nào để xem trước.',
            ]);
        }

        return [
            'invoices' => array_diff_key($invoices, $invalid),
            'skipped' => $skipped,
            'errors' => $errors,
            'error_count' => $errorCount,
            'total_data_rows' => $totalDataRows,
        ];
    }

    /**
     * @return Generator<int, array<int, mixed>>
     */
    private function iterateRows(string $path, string $extension): Generator
    {
        if ($extension === 'xlsx') {
            $this->assertSafeXlsxArchive($path);

            $reader = new Reader;

            try {
                $reader->open($path);
                $sheets = $reader->getSheetIterator();
                $sheets->rewind();

                if (! $sheets->valid()) {
                    return;
                }

                foreach ($sheets->current()->getRowIterator() as $rowNumber => $row) {
                    yield (int) $rowNumber => $row->toArray();
                }
            } catch (ValidationException $exception) {
                throw $exception;
            } catch (Throwable $exception) {
                report($exception);

                throw ValidationException::withMessages([
                    'import_file' => 'Không thể đọc tệp Excel. Kiểm tra định dạng .xlsx và thử lại.',
                ]);
            } finally {
                $reader->close();
            }

            return;
        }

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages([
                'import_file' => 'Không thể mở tệp CSV vừa tải lên.',
            ]);
        }

        try {
            $rowNumber = 0;
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $rowNumber++;
                if ($rowNumber === 1 && isset($row[0]) && is_string($row[0])) {
                    $row[0] = preg_replace('/\A\xEF\xBB\xBF/', '', $row[0]) ?? $row[0];
                }

                yield $rowNumber => $row;
            }
        } finally {
            fclose($handle);
        }
    }

    private function assertSafeXlsxArchive(string $path): void
    {
        if (! class_exists(\ZipArchive::class)) {
            return;
        }

        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages([
                'import_file' => 'Không thể đọc tệp Excel. Kiểm tra định dạng .xlsx và thử lại.',
            ]);
        }

        try {
            $totalBytes = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $totalBytes += (int) ($stat['size'] ?? 0);
                if ($totalBytes > self::MAX_XLSX_UNCOMPRESSED_BYTES) {
                    throw ValidationException::withMessages([
                        'import_file' => 'Tệp Excel sau khi giải nén vượt quá giới hạn dung lượng cho phép.',
                    ]);
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<int, mixed>  $headerRow
     * @return array<string, int>
     */
    private function resolveColumnMap(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $index => $cell) {
            if (! is_scalar($cell)) {
                continue;
            }

            $normalized = strtolower(trim((string) $cell));
            if ($normalized !== '' && ! isset($map[$normalized])) {
                $map[$normalized] = (int) $index;
            }
        }

        foreach (self::REQUIRED_COLUMNS as $column) {
            if (! isset($map[$column])) {
                throw ValidationException::withMessages([
                    'import_file' => 'Tệp thiếu cột bắt buộc: InvoiceNo, StockCode, Quantity, InvoiceDate, UnitPrice.',
                ]);
            }
        }

        return $map;
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if ($cell instanceof DateTimeInterface) {
                return false;
            }

            if (is_scalar($cell) && trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function scalarToTrimmedString(mixed $value): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return trim((string) $value);
    }

    private function isNegativeInteger(mixed $value): bool
    {
        if (is_int($value)) {
            return $value < 0;
        }

        if (is_float($value)) {
            return $value < 0 && floor($value) === $value;
        }

        if (is_string($value)) {
            return preg_match('/\A-\d+\z/', trim($value)) === 1;
        }

        return false;
    }

    /**
     * @return array{error: string}|array{quantity: int, invoice_date: CarbonImmutable, unit_price: string}
     */
    private function validateAndExtractRow(
        string $invoiceNo,
        string $upperStockCode,
        mixed $rawQuantity,
        mixed $rawInvoiceDate,
        mixed $rawUnitPrice
    ): array {
        if ($invoiceNo === ''
            || preg_match('/\A[A-Za-z0-9_.-]{1,32}\z/', $invoiceNo) !== 1
            || strtolower($invoiceNo) === 'import') {
            return ['error' => 'Mã hóa đơn (InvoiceNo) trống, chứa ký tự không hợp lệ (chỉ dùng chữ, số, ., -, _) hoặc trùng từ khóa "import".'];
        }

        if ($upperStockCode === '' || ! preg_match('/\A[A-Za-z0-9_-]{1,32}\z/', $upperStockCode)) {
            return ['error' => 'Mã hàng (StockCode) trống hoặc không hợp lệ (tối đa 32 ký tự chữ, số, gạch ngang, gạch dưới).'];
        }

        $quantity = $this->parsePositiveInteger($rawQuantity);
        if ($quantity === null) {
            return ['error' => 'Số lượng (Quantity) phải là số nguyên lớn hơn 0.'];
        }

        $invoiceDate = $this->parseInvoiceDate($rawInvoiceDate);
        if ($invoiceDate === null) {
            return ['error' => 'Ngày hóa đơn (InvoiceDate) không đúng định dạng ngày giờ.'];
        }

        $unitPrice = $this->parseUnitPrice($rawUnitPrice);
        if ($unitPrice === null) {
            return ['error' => 'Đơn giá (UnitPrice) phải là số lớn hơn 0 với tối đa 2 chữ số thập phân.'];
        }

        return [
            'quantity' => $quantity,
            'invoice_date' => $invoiceDate,
            'unit_price' => $unitPrice,
        ];
    }

    private function parsePositiveInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 1 && $value <= 4294967295 ? $value : null;
        }

        if (is_float($value)) {
            if ($value >= 1 && $value <= 4294967295 && floor($value) === $value) {
                return (int) $value;
            }

            return null;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if (preg_match('/\A\d+\z/', $trimmed) !== 1) {
                return null;
            }

            $intVal = filter_var($trimmed, FILTER_VALIDATE_INT);
            if ($intVal === false || $intVal < 1 || $intVal > 4294967295) {
                return null;
            }

            return $intVal;
        }

        return null;
    }

    private function parseUnitPrice(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            $floatVal = (float) $value;
            if (! is_finite($floatVal) || $floatVal <= 0 || $floatVal > 9999999999.99) {
                return null;
            }

            if (abs(round($floatVal, 2) - $floatVal) > 1e-9) {
                return null;
            }

            return number_format($floatVal, 2, '.', '');
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if (preg_match('/\A-?\d+(?:\.\d+)?\z/', $trimmed) !== 1) {
            return null;
        }

        if (preg_match('/\.\d{3,}\z/', $trimmed) === 1) {
            return null;
        }

        $floatVal = (float) $trimmed;
        if ($floatVal <= 0 || $floatVal > 9999999999.99) {
            return null;
        }

        return number_format($floatVal, 2, '.', '');
    }

    private function parseInvoiceDate(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        foreach (self::DATE_FORMATS as $format) {
            $parsed = DateTimeImmutable::createFromFormat('!'.$format, $trimmed);
            $lastErrors = DateTimeImmutable::getLastErrors();
            if ($parsed !== false
                && ($lastErrors === false || (($lastErrors['warning_count'] ?? 0) === 0 && ($lastErrors['error_count'] ?? 0) === 0))) {
                return CarbonImmutable::instance($parsed);
            }
        }

        return null;
    }

    private function invoiceKey(string $invoiceNo): string
    {
        return 'n:'.$invoiceNo;
    }

    /**
     * @param  list<string>  $invoiceNos
     * @return array<string, true>
     */
    private function buildExistingInvoiceSet(array $invoiceNos): array
    {
        $existing = [];
        foreach (array_chunk(array_map('strval', $invoiceNos), 500) as $chunk) {
            $found = Invoice::query()->whereIn('invoice_no', $chunk)->pluck('invoice_no')->all();
            foreach ($found as $no) {
                $existing[$this->invoiceKey((string) $no)] = true;
            }
        }

        return $existing;
    }

    private function purgeExpiredTempFiles(string $directory): void
    {
        $threshold = time() - self::TEMP_TTL_SECONDS;
        foreach (glob($directory.DIRECTORY_SEPARATOR.'*') ?: [] as $filePath) {
            if (is_file($filePath) && (@filemtime($filePath) ?: 0) < $threshold) {
                @unlink($filePath);
            }
        }
    }
}
