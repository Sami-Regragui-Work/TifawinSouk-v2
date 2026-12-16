<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('title')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|max:255',
            'slug' => 'nullable|alpha_dash|max:255|unique:categories,slug',
            'description' => 'nullable',
        ]);

        Category::create($validated);

        return redirect('/categories')->with('success', 'Category created.');
    }

    public function edit($id)
    {
        $category = Category::findOrFail($id);

        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|max:255',
            'slug' => 'nullable|alpha_dash|max:255|unique:categories,slug,'.$category->id,
            'description' => 'nullable',
        ]);

        $category->update($validated);

        return redirect('/categories')->with('success', 'Category updated.');
    }

    public function destroy($id)
    {
        $category = Category::findOrFail($id);

        $category->delete(); // soft delete: restorable from the Filament panel

        return redirect('/categories')->with('success', 'Category deleted.');
    }
}
