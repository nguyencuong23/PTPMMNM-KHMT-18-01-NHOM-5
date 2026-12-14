<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Product;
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

        $recentProducts = Product::query()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admin.index', [
            'counts' => [
                'all' => $totalCount,
                'active' => $activeCount,
                'hidden' => $hiddenCount,
            ],
            'invoiceCount' => Invoice::count(),
            'recentProducts' => $recentProducts,
        ]);
    }
}
