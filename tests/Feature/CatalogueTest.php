<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

test('guests can list public categories and follow one to its products', function () {
    $category = Category::factory()->create(['title' => 'Spices']);
    Product::factory()->create(['name' => 'Saffron 1g', 'categorie_id' => $category->id]);

    $this->get(route('shop.categories'))
        ->assertOk()
        ->assertSee('Spices')
        ->assertSee('1 product(s)');

    $this->get(route('products.index', ['category' => $category->id]))
        ->assertOk()
        ->assertSee('Saffron 1g');
});

test('category slug and product reference are generated when omitted', function () {
    $category = Category::create(['title' => 'Oils & Honey']);
    $product = Product::create([
        'name' => 'Argan Oil',
        'description' => 'Cold-pressed.',
        'price' => 95,
        'stock' => 10,
        'categorie_id' => $category->id,
    ]);

    expect($category->slug)->toBe('oils-honey')
        ->and($product->reference)->toStartWith('REF-')
        ->and($category->products->pluck('id'))->toContain($product->id);
});

test('duplicate category titles get distinct slugs', function () {
    $first = Category::create(['title' => 'Crafts']);
    $second = Category::create(['title' => 'Crafts']);

    expect($first->slug)->toBe('crafts')
        ->and($second->slug)->toBe('crafts-2');
});

test('products and categories are soft deleted and can be restored', function () {
    $product = Product::factory()->create();
    $category = $product->categorie;

    $product->delete();
    $category->delete();

    expect(Product::find($product->id))->toBeNull()
        ->and(Category::find($category->id))->toBeNull()
        ->and(Product::withTrashed()->find($product->id))->not->toBeNull();

    $product->restore();
    $category->restore();

    expect(Product::find($product->id))->not->toBeNull()
        ->and(Category::find($category->id))->not->toBeNull();
});

test('admin category creation validates slug and flashes success', function () {
    $admin = User::factory()->create([
        'role_id' => Role::firstOrCreate(['name' => 'Admin'])->id,
    ]);
    Category::factory()->create(['slug' => 'spices']);

    $this->actingAs($admin)
        ->post(route('categories.store'), ['title' => 'Other', 'slug' => 'spices'])
        ->assertSessionHasErrors('slug');

    $this->actingAs($admin)
        ->post(route('categories.store'), ['title' => 'Herbs'])
        ->assertRedirect('/categories')
        ->assertSessionHas('success');

    expect(Category::where('title', 'Herbs')->value('slug'))->toBe('herbs');
});

test('public category list is cached and invalidated on change', function () {
    Category::factory()->create(['title' => 'Spices']);

    $this->get('/')->assertOk();
    expect(Cache::has(Category::CACHE_KEY))->toBeTrue();

    Category::factory()->create(['title' => 'Crafts']);
    expect(Cache::has(Category::CACHE_KEY))->toBeFalse();
});
