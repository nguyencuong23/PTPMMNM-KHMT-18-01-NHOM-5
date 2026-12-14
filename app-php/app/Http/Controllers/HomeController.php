<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $products = Schema::hasTable('products')
            ? Product::active()->orderByDesc('id')->get()
            : collect();

        return view('welcome', [
            'products' => $products,
        ]);
    }
}
