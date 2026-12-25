<?php

namespace App\Http\Controllers\Admin;

use App\DeliveryAreas;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ShippingController extends Controller
{
    public function index(Request $request)
    {
        $rawProvince = $request->query('province');
        if (is_string($rawProvince) && trim($rawProvince) !== '') {
            $request->merge(['province' => DeliveryAreas::province($rawProvince)]);
        }

        $filters = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', Rule::in(array_keys(DeliveryAreas::all()))],
            'ward' => ['nullable', 'string', 'max:120'],
            'fee_min' => ['nullable', 'numeric', 'min:0'],
            'fee_max' => array_values(array_filter([
                'nullable',
                'numeric',
                'min:0',
                filled($request->query('fee_min')) ? 'gte:fee_min' : null,
            ])),
            'is_active' => ['nullable', Rule::in(['0', '1'])],
        ], [
            'fee_min.numeric' => 'Phí giao tối thiểu phải là số.',
            'fee_min.min' => 'Phí giao tối thiểu không được âm.',
            'fee_max.numeric' => 'Phí giao tối đa phải là số.',
            'fee_max.min' => 'Phí giao tối đa không được âm.',
            'fee_max.gte' => 'Phí giao tối đa phải lớn hơn hoặc bằng tối thiểu.',
        ]);

        $maxFee = (int) ceil((float) (DB::table('shipping_methods')->max('fee') ?? 0));

        $methods = DB::table('shipping_methods')
            ->when(filled($filters['name'] ?? null), function ($query) use ($filters) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($filters['name']));
                $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            })
            ->when(filled($filters['province'] ?? null), fn ($query) => $query->where('province', $filters['province']))
            ->when(filled($filters['ward'] ?? null), function ($query) use ($filters) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($filters['ward']));
                $query->whereRaw("ward LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            })
            ->when(filled($filters['fee_min'] ?? null), fn ($query) => $query->where('fee', '>=', (float) $filters['fee_min']))
            ->when(filled($filters['fee_max'] ?? null), fn ($query) => $query->where('fee', '<=', (float) $filters['fee_max']))
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== null && $filters['is_active'] !== '',
                fn ($query) => $query->where('is_active', (int) $filters['is_active'])
            )
            ->orderBy('province')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.shipping', compact('methods', 'filters', 'maxFee'));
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

        if (is_string($request->province)) {
            $request->merge(['province' => DeliveryAreas::province($request->province)]);
        }

        return $request->validate([
            ...DeliveryAreas::rules($request->province, requireWard: false),
            'name' => ['required', 'string', 'max:120'],
            'fee' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'is_active' => ['required', 'boolean'],
        ], DeliveryAreas::MESSAGES + ['required' => 'Vui lòng nhập thông tin này.', 'fee.*' => 'Nhập phí từ 0 đến 9.999.999.999,99 với tối đa 2 số lẻ.']) + ['updated_at' => now()];
    }
}
