<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Marcas e categorias. Changes clear the cached mega-menu. */
class CatalogTaxonomyController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Catalog', [
            'brands' => Brand::query()->withCount('products')->orderBy('name')->get(['id', 'name', 'slug']),
            'categories' => Category::query()->withCount('products')->orderBy('position')->get(['id', 'name', 'slug', 'parent_id', 'position']),
        ]);
    }

    public function saveBrand(Request $request, ?Brand $brand = null): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('brands', 'name')->ignore($brand)]]);
        $brand ??= new Brand;
        $brand->fill(['name' => $data['name'], 'slug' => Str::slug($data['name'])]);
        Audit::save($brand->exists ? 'brand.updated' : 'brand.created', $brand);
        Cache::forget('store.menu');

        return back()->with('success', 'Marca salva.');
    }

    public function destroyBrand(Brand $brand): RedirectResponse
    {
        if ($brand->products()->exists()) {
            return back()->with('error', 'Esta marca tem produtos. Mude a marca deles antes de excluir.');
        }
        Audit::log('brand.deleted', $brand, ['name' => $brand->name]);
        $brand->delete();
        Cache::forget('store.menu');

        return back()->with('success', 'Marca excluída.');
    }

    public function saveCategory(Request $request, ?Category $category = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'alpha_dash', 'max:80', Rule::unique('categories', 'slug')->ignore($category)],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id', Rule::notIn(array_filter([$category?->id]))],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $category ??= new Category;
        $category->fill([...$data, 'slug' => $data['slug'] ?? Str::slug($data['name']), 'position' => $data['position'] ?? 0]);
        Audit::save($category->exists ? 'category.updated' : 'category.created', $category);
        Cache::forget('store.menu');

        return back()->with('success', 'Categoria salva.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Esta categoria tem produtos. Mude a categoria deles antes de excluir.');
        }
        Audit::log('category.deleted', $category, ['name' => $category->name]);
        $category->delete();
        Cache::forget('store.menu');

        return back()->with('success', 'Categoria excluída.');
    }
}
