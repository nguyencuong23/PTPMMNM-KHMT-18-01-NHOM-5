<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\AdminCounts;
use App\Services\CloudinaryUploader;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $codeFilter = is_string($request->query('code')) ? trim($request->query('code')) : '';
        $nameFilter = is_string($request->query('name')) ? trim($request->query('name')) : '';
        $maxProductsCount = (int) (DB::table('products')
            ->whereNotNull('category_id')
            ->selectRaw('COUNT(*) as c')
            ->groupBy('category_id')
            ->orderByDesc('c')
            ->value('c') ?? 0);

        $parseBound = static function (mixed $raw) use ($maxProductsCount): ?int {
            if ($raw === null || $raw === '' || ! is_scalar($raw) || $maxProductsCount <= 0) {
                return null;
            }
            $parsed = filter_var($raw, FILTER_VALIDATE_INT);

            return $parsed === false ? null : max(0, min($maxProductsCount, $parsed));
        };

        $countMin = $parseBound($request->query('count_min'));
        $countMax = $parseBound($request->query('count_max'));
        if ($countMin !== null && $countMin <= 0) {
            $countMin = null;
        }
        if ($countMax !== null && $countMax >= $maxProductsCount) {
            $countMax = null;
        }
        if ($countMin !== null && $countMax !== null && $countMin > $countMax) {
            [$countMin, $countMax] = [$countMax, $countMin];
        }

        $sortMap = [
            'code' => 'code',
            'name' => 'name',
            'products_count' => 'products_count',
        ];
        $rawSort = $request->query('sort');
        $sortCol = (is_string($rawSort) && isset($sortMap[$rawSort])) ? $rawSort : null;
        $sortDir = $sortCol !== null
            ? (strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc')
            : null;

        $query = Category::query()->withCount('products');

        if ($search !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $like = '%'.$escaped.'%';
            $lowerLike = '%'.mb_strtolower($escaped, 'UTF-8').'%';
            $query->where(function ($builder) use ($like, $lowerLike): void {
                $builder->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$lowerLike])
                    ->orWhereRaw("name LIKE ? ESCAPE '!'", [$like]);
            });
        }
        if ($codeFilter !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $codeFilter);
            $query->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", ['%'.mb_strtolower($escaped, 'UTF-8').'%']);
        }
        if ($nameFilter !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $nameFilter);
            $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
        }
        if ($countMin !== null) {
            $query->has('products', '>=', $countMin);
        }
        if ($countMax !== null) {
            $query->has('products', '<=', $countMax);
        }

        if ($sortCol !== null && $sortDir !== null) {
            $query->orderBy($sortMap[$sortCol], $sortDir)->orderBy('id');
        } else {
            $query->orderBy('name');
        }

        $categories = $query->paginate(25)->withQueryString();
        $totalCount = AdminCounts::categories();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
            'codeFilter' => $codeFilter,
            'nameFilter' => $nameFilter,
            'countMin' => $countMin,
            'countMax' => $countMax,
            'maxProductsCount' => $maxProductsCount,
            'sortCol' => $sortCol,
            'sortDir' => $sortDir,
            'totalCount' => $totalCount,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.categories.form', [
            'replayCategoryForm' => $this->replaysForm($request, 'create'),
        ]);
    }

    public function store(CategoryRequest $request, CloudinaryUploader $uploader): RedirectResponse|JsonResponse
    {
        $data = $request->safe()->only(['code', 'name', 'image_url']);
        if ($request->hasFile('image')) {
            try {
                $data['image_url'] = $uploader->upload($request->file('image'), 'category_images');
            } catch (ValidationException $exception) {
                $request->flashFormContext();
                throw $exception;
            }
        }
        $data['slug'] = Category::uniqueSlug($data['name']);

        try {
            DB::transaction(fn () => Category::create($data));
        } catch (UniqueConstraintViolationException $exception) {
            $request->flashFormContext();
            $this->throwDuplicateValidation($data);
            report($exception);

            return $this->saveFailure($request);
        } catch (QueryException $exception) {
            $request->flashFormContext();
            report($exception);

            return $this->saveFailure($request);
        }

        $redirect = redirect()
            ->route('admin.categories.index')
            ->with('status', 'Đã thêm danh mục thành công.');

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function edit(Request $request, Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'replayCategoryForm' => $this->replaysForm($request, $category->getKey()),
        ]);
    }

    public function update(CategoryRequest $request, Category $category, CloudinaryUploader $uploader): RedirectResponse|JsonResponse
    {
        $oldImageUrl = $category->image_url;
        $data = $request->safe()->only(['code', 'name', 'image_url']);
        if ($request->hasFile('image')) {
            try {
                $data['image_url'] = $uploader->upload($request->file('image'), 'category_images');
            } catch (ValidationException $exception) {
                $request->flashFormContext();
                throw $exception;
            }
        }
        $data['slug'] = Category::uniqueSlug($data['name'], $category->id);

        try {
            DB::transaction(fn () => $category->update($data));
        } catch (UniqueConstraintViolationException $exception) {
            $request->flashFormContext();
            $this->throwDuplicateValidation($data, $category->id);
            report($exception);

            return $this->saveFailure($request);
        } catch (QueryException $exception) {
            $request->flashFormContext();
            report($exception);

            return $this->saveFailure($request);
        }

        if ($oldImageUrl !== ($data['image_url'] ?? $oldImageUrl)) {
            $uploader->destroyByUrl($oldImageUrl);
        }

        $redirect = redirect()
            ->route('admin.categories.index')
            ->with('status', 'Đã cập nhật danh mục thành công.');

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function destroy(Category $category, CloudinaryUploader $uploader): RedirectResponse
    {
        $name = $category->name;
        $oldImageUrl = $category->image_url;

        try {
            $category->delete();
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        $uploader->destroyByUrl($oldImageUrl);

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Đã xóa danh mục "'.$name.'".');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function throwDuplicateValidation(array $data, ?int $ignoreId = null): void
    {
        if (isset($data['code']) && Category::query()
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereRaw('LOWER(code) = ?', [strtolower((string) $data['code'])])
            ->exists()) {
            throw ValidationException::withMessages(['code' => 'Mã danh mục đã được sử dụng.']);
        }

        $lowerName = isset($data['name']) ? mb_strtolower((string) $data['name'], 'UTF-8') : null;
        if ($lowerName !== null && Category::query()
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->pluck('name')
            ->contains(fn (string $existing): bool => mb_strtolower($existing, 'UTF-8') === $lowerName)) {
            throw ValidationException::withMessages(['name' => 'Tên danh mục đã tồn tại.']);
        }
    }

    private function saveFailure(CategoryRequest $request): RedirectResponse|JsonResponse
    {
        $message = 'Đã xảy ra lỗi. Vui lòng thử lại sau.';

        return $request->expectsJson()
            ? response()->json(['message' => $message], 500)
            : back()->withInput()->with('error', $message);
    }

    private function replaysForm(Request $request, int|string $formContext): bool
    {
        $session = $request->session();
        $previousForm = $session->get(CategoryRequest::FORM_CONTEXT);

        if ($previousForm !== null && $previousForm !== $formContext) {
            $session->keep([CategoryRequest::FORM_CONTEXT, '_old_input', 'errors', 'error']);
        }

        return $previousForm === $formContext;
    }
}
