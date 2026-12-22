<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IngredientsController extends Controller
{
    public function index(): View
    {
        $ingredients = Ingredient::query()->with('products:id,name')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.ingredients.index', compact('ingredients'));
    }

    public function create(): View
    {
        return $this->form(new Ingredient(['is_active' => true, 'sort_order' => 0, 'illustration' => 'mortar']));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save(new Ingredient, $request, 'ingredient.created');

        return redirect()->route('admin.ingredients.index')->with('status', 'Ingredient added.');
    }

    public function edit(Ingredient $ingredient): View
    {
        return $this->form($ingredient);
    }

    public function update(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $this->save($ingredient, $request, 'ingredient.updated');

        return redirect()->route('admin.ingredients.index')->with('status', 'Ingredient saved.');
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        DB::transaction(function () use ($ingredient): void {
            $ingredient->delete();
            AuditLog::record('ingredient.deleted', $ingredient, $ingredient->name);
        });

        return redirect()->route('admin.ingredients.index')->with('status', 'Ingredient deleted.');
    }

    private function form(Ingredient $ingredient): View
    {
        return view('admin.ingredients.form', [
            'ingredient' => $ingredient,
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'chosen' => $ingredient->products()->pluck('products.id')->all(),
        ]);
    }

    private function save(Ingredient $ingredient, Request $request, string $action): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('ingredients', 'name')->ignore($ingredient->id)],
            'origin' => ['nullable', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:400'],
            'tip' => ['nullable', 'string', 'max:300'],
            'illustration' => ['required', Rule::in(array_keys(Ingredient::ILLUSTRATIONS))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65000'],
            'products' => ['nullable', 'array'],
            'products.*' => ['integer', 'exists:products,id'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($ingredient, $data, $action): void {
            $ingredient->fill(Arr::except($data, 'products'))->save();
            $fields = array_values(array_diff(array_keys($ingredient->getChanges()), ['updated_at']));
            if (array_filter($ingredient->products()->sync($data['products'] ?? []))) {
                $fields[] = 'products';
            }
            AuditLog::record($action, $ingredient, $ingredient->name, $fields ? ['fields' => $fields] : []);
        });
    }
}
