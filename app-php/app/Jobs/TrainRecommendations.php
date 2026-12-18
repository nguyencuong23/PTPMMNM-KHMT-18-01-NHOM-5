<?php

namespace App\Jobs;

use App\Services\Recommender;
use App\Services\SalesCsvImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class TrainRecommendations implements ShouldQueue
{
    use Queueable;

    public const EXPIRED = 'Yêu cầu đã hết hạn hoặc mất trạng thái. Hãy kiểm tra tiến trình nền rồi gửi lại yêu cầu.';

    public static function key(string $suffix): string
    {
        return config('queue.connections.recommendations.queue').'.'.$suffix;
    }

    public int $tries = 1;
    public int $timeout = 0;

    public function __construct(public string $id, public string $source, public ?string $until, public ?string $evaluate = null)
    {
        $this->onConnection('recommendations');
    }

    public function handle(Recommender $api): void
    {
        $this->progress('loading');

        $query = DB::table('invoices')->whereRaw("UPPER(invoice_no) NOT LIKE 'C%'");
        if ($this->source !== 'all') {
            $demo = array_map(fn ($n) => sprintf('DEMO%03d', $n), range(1, 10));
            $query->whereIn('invoice_no', $demo, 'and', $this->source === 'imported');
        }
        if ($this->until) {
            $query->where('invoice_date', $this->evaluate ? '>' : '<=', $this->until.' 23:59:59');
        }

        $numbers = $query->orderBy('id')->pluck('invoice_no', 'id');
        $ids = $numbers->keys();
        $invoices = fopen('php://temp', 'w+');
        $count = 0;
        $sold = [];
        $done = 0;
        foreach ($ids->chunk(500) as $batch) {
            $this->progress('reading', $done, $ids->count());
            $rows = DB::table('invoice_items')->whereIntegerInRaw('invoice_id', $batch)
                ->where('quantity', '>', 0)
                ->whereNotIn('stock_code', SalesCsvImportService::FEE_CODES)
                ->groupBy('invoice_id', 'stock_code')
                ->selectRaw('invoice_id, stock_code, SUM(quantity) as sold')->cursor();
            $baskets = [];
            foreach ($rows as $row) {
                $baskets[$row->invoice_id][] = $row->stock_code;
                $sold[$row->stock_code] = ($sold[$row->stock_code] ?? 0) + $row->sold;
            }
            foreach ($baskets as $invoiceId => $codes) {
                $line = ($count++ ? ',' : '').json_encode((string) $numbers[$invoiceId], JSON_THROW_ON_ERROR)
                    .':'.json_encode($codes, JSON_THROW_ON_ERROR);
                if (fwrite($invoices, $line) !== strlen($line)) {
                    throw new \RuntimeException('Không thể ghi dữ liệu hóa đơn tạm.');
                }
            }
            $done += $batch->count();
        }
        if (! $count) {
            $this->finish($this->evaluate ? 'Không có hóa đơn kiểm thử sau ngày đã chọn. Hãy chọn mốc sớm hơn và tính lại.'
                : 'Không có hóa đơn phù hợp. Hãy đổi nguồn hoặc ngày giới hạn.');
            return;
        }
        $this->progress('training');

        try {
            rewind($invoices);
            if ($this->evaluate) {
                $result = $api->evaluate($this->evaluate, $invoices, $count);
                if (! $result || ! $result['tested']) {
                    $this->finish($result ? 'Cần hóa đơn thử có ít nhất hai mã hàng khác nhau.'
                        : 'Không thể đánh giá. Hãy kiểm tra bộ gợi ý và thử lại.');
                    return;
                }
                Cache::put(self::key('evaluation.'.$this->evaluate), $result, 86400);
                $this->finish(null);
                return;
            }
            $ok = $api->train($this->id, $this->source, $this->until, $invoices, $count, $sold);
            if ($ok) {
                Cache::put(self::key('version'), $this->id, 60);
            }
            $this->finish($ok ? null : 'Python từ chối yêu cầu. Hãy kiểm tra khóa kết nối và dữ liệu rồi thử lại.');
        } catch (ConnectionException $e) {
            report($e);
            $this->finish('Mất kết nối hoặc hết thời gian chờ Python. Hãy kiểm tra kết quả trước khi thử lại.');
        }
    }

    private function progress(string $stage, int $done = 0, int $total = 0): void
    {
        $current = Cache::get(self::key('active'));
        if (($current['id'] ?? null) !== $this->id) {
            throw new \RuntimeException(self::EXPIRED);
        }
        Cache::put(self::key('active'), compact('stage', 'done', 'total') + $current, 1800);
    }

    public function failed(?Throwable $exception): void
    {
        $this->finish($exception?->getMessage() === self::EXPIRED ? self::EXPIRED
            : 'Không thể hoàn tất tính gợi ý. Hãy kiểm tra kết nối dữ liệu và thử lại.');
    }

    private function finish(?string $error): void
    {
        Cache::put(self::key('result.'.$this->id), ['error' => $error, 'evaluation' => $this->evaluate], 3600);
        if ((Cache::get(self::key('active'))['id'] ?? null) === $this->id) {
            Cache::forget(self::key('active'));
        }
    }
}
