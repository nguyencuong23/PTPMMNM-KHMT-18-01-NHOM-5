<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoucherRequest;
use App\Models\Voucher;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $statusFilter = is_string($request->query('status')) ? $request->query('status') : 'all';
        if (! in_array($statusFilter, ['all', 'active', 'scheduled', 'expired', 'exhausted', 'inactive'], true)) {
            $statusFilter = 'all';
        }
        $typeFilter = is_string($request->query('type')) ? $request->query('type') : 'all';
        if (! in_array($typeFilter, ['all', Voucher::TYPE_PERCENT, Voucher::TYPE_FIXED, Voucher::TYPE_FREESHIP], true)) {
            $typeFilter = 'all';
        }

        $now = now();
        $baseQuery = Voucher::query();

        if ($search !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $like = '%'.$escaped.'%';
            $lowerLike = '%'.mb_strtolower($escaped, 'UTF-8').'%';
            $baseQuery->where(function ($builder) use ($like, $lowerLike): void {
                $builder->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$lowerLike])
                    ->orWhereRaw("name LIKE ? ESCAPE '!'", [$like]);
            });
        }

        if ($typeFilter !== 'all') {
            $baseQuery->where('type', $typeFilter);
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now))
                ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
                ->count(),
            'inactive' => (clone $baseQuery)->where('is_active', false)->count(),
            'expired' => (clone $baseQuery)->where('is_active', true)->whereNotNull('expires_at')->where('expires_at', '<', $now)->count(),
        ];

        $query = clone $baseQuery;
        match ($statusFilter) {
            'active' => $query
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now))
                ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit')),
            'scheduled' => $query
                ->where('is_active', true)
                ->whereNotNull('starts_at')
                ->where('starts_at', '>', $now),
            'expired' => $query
                ->where('is_active', true)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', $now),
            'exhausted' => $query
                ->where('is_active', true)
                ->whereNotNull('usage_limit')
                ->whereColumn('used_count', '>=', 'usage_limit'),
            'inactive' => $query->where('is_active', false),
            default => null,
        };

        $vouchers = $query->orderByDesc('is_active')->orderByDesc('id')->paginate(20)->withQueryString();
        $totalCount = Voucher::count();

        return view('admin.vouchers.index', [
            'vouchers' => $vouchers,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'typeFilter' => $typeFilter,
            'counts' => $counts,
            'totalCount' => $totalCount,
        ]);
    }

    public function create(): View
    {
        return view('admin.vouchers.form');
    }

    public function store(VoucherRequest $request): RedirectResponse
    {
        $data = $this->normalizedPayload($request);

        try {
            DB::transaction(fn () => Voucher::create($data));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Mã giảm giá này đã tồn tại.']);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.vouchers.index')
            ->with('status', 'Đã thêm mã giảm giá '.$data['code'].'.');
    }

    public function edit(Voucher $voucher): View
    {
        return view('admin.vouchers.form', [
            'voucher' => $voucher,
        ]);
    }

    public function update(VoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $data = $this->normalizedPayload($request);

        try {
            DB::transaction(fn () => $voucher->update($data));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Mã giảm giá này đã tồn tại.']);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.vouchers.index')
            ->with('status', 'Đã cập nhật mã giảm giá '.$voucher->code.'.');
    }

    public function toggle(Voucher $voucher): RedirectResponse
    {
        try {
            $voucher->is_active = ! $voucher->is_active;
            $voucher->save();
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        $message = $voucher->is_active
            ? "Đã kích hoạt mã giảm giá {$voucher->code}."
            : "Đã tạm tắt mã giảm giá {$voucher->code}.";

        return back()->with('status', $message);
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->usages()->exists() || $voucher->used_count > 0) {
            return back()->with('error', 'Không thể xóa mã giảm giá đã có lượt sử dụng. Hãy tạm tắt thay vì xóa.');
        }

        $code = $voucher->code;

        try {
            $voucher->delete();
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.vouchers.index')
            ->with('status', "Đã xóa mã giảm giá {$code}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizedPayload(VoucherRequest $request): array
    {
        $data = $request->validated();

        if ($data['type'] !== Voucher::TYPE_PERCENT) {
            $data['max_discount'] = null;
        }

        if ($data['type'] === Voucher::TYPE_FREESHIP && isset($data['value']) && (float) $data['value'] <= 0) {
            $data['value'] = null;
        }

        foreach (['starts_at', 'expires_at'] as $field) {
            $data[$field] = filled($data[$field] ?? null)
                ? Carbon::parse((string) $data[$field], 'Asia/Ho_Chi_Minh')->timezone(config('app.timezone'))
                : null;
        }

        return $data;
    }
}
