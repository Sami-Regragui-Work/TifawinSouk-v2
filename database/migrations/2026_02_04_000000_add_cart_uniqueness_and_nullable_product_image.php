<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One cart per client, one row per product inside a cart.
        Schema::table('carts', function (Blueprint $table) {
            $table->unique('client_id');
        });

        Schema::table('cart_products', function (Blueprint $table) {
            $table->unique(['cart_id', 'product_id']);
        });

        // Products may have no image (the storefront hides the <img> then).
        Schema::table('products', function (Blueprint $table) {
            $table->string('image_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropUnique(['client_id']);
        });

        Schema::table('cart_products', function (Blueprint $table) {
            $table->dropUnique(['cart_id', 'product_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('image_path')->default('x')->change();
        });
    }
};
