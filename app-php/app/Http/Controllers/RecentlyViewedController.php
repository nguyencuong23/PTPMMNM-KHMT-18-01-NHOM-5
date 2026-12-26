<?php

namespace App\Http\Controllers;

use App\Services\RecentlyViewed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RecentlyViewedController extends Controller
{
    public function clear(Request $request, RecentlyViewed $recentlyViewed): RedirectResponse
    {
        $recentlyViewed->clear($request);

        return back()->with('status', 'Đã xóa lịch sử sản phẩm đã xem.');
    }
}
