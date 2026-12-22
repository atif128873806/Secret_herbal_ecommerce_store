<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Support\UploadLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CategoriesController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()->withCount('products')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true, 'sort_order' => 0])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCategory($request);
        $this->save(new Category, $request, $this->attributes($request, $validated), 'category.created');

        return redirect()->route('admin.categories.index')->with('status', 'Category created successfully.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $this->validateCategory($request, $category);
        $this->save($category, $request, $this->attributes($request, $validated), 'category.updated');

        return redirect()->route('admin.categories.index')->with('status', 'Category updated successfully.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return redirect()->route('admin.categories.index')->with('error', 'This category still has products. Reassign or delete those products first.');
        }

        DB::transaction(function () use ($category): void {
            $category->delete();
            AuditLog::record('category.deleted', $category, $category->name);
        });
        $this->deleteUpload($category->image_path);

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted.');
    }

    /**
     * Save the category; the replaced image is removed only after the commit, and a newly
     * stored one is removed if saving fails.
     *
     * @param  array<string, mixed>  $data
     */
    private function save(Category $category, Request $request, array $data, string $action): void
    {
        $old = $category->image_path;
        $stored = null;

        if ($request->hasFile('image')) {
            $stored = $request->file('image')->store('uploads/categories', 'public')
                ?: throw new RuntimeException('The category image could not be stored.');
            $data['image_path'] = $stored;
        }

        try {
            DB::transaction(function () use ($category, $data, $action): void {
                $category->fill($data)->save();
                $fields = array_values(array_diff(array_keys($category->getChanges()), ['updated_at']));
                AuditLog::record($action, $category, $category->name, $fields ? ['fields' => $fields] : []);
            });
        } catch (Throwable $exception) {
            $this->deleteUpload($stored);

            throw $exception;
        }

        if ($stored) {
            $this->deleteUpload($old);
        }
    }

    private function deleteUpload(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/')) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCategory(Request $request, ?Category $category = null): array
    {
        if (blank($request->input('slug'))) {
            $request->merge(['slug' => Str::slug((string) $request->input('name')) ?: 'category']);
        } else {
            $request->merge(['slug' => Str::slug((string) $request->input('slug'))]);
        }

        $tooLarge = 'The image must be '.UploadLimit::label().' or smaller.';

        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:100', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.UploadLimit::kilobytes()],
        ], [
            'image.max' => $tooLarge,
            'image.uploaded' => 'The image could not be uploaded. '.$tooLarge,
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(Request $request, array $validated): array
    {
        return [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }
}
