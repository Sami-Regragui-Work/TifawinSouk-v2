<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'reference',
        'description',
        'price',
        'stock',
        'image_path',
        'categorie_id'
    ];

    // protected $attributes = [
    //     'name' => 'x',
    //     'description' => 'x',
    //     'price' => 0,
    //     'stock' => 0,
    //     'image_path' => 'x',
    //     'categorie_id' => 1,
    // ];
    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (empty($product->reference)) {
                $product->reference = 'REF-'.strtoupper(\Illuminate\Support\Str::random(8));
            }
        });
    }

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'stock' => 'integer'];
    }

    public function categorie(){
        return $this->belongsTo(Category::class, 'categorie_id');
    }

    /** English alias of categorie(). */
    public function category(){
        return $this->categorie();
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }
    public function orderProducts()
    {
        return $this->belongsToMany(Order::class, 'order_products', 'product_id', 'order_id')->withPivot('quantity', 'price_at_purchase');
    }
    public function cartProducts()
    {
        return $this->belongsToMany(Cart::class, 'cart_products', 'product_id', 'cart_id')->withPivot('quantity');
    }
}
