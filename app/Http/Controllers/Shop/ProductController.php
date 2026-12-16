<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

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
            'categories' => $this->cachedCategories(),
        ]);
    }

    /** Public page listing every category, linking to its products. */
    public function categories()
    {
        return view('shop.categories', [
            'categories' => Category::query()
                ->withCount('products')
                ->orderBy('title')
                ->get(),
        ]);
    }

    /** Category list is read on every storefront page: cache it. */
    private function cachedCategories()
    {
        return Cache::remember(
            Category::CACHE_KEY,
            now()->addHour(),
            fn () => Category::orderBy('title')->get()
        );
    }

    public function show(Product $product)
    {
        $product->load('categorie');

        return view('shop.show', compact('product'));
    }
}
