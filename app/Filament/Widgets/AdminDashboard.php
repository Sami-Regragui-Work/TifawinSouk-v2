<?php

namespace App\Filament\Widgets;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

class AdminDashboard extends Widget
{
    protected string $view = 'filament.widgets.admin-dashboard';

    protected int|string|array $columnSpan = 'full';

    /**
     * Headline numbers for the admin dashboard. Revenue sums the
     * snapshotted order lines of every non-cancelled order.
     *
     * @return array{users: int, products: int, categories: int, orders: int,
     *               revenue: float, low_stock: int, orders_by_status: array<string, int>}
     */
    public static function stats(): array
    {
        $byStatus = Order::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'users' => User::count(),
            'products' => Product::count(),
            'categories' => Category::count(),
            'orders' => Order::count(),
            'revenue' => (float) DB::table('order_products')
                ->join('orders', 'orders.id', '=', 'order_products.order_id')
                ->where('orders.status', '!=', 'cancelled')
                ->sum(DB::raw('order_products.quantity * order_products.price_at_purchase')),
            'low_stock' => Product::where('stock', '<=', 5)->count(),
            'orders_by_status' => collect(Order::STATUSES)
                ->mapWithKeys(fn ($status) => [$status => (int) ($byStatus[$status] ?? 0)])
                ->all(),
        ];
    }

    public function getViewData(): array
    {
        return ['stats' => self::stats()];
    }
}
