<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $summary = Product::query()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) as active')
            ->first();

        $totalCount = (int) ($summary->total ?? 0);
        $activeCount = (int) ($summary->active ?? 0);
        $hiddenCount = $totalCount - $activeCount;

        $invoiceCount = Invoice::count();
        $orderCount = Order::count();
        $pendingCancellations = DB::table('order_cancellations')->where('status', 'pending')->count();
        $completedOrders = Order::query()->where('status', 'completed')->where('payment_status', 'paid');
        $orderRevenue = (clone $completedOrders)->sum('total_amount');
        $month = DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', ordered_at, '+7 hours')"
            : "DATE_FORMAT(ordered_at + INTERVAL 7 HOUR, '%Y-%m')";
        $monthlyRevenue = Order::query()
            ->selectRaw("$month AS month, COUNT(*) AS order_count,
                SUM(CASE WHEN status = 'completed' AND payment_status = 'paid' THEN total_amount ELSE 0 END) AS total")
            ->groupBy('month')->orderByDesc('month')->limit(6)->get()->reverse()->values();

        $revenueLabels = [];
        $revenueSeries = [];
        foreach ($monthlyRevenue as $row) {
            [$year, $month] = explode('-', $row->month);
            $revenueLabels[] = "T{$month}/{$year}";
            $revenueSeries[] = (float) $row->total;
        }

        $priceBuckets = DB::table('skus')->join('products', 'products.id', '=', 'skus.product_id')
            ->where('skus.is_active', true)->where('products.is_active', true)->selectRaw(
                'SUM(CASE WHEN skus.unit_price < 10000 THEN 1 ELSE 0 END) AS low,
             SUM(CASE WHEN skus.unit_price >= 10000 AND skus.unit_price < 50000 THEN 1 ELSE 0 END) AS medium,
             SUM(CASE WHEN skus.unit_price >= 50000 AND skus.unit_price < 200000 THEN 1 ELSE 0 END) AS high,
             SUM(CASE WHEN skus.unit_price >= 200000 THEN 1 ELSE 0 END) AS premium'
            )->first();
        $topSelling = DB::table('invoice_items')
            ->leftJoin('products', 'products.stock_code', '=', 'invoice_items.stock_code')
            ->where('invoice_items.quantity', '>', 0)
            ->groupBy('invoice_items.stock_code', 'products.name')
            ->selectRaw('invoice_items.stock_code, COALESCE(products.name, invoice_items.stock_code) as label, SUM(invoice_items.quantity) as sold_qty')
            ->orderByDesc('sold_qty')
            ->limit(6)
            ->get();

        $topProductLabels = [];
        $topProductValues = [];
        foreach ($topSelling as $item) {
            $label = (string) $item->label;
            $topProductLabels[] = mb_strlen($label) > 26 ? mb_substr($label, 0, 25).'…' : $label;
            $topProductValues[] = (int) $item->sold_qty;
        }

        $recentProducts = Product::query()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('admin.index', [
            'counts' => [
                'all' => $totalCount,
                'active' => $activeCount,
                'hidden' => $hiddenCount,
            ],
            'invoiceCount' => $invoiceCount,
            'userCount' => \App\Models\User::count(),
            'orderCount' => $orderCount,
            'pendingCancellations' => $pendingCancellations,
            'totalRevenueFormatted' => InvoiceItem::formatMoney($orderRevenue).' VNĐ',
            'recentProducts' => $recentProducts,
            'chartData' => [
                'revenueLabels' => $revenueLabels,
                'orderSeries' => $monthlyRevenue->pluck('order_count')->all(),
                'revenueSeries' => $revenueSeries,
                'topProductLabels' => $topProductLabels,
                'topProductValues' => $topProductValues,
                'priceLabels' => ['< 10.000', '10.000 đến < 50.000', '50.000 đến < 200.000', 'Từ 200.000'],
                'priceValues' => [(int) $priceBuckets->low, (int) $priceBuckets->medium, (int) $priceBuckets->high, (int) $priceBuckets->premium],
            ],
        ]);
    }
}
