<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {

        $rawPage = $request->query('page');
        $parsedPage = $rawPage === null
            ? 1
            : (is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false);

        if ($rawPage !== null && ($parsedPage === false || $parsedPage < 1)) {
            return redirect()->route('home');
        }

        $requestedPage = (int) $parsedPage;

        $products = Product::active()
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        if ($requestedPage > $products->lastPage()) {
            $params = $products->lastPage() > 1 ? ['page' => $products->lastPage()] : [];

            return redirect()->route('home', $params);
        }

        return view('welcome', [
            'products' => $products,
        ]);
    }
}
