<?php

use App\Filament\Widgets\AdminDashboard;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;

function adminUser(): User
{
    return User::factory()->create([
        'role_id' => Role::firstOrCreate(['name' => 'Admin'])->id,
    ]);
}

function placedOrder(User $client, Product $product, int $quantity = 2): Order
{
    test()->actingAs($client)->post(route('client.cart.store', $product), ['quantity' => $quantity]);
    test()->actingAs($client)->post(route('client.orders.store'));

    return Order::latest('id')->firstOrFail();
}

test('checkout creates a pending order and the client sees its status', function () {
    $client = clientUser();
    $product = Product::factory()->create(['price' => 50, 'stock' => 5]);

    $order = placedOrder($client, $product);

    expect($order->status)->toBe('pending');
    $this->actingAs($client)->get(route('client.orders.index'))
        ->assertOk()->assertSee('Pending');
    $this->actingAs($client)->get(route('client.orders.show', $order))
        ->assertOk()->assertSee('Pending')->assertSee('Cancel order');
});

test('admin moves an order through statuses and cancelling restores stock once', function () {
    $admin = adminUser();
    $client = clientUser();
    $product = Product::factory()->create(['price' => 50, 'stock' => 5]);
    $order = placedOrder($client, $product);
    expect($product->fresh()->stock)->toBe(3);

    // Clients cannot change statuses.
    $this->actingAs($client)->patch(route('admin.orders.update', $order), ['status' => 'shipped'])
        ->assertForbidden();

    foreach (['confirmed', 'shipped'] as $status) {
        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => $status])
            ->assertRedirect();
        expect($order->fresh()->status)->toBe($status);
    }

    // A shipped order can no longer be cancelled by the client.
    $this->actingAs($client)->delete(route('client.orders.destroy', $order))
        ->assertSessionHasErrors('order');
    expect($order->fresh()->status)->toBe('shipped')
        ->and($product->fresh()->stock)->toBe(3);

    $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])
        ->assertRedirect();
    expect($order->fresh()->status)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(5);

    // Cancelled is final: no way back, and stock is not restored twice.
    $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'pending'])
        ->assertSessionHasErrors('status');
    expect($order->fresh()->status)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(5);

    $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'bogus'])
        ->assertSessionHasErrors('status');
});

test('admin order list filters by status', function () {
    $admin = adminUser();
    $client = clientUser();
    $product = Product::factory()->create(['stock' => 10]);
    $pending = placedOrder($client, $product, 1);
    $delivered = placedOrder($client, $product, 1);
    $delivered->update(['status' => 'delivered']);

    $this->actingAs($admin)->get(route('admin.orders.index', ['status' => 'delivered']))
        ->assertOk()->assertSee('#'.$delivered->id)->assertDontSee('#'.$pending->id);
    $this->actingAs($admin)->get(route('admin.orders.index'))
        ->assertOk()->assertSee('Pending')->assertSee('Delivered');
});

test('dashboard stats count the shop and exclude cancelled orders from revenue', function () {
    $admin = adminUser();
    $client = clientUser();
    Category::factory()->count(2)->create();
    $product = Product::factory()->create(['price' => 100, 'stock' => 10]);
    Product::factory()->create(['stock' => 2]); // low stock

    $kept = placedOrder($client, $product, 2);       // 200 DH, pending
    $cancelled = placedOrder($client, $product, 1);  // 100 DH, then cancelled
    $this->actingAs($client)->delete(route('client.orders.destroy', $cancelled));

    $stats = AdminDashboard::stats();
    expect($stats['users'])->toBe(2)
        ->and($stats['products'])->toBe(2)
        ->and($stats['categories'])->toBeGreaterThan(1)
        ->and($stats['orders'])->toBe(2)
        ->and($stats['revenue'])->toBe(200.0)
        ->and($stats['low_stock'])->toBe(1)
        ->and($stats['orders_by_status']['pending'])->toBe(1)
        ->and($stats['orders_by_status']['cancelled'])->toBe(1);

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()->assertSee('Revenue (DH)')->assertSee('200.00')
        ->assertSee('Orders by status');
    $this->actingAs($client)->get(route('dashboard'))
        ->assertOk()->assertDontSee('Revenue (DH)');
});
