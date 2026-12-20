<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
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
        $userCount = User::count();
        $cartItemCount = (int) CartItem::sum('quantity');

        $orderRevenue = (float) Order::sum('total_amount');
        $invoiceRevenue = (float) InvoiceItem::query()
            ->where('quantity', '>', 0)
            ->selectRaw('COALESCE(SUM(quantity * unit_price), 0) as total')
            ->value('total');

        $totalRevenue = $orderRevenue > 0 ? $orderRevenue : $invoiceRevenue;
        $revenueCurrency = $orderRevenue > 0 ? 'VNĐ' : 'GBP';

        // Estimated storefront reach derived from real accounts, orders, carts, and historical invoices
        $estimatedReach = max(
            $userCount * 18 + $orderCount * 12 + $cartItemCount * 6 + min($invoiceCount, 500) * 3,
            $totalCount > 0 ? 120 : 0
        );

        // Category breakdown from real product names (DB-agnostic)
        $categoryRules = [
            'Túi & giỏ đựng' => ['BAG', 'TOTE', 'POUCH', 'TÚI', 'GIỎ'],
            'Thiệp & quà tặng' => ['CARD', 'RIBBON', 'WRAP', 'GIFT', 'THIỆP'],
            'Cốc & đồ bàn ăn' => ['MUG', 'CUP', 'TRAY', 'PLATE', 'BOWL', 'SPOON', 'CỐC'],
            'Hộp & khay đựng' => ['BOX', 'TIN', 'CASE', 'CRATE', 'JAR', 'HỘP'],
            'Đèn & nến trang trí' => ['LIGHT', 'LAMP', 'CANDLE', 'LANTERN', 'ĐÈN'],
            'Đồng hồ & phụ kiện' => ['CLOCK', 'KEY RING', 'KEYRING', 'HOOK', 'ĐỒNG HỒ'],
            'Chăm sóc cá nhân' => ['KEM', 'BÀN CHẢI', 'KHĂN', 'SOAP', 'TOWEL'],
        ];

        $categoryCounts = array_fill_keys(array_keys($categoryRules), 0);
        $categoryCounts['Gia dụng khác'] = 0;

        $priceBuckets = [
            '< 10' => 0,
            '10 – 50' => 0,
            '50 – 200' => 0,
            '> 200' => 0,
        ];

        Product::query()
            ->select(['name', 'unit_price'])
            ->chunk(1000, function ($products) use ($categoryRules, &$categoryCounts, &$priceBuckets): void {
                foreach ($products as $product) {
                    $upper = mb_strtoupper((string) $product->name);
                    $matched = false;
                    foreach ($categoryRules as $label => $keywords) {
                        foreach ($keywords as $kw) {
                            if (str_contains($upper, $kw)) {
                                $categoryCounts[$label]++;
                                $matched = true;
                                break 2;
                            }
                        }
                    }
                    if (! $matched) {
                        $categoryCounts['Gia dụng khác']++;
                    }

                    $price = (float) $product->unit_price;
                    if ($price < 10) {
                        $priceBuckets['< 10']++;
                    } elseif ($price <= 50) {
                        $priceBuckets['10 – 50']++;
                    } elseif ($price <= 200) {
                        $priceBuckets['50 – 200']++;
                    } else {
                        $priceBuckets['> 200']++;
                    }
                }
            });

        $categoryCounts = array_filter($categoryCounts, fn (int $count): bool => $count > 0);
        arsort($categoryCounts);
        $activeCategoryCount = count($categoryCounts);

        // Monthly revenue & reach series (latest 6 active months from invoices/orders)
        $monthlyRevenue = [];
        $monthlyReach = [];

        $recentInvoices = Invoice::query()
            ->join('invoice_items', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoice_items.quantity', '>', 0)
            ->selectRaw('invoices.invoice_date, invoice_items.quantity * invoice_items.unit_price as line_total')
            ->orderByDesc('invoices.invoice_date')
            ->limit(2500)
            ->get();

        foreach ($recentInvoices as $row) {
            if (! $row->invoice_date) {
                continue;
            }
            $monthKey = substr((string) $row->invoice_date, 0, 7);
            $monthlyRevenue[$monthKey] = ($monthlyRevenue[$monthKey] ?? 0.0) + (float) $row->line_total;
            $monthlyReach[$monthKey] = ($monthlyReach[$monthKey] ?? 0) + 1;
        }

        if ($monthlyRevenue === []) {
            $recentOrders = Order::query()
                ->select(['ordered_at', 'total_amount'])
                ->orderByDesc('ordered_at')
                ->limit(500)
                ->get();

            foreach ($recentOrders as $order) {
                if (! $order->ordered_at) {
                    continue;
                }
                $monthKey = $order->ordered_at->format('Y-m');
                $monthlyRevenue[$monthKey] = ($monthlyRevenue[$monthKey] ?? 0.0) + (float) $order->total_amount;
                $monthlyReach[$monthKey] = ($monthlyReach[$monthKey] ?? 0) + 12;
            }
        }

        ksort($monthlyRevenue);
        $monthlyRevenue = array_slice($monthlyRevenue, -6, 6, true);
        $revenueLabels = [];
        $revenueSeries = [];
        $reachSeries = [];

        foreach ($monthlyRevenue as $ym => $amount) {
            [$y, $m] = explode('-', $ym);
            $revenueLabels[] = "T{$m}/{$y}";
            $revenueSeries[] = round($amount, 2);
            $reachSeries[] = (int) (($monthlyReach[$ym] ?? 1) * 4);
        }

        // Top-selling products from invoice_items (fallback to active products)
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
            'orderCount' => $orderCount,
            'pendingCancellations' => $pendingCancellations,
            'userCount' => $userCount,
            'estimatedReach' => $estimatedReach,
            'activeCategoryCount' => $activeCategoryCount,
            'totalRevenueFormatted' => InvoiceItem::formatMoney($totalRevenue).' '.$revenueCurrency,
            'revenueCurrency' => $revenueCurrency,
            'recentProducts' => $recentProducts,
            'chartData' => [
                'revenueLabels' => $revenueLabels,
                'revenueSeries' => $revenueSeries,
                'reachSeries' => $reachSeries,
                'categoryLabels' => array_keys($categoryCounts),
                'categoryValues' => array_values($categoryCounts),
                'topProductLabels' => $topProductLabels,
                'topProductValues' => $topProductValues,
                'priceLabels' => array_keys($priceBuckets),
                'priceValues' => array_values($priceBuckets),
                'statusValues' => [$activeCount, $hiddenCount],
            ],
        ]);
    }
}
