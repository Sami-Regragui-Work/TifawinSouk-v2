<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /** Public storefront: browse, search and filter the catalogue. */
    public function index(Request $request)
    {
        $products = Product::query()
            ->with('categorie')
            ->when($request->filled('q'), fn ($query) => $query->where(
                fn ($q) => $q->where('name', 'like', '%'.$request->q.'%')
                    ->orWhere('description', 'like', '%'.$request->q.'%')
            ))
            ->when($request->filled('category'), fn ($query) => $query->where('categorie_id', $request->category))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('shop.index', [
            'products' => $products,
            'categories' => Category::orderBy('title')->get(),
        ]);
    }

    public function show(Product $product)
    {
        $product->load('categorie');

        return view('shop.show', compact('product'));
    }
}
