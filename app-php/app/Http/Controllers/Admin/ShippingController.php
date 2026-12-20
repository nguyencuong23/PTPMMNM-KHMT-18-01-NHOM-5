<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShippingController extends Controller
{
    public function index()
    {
        return view('admin.shipping', ['methods' => DB::table('shipping_methods')->orderBy('province')->orderBy('name')->paginate(20)]);
    }

    public function store(Request $request)
    {
        DB::table('shipping_methods')->insert($this->fields($request, 'new') + ['created_at' => now()]);

        return redirect()->route('admin.shipping.index')->with('status', 'Đã thêm phương thức giao hàng.');
    }

    public function update(Request $request, int $id)
    {
        $query = DB::table('shipping_methods')->where('id', $id);
        abort_unless($query->exists(), 404);
        $query->update($this->fields($request, (string) $id));

        return back()->with('status', 'Đã cập nhật phương thức giao hàng.');
    }

    private function fields(Request $request, string $bag): array
    {
        $request->merge(['shipping_form' => $bag]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'], 'province' => ['required', 'string', 'max:120'],
            'ward' => ['nullable', 'string', 'max:120'], 'fee' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'is_active' => ['required', 'boolean'],
        ], ['required' => 'Vui lòng nhập thông tin này.', 'fee.*' => 'Nhập phí từ 0 đến 9.999.999.999,99 với tối đa 2 số lẻ.']) + ['updated_at' => now()];
    }
}
