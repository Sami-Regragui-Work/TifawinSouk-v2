<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;

function clientUser(): User
{
    return User::factory()->create([
        'role_id' => Role::firstOrCreate(['name' => 'Client'])->id,
    ]);
}

test('guests can browse and search the storefront', function () {
    $category = Category::factory()->create(['title' => 'Spices']);
    Product::factory()->create(['name' => 'Saffron 1g', 'categorie_id' => $category->id]);
    Product::factory()->create(['name' => 'Ceramic Tagine']);

    $this->get('/')->assertOk()->assertSee('Saffron 1g')->assertSee('Ceramic Tagine');
    $this->get('/products?q=saffron')->assertOk()->assertSee('Saffron 1g')->assertDontSee('Ceramic Tagine');
    $this->get('/products?category='.$category->id)->assertOk()->assertSee('Saffron 1g')->assertDontSee('Ceramic Tagine');
});

test('guests cannot add to cart', function () {
    $product = Product::factory()->create();

    $this->post(route('client.cart.store', $product))->assertRedirect(route('login'));
});

test('client can add, update and remove cart items within stock', function () {
    $user = clientUser();
    $product = Product::factory()->create(['stock' => 3]);

    $this->actingAs($user)->post(route('client.cart.store', $product), ['quantity' => 2])
        ->assertRedirect(route('client.cart.index'));
    $this->actingAs($user)->get(route('client.cart.index'))->assertOk()->assertSee($product->name);

    // 2 already in cart + 2 more exceeds stock of 3
    $this->actingAs($user)->post(route('client.cart.store', $product), ['quantity' => 2])
        ->assertSessionHasErrors('quantity');

    $this->actingAs($user)->patch(route('client.cart.update', $product), ['quantity' => 3])
        ->assertSessionHas('success');
    $this->actingAs($user)->patch(route('client.cart.update', $product), ['quantity' => 4])
        ->assertSessionHasErrors('quantity');

    $this->actingAs($user)->delete(route('client.cart.destroy', $product))
        ->assertSessionHas('success');
    expect($user->cart->products)->toBeEmpty();
});

test('checkout creates an order, snapshots price, decrements stock and empties cart', function () {
    $user = clientUser();
    $product = Product::factory()->create(['price' => 50, 'stock' => 5]);

    $this->actingAs($user)->post(route('client.cart.store', $product), ['quantity' => 2]);
    $response = $this->actingAs($user)->post(route('client.orders.store'));

    $order = Order::firstOrFail();
    $response->assertRedirect(route('client.orders.show', $order));
    expect($order->client_id)->toBe($user->id)
        ->and($order->total())->toBe(100.0)
        ->and($product->fresh()->stock)->toBe(3)
        ->and($user->cart->fresh()->products)->toBeEmpty();

    // Later price change does not change the order total.
    $product->update(['price' => 999]);
    expect($order->fresh()->total())->toBe(100.0);
});

test('checkout with an empty cart creates no order', function () {
    $user = clientUser();

    $this->actingAs($user)->post(route('client.orders.store'))->assertSessionHasErrors('cart');
    expect(Order::count())->toBe(0);
});

test('checkout fails when stock dropped below cart quantity', function () {
    $user = clientUser();
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($user)->post(route('client.cart.store', $product), ['quantity' => 4]);
    $product->update(['stock' => 2]);

    $this->actingAs($user)->post(route('client.orders.store'))->assertSessionHasErrors('cart');
    expect(Order::count())->toBe(0)->and($product->fresh()->stock)->toBe(2);
});

test('cancelling an order restores stock and only the owner can see or cancel it', function () {
    $owner = clientUser();
    $other = clientUser();
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($owner)->post(route('client.cart.store', $product), ['quantity' => 2]);
    $this->actingAs($owner)->post(route('client.orders.store'));
    $order = Order::firstOrFail();
    expect($product->fresh()->stock)->toBe(3);

    $this->actingAs($other)->get(route('client.orders.show', $order))->assertForbidden();
    $this->actingAs($other)->delete(route('client.orders.destroy', $order))->assertForbidden();

    $this->actingAs($owner)->delete(route('client.orders.destroy', $order))
        ->assertRedirect(route('client.orders.index'));
    expect(Order::count())->toBe(1)
        ->and($order->fresh()->status)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(5);
});

test('category management is admin only', function () {
    $client = clientUser();
    $admin = User::factory()->create(['role_id' => Role::firstOrCreate(['name' => 'Admin'])->id]);

    $this->get('/categories')->assertRedirect(route('login'));
    $this->actingAs($client)->get('/categories')->assertForbidden();
    $this->actingAs($client)->post('/categories/store', ['title' => 'Hacked'])->assertForbidden();
    expect(Category::where('title', 'Hacked')->exists())->toBeFalse();

    $this->actingAs($admin)->get('/categories')->assertOk();
    $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
});

test('registered users get the Client role and a cart', function () {
    Role::firstOrCreate(['name' => 'Admin']);
    Role::firstOrCreate(['name' => 'Supplier']);
    Role::firstOrCreate(['name' => 'Client']);

    $this->post('/register', [
        'name' => 'New Client',
        'email' => 'new@example.com',
        'phone' => '0600112233',
        'address' => 'Sale, Morocco',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'new@example.com')->firstOrFail();
    expect($user->role->name)->toBe('Client')->and($user->cart)->not->toBeNull();
});
