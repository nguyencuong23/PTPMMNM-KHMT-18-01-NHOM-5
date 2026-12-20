<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Product;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedDemoInvoices extends Command
{
    protected $signature = 'demo:seed-invoices';

    protected $description = 'Tạo 2 sản phẩm và 10 hóa đơn mẫu để thử gợi ý mua kèm';

    public function handle(): int
    {
        try {
            DB::transaction(function () {
                $this->product('DEMO-BC', 'Bàn chải', 12000);
                $this->product('DEMO-KDR', 'Kem đánh răng', 25000);

                if (! DB::table('shipping_methods')->exists()) {
                    DB::table('shipping_methods')->insert([
                        'name' => 'Giao hàng demo', 'province' => 'Hà Nội', 'fee' => 0,
                        'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                for ($day = 1; $day <= 10; $day++) {
                    // Hóa đơn dùng GBP, còn giá trong danh mục dùng VND.
                    $prices = [];
                    if ($day <= 8) {
                        $prices['DEMO-BC'] = '0.38';
                    }
                    if ($day <= 6 || $day >= 9) {
                        $prices['DEMO-KDR'] = '0.78';
                    }

                    $this->invoice($day, $prices);
                }
            });
        } catch (DomainException $e) {
            $this->error($e->getMessage().' Đã hủy thao tác, không thay đổi dữ liệu.');

            return self::FAILURE;
        }

        $this->info('Bộ demo đã sẵn sàng gồm 2 sản phẩm, 10 hóa đơn, 16 dòng hàng và 6 hóa đơn mua cùng.');

        return self::SUCCESS;
    }

    private function product(string $code, string $name, int $price): void
    {
        $product = Product::whereRaw('LOWER(stock_code) = ?', [strtolower($code)])->firstOrNew();
        $product->fill(['stock_code' => $code, 'name' => $name, 'unit_price' => $price, 'is_active' => true]);

        if (! $product->exists) {
            $product->save();
        } elseif ($product->isDirty()) {
            throw new DomainException("Sản phẩm $code đã tồn tại với thông tin khác.");
        }
        $product->skus()->where('is_primary', true)->whereNull('stock')
            ->update(['stock' => 20, 'stock_is_demo' => true]);
    }

    private function invoice(int $day, array $prices): void
    {
        $code = sprintf('DEMO%03d', $day);
        $date = sprintf('2010-01-%02d 10:00:00', $day);
        $invoice = Invoice::firstOrCreate(['invoice_no' => $code], ['invoice_date' => $date]);

        if ($invoice->wasRecentlyCreated) {
            foreach ($prices as $stockCode => $price) {
                $invoice->items()->create(['stock_code' => $stockCode, 'quantity' => 1, 'unit_price' => $price]);
            }

            return;
        }

        $items = $invoice->items;
        if ($invoice->invoice_date->toDateTimeString() !== $date || $items->count() !== count($prices)
            || $items->pluck('unit_price', 'stock_code')->all() != $prices
            || $items->contains(fn ($item) => $item->quantity !== 1)) {
            throw new DomainException("Hóa đơn $code đã tồn tại với thông tin khác.");
        }
    }
}
