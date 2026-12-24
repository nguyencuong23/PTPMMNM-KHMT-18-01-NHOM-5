<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\AdminCounts;
use App\Services\CloudinaryUploader;
use Illuminate\Database\QueryException;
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

        $categories = $query->orderBy('name')->paginate(25)->withQueryString();
        $totalCount = AdminCounts::categories();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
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
        } catch (QueryException $exception) {
            $request->flashFormContext();
            report($exception);

            return $this->saveFailure($request);
        }

        $redirect = redirect()
            ->route('admin.categories.index')
            ->with('status', 'Đã cập nhật danh mục thành công.');

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;

        try {
            $category->delete();
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Đã xóa danh mục "'.$name.'".');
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
