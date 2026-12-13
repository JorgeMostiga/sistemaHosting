<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', [
            'categories' => Category::with('parent')->withCount('products')->orderBy('type')->orderBy('sort_order')->orderBy('name')->get(),
            'types' => ProductType::cases(),
        ]);
    }

    public function store(CategoryRequest $request)
    {
        $category = Category::create($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Categoría «'.$category->name.'» creada.');
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Categoría actualizada.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->with('error', '«'.$category->name.'» tiene productos o subcategorías: desactívala en lugar de eliminarla.');
        }

        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Categoría «'.$name.'» eliminada.');
    }
}
