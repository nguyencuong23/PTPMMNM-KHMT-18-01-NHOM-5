<?php

namespace App\Http\Controllers\Admin;

use App\DeliveryAreas;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShippingController extends Controller
{
    public function index(Request $request)
    {
        $rawProvince = $request->query('province');
        $province = is_string($rawProvince) && trim($rawProvince) !== ''
            ? DeliveryAreas::province($rawProvince)
            : null;
        if ($province !== null && ! array_key_exists($province, DeliveryAreas::all())) {
            $province = null;
        }

        $parseFee = static function (mixed $raw): ?float {
            if ($raw === null || $raw === '' || ! is_scalar($raw) || ! is_numeric($raw)) {
                return null;
            }
            $value = (float) $raw;

            return $value >= 0 ? $value : null;
        };

        $feeMin = $parseFee($request->query('fee_min'));
        $feeMax = $parseFee($request->query('fee_max'));
        if ($feeMin !== null && $feeMax !== null && $feeMin > $feeMax) {
            [$feeMin, $feeMax] = [$feeMax, $feeMin];
        }

        $rawActive = $request->query('is_active');
        $isActive = is_scalar($rawActive) && in_array((string) $rawActive, ['0', '1'], true)
            ? (string) $rawActive
            : null;

        $filters = [
            'name' => is_string($request->query('name')) ? mb_substr(trim($request->query('name')), 0, 120) : null,
            'province' => $province,
            'ward' => is_string($request->query('ward')) ? mb_substr(trim($request->query('ward')), 0, 120) : null,
            'fee_min' => $feeMin,
            'fee_max' => $feeMax,
            'is_active' => $isActive,
        ];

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
