<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sku;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminCounts
{
    public static function invalidate(string $model): void
    {
        $model = class_basename($model);
        DB::afterCommit(fn () => Cache::forget("admin.counts.$model.version"));
    }

    public static function products(?Builder $query = null, string $search = ''): array
    {
        return self::remember(Product::class, $search, static function () use ($query) {
            $row = ($query ?? Product::query())->toBase()
                ->selectRaw('COUNT(*) as total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active')
                ->first();

            return ['total' => (int) $row->total, 'active' => (int) $row->active];
        });
    }

    public static function invoices(?Builder $query = null, string $search = ''): int
    {
        return self::remember(Invoice::class, $search, fn () => ($query ?? Invoice::query())->count());
    }

    /**
     * @return array{max_lines: int, max_qty: int, max_total: int}
     */
    public static function invoiceBounds(): array
    {
        $prefix = 'admin.counts.Invoice';
        $version = Cache::rememberForever("$prefix.version", fn () => (string) Str::uuid());
        $key = "$prefix.bounds";
        $cached = Cache::get($key);
        if (($cached['version'] ?? null) === $version) {
            return $cached['value'];
        }

        $sub = DB::table('invoice_items')
            ->groupBy('invoice_id')
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(quantity), 0) as q, COALESCE(SUM(quantity * unit_price), 0) as t');
        $row = DB::query()->fromSub($sub, 's')
            ->selectRaw('COALESCE(MAX(c), 0) as max_lines, COALESCE(MAX(q), 0) as max_qty, COALESCE(MAX(t), 0) as max_total')
            ->first();

        $value = [
            'max_lines' => (int) ($row->max_lines ?? 0),
            'max_qty' => (int) ($row->max_qty ?? 0),
            'max_total' => (int) ceil((float) ($row->max_total ?? 0)),
        ];
        Cache::put($key, ['version' => $version, 'value' => $value], 300);

        return $value;
    }

    public static function skus(): int
    {
        return self::remember(Sku::class, '', fn () => Sku::count());
    }

    public static function categories(): int
    {
        return self::remember(Category::class, '', fn () => Category::count());
    }

    public static function vouchers(): int
    {
        return self::remember(Voucher::class, '', fn () => Voucher::count());
    }

    private static function remember(string $model, string $search, callable $read): array|int
    {
        // Bound file cache usage to one search per model. A concurrent commit invalidates in-flight reads.
        $prefix = 'admin.counts.'.class_basename($model);
        $version = Cache::rememberForever("$prefix.version", fn () => (string) Str::uuid());
        $key = $prefix.($search === '' ? '.all' : '.search');
        $signature = hash('sha256', $version.$search);
        $cached = Cache::get($key);
        if (($cached['signature'] ?? null) === $signature) {
            return $cached['value'];
        }

        $value = $read();
        Cache::put($key, compact('signature', 'value'), $search === '' ? 300 : 60);

        return $value;
    }
}
