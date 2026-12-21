<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sku;
use App\Services\AdminCounts;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SkuController extends Controller
{
    public function index(Request $request): View
    {
        $term = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $status = $request->query('status');
        $query = Sku::with('product:id,name,stock_code,is_active');
        if ($term !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
            $query->where(fn ($query) => $query->whereRaw("LOWER(code) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                ->orWhereHas('product', fn ($q) => $q->matchingName($term)
                    ->orWhereRaw("LOWER(stock_code) LIKE LOWER(?) ESCAPE '!'", [$pattern])));
        }
        $statusFilter = match ($status) {
            'unknown' => $query->whereNull('stock'),
            'low' => $query->whereBetween('stock', [1, Sku::LOW_STOCK]),
            'out' => $query->where('stock', 0),
            'inactive' => $query->where('is_active', false),
            default => null,
        };
        $skus = $query->orderByDesc('product_id')->orderByDesc('is_primary')->orderBy('id')->paginate(
            20, total: $term === '' && $statusFilter === null ? AdminCounts::skus() : null
        )->withQueryString();

        return view('admin.skus.index', compact('skus', 'term', 'status'));
    }

    public function create(Request $request): View
    {
        $product = Product::findOrFail($request->integer('product_id'));

        return view('admin.skus.form', ['product' => $product, 'sku' => new Sku(['unit_price' => $product->unit_price]), 'movements' => collect()]);
    }

    public function edit(Sku $sku): View
    {
        $movements = DB::table('stock_movements as m')->leftJoin('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.sku_id', $sku->id)->orderByDesc('m.id')->select('m.*', 'u.name as operator')->paginate(20);

        return view('admin.skus.form', ['product' => $sku->product, 'sku' => $sku, 'movements' => $movements]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Sku);
    }

    public function update(Request $request, Sku $sku): RedirectResponse
    {
        return $this->save($request, $sku);
    }

    private function save(Request $request, Sku $sku): RedirectResponse
    {
        $rules = [
            'label' => ['nullable', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:32'],
            'unit_price' => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'stock' => [$sku->stock !== null ? 'required' : 'nullable', 'integer', 'min:0', 'max:2147483647'],
            'reason' => ['nullable', 'string', 'max:200'],
            'attributes_text' => ['nullable', 'string', 'max:1000'],
            'photo_path' => ['nullable', 'string', 'max:240', 'regex:~^images/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_.-]+\.(?:jpeg|jpg|png|webp|avif)$~i'],
            'is_active' => ['required', 'boolean'],
        ];
        if (! $sku->exists) {
            if (is_string($request->input('code'))) {
                $request->merge(['code' => strtoupper(trim($request->input('code')))]);
            }
            $rules['code'] = ['bail', 'required', 'string', 'alpha_dash:ascii', 'max:32', Rule::unique('skus', 'code')];
            $rules['product_id'] = ['required', 'integer', 'exists:products,id'];
        } else {
            $rules['revision'] = ['required', 'string'];
        }
        $data = $request->validate($rules, [
            'required' => 'Vui lòng nhập :attribute.',
            'string' => 'Dữ liệu :attribute không hợp lệ.',
            'boolean' => 'Trạng thái không hợp lệ.',
            'max.string' => 'Giới hạn :attribute là :max ký tự.',
            'unit_price.numeric' => 'Nhập giá bán bằng số.',
            'unit_price.gt' => 'Giá bán phải lớn hơn 0.',
            'unit_price.max' => 'Giá bán không vượt quá 9.999.999.999,99 VNĐ.',
            'stock.integer' => 'Tồn kho phải là số nguyên.',
            'stock.min' => 'Tồn kho không được âm.',
            'stock.max' => 'Số lượng tồn kho không được vượt quá 2.147.483.647.',
            'product_id.exists' => 'Không tìm thấy sản phẩm. Hãy quay lại danh sách SKU.',
            'code.unique' => 'Mã SKU đã được sử dụng.',
            'code.alpha_dash' => 'Chỉ dùng chữ Latin, số, gạch ngang và gạch dưới.',
            'stock.required' => 'Nhập số lượng đã kiểm đếm. Nếu hết hàng, nhập 0.',
            'unit_price.decimal' => 'Giá có tối đa 2 chữ số sau dấu chấm.',
            'photo_path.regex' => 'Dùng đường dẫn ảnh JPG, PNG, WebP hoặc AVIF trong images/.',
        ], ['stock' => 'tồn kho', 'unit_price' => 'giá bán', 'code' => 'mã SKU', 'reason' => 'lý do', 'label' => 'quy cách', 'unit' => 'đơn vị', 'attributes_text' => 'thuộc tính', 'photo_path' => 'đường dẫn ảnh']);
        if (! empty($data['photo_path']) && ! is_file(public_path($data['photo_path']))) {
            throw ValidationException::withMessages(['photo_path' => 'Không tìm thấy ảnh trong thư mục public/images.']);
        }
        $attributes = [];
        foreach (preg_split('/\R/u', $data['attributes_text'] ?? '', -1, PREG_SPLIT_NO_EMPTY) as $line) {
            [$key,$value] = array_map('trim', array_pad(explode(':', $line, 2), 2, ''));
            if ($key === '' || $value === '' || isset($attributes[$key])) {
                throw ValidationException::withMessages(['attributes_text' => 'Mỗi dòng cần một tên riêng và giá trị, ngăn cách bằng dấu hai chấm.']);
            }
            $attributes[$key] = $value;
        }
        $data['attributes_json'] = $attributes ?: null;
        $reason = $data['reason'] ?? null;
        $revision = $data['revision'] ?? null;
        unset($data['revision'],$data['reason'],$data['attributes_text']);
        try {
            $saved = DB::transaction(function () use ($request, $sku, $data, $reason, $revision) {
                $product = Product::lockForUpdate()->findOrFail($sku->product_id ?? $data['product_id']);
                $record = $sku->exists ? Sku::lockForUpdate()->findOrFail($sku->id) : new Sku;
                if ($record->exists && $record->revision() !== $revision) {
                    return null;
                }
                $before = $record->stock;
                $record->fill($data);
                $changed = $record->stock !== $before;
                if ($changed && ! $reason) {
                    throw ValidationException::withMessages(['reason' => 'Ghi lý do khi nhập hoặc điều chỉnh tồn kho.']);
                }
                $record->save();
                if ($record->is_primary && $product->unit_price !== $record->unit_price) {
                    $product->updateQuietly(['unit_price' => $record->unit_price]);
                }
                if ($changed) {
                    DB::table('stock_movements')->insert([
                        'sku_id' => $record->id, 'user_id' => $request->user()->id,
                        'stock_before' => $before, 'stock_after' => $record->stock,
                        'delta' => $record->stock - ($before ?? 0), 'reason' => $reason,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                return $record;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Mã SKU đã được sử dụng.']);
        }
        if (! $saved) {
            return redirect()->route('admin.skus.edit', $sku)->with('error', 'Dữ liệu đã thay đổi. Kiểm tra số liệu mới trước khi lưu lại.');
        }

        return redirect()->route('admin.skus.edit', $saved)->with('status', 'Đã lưu SKU '.$saved->code.'.');
    }
}
