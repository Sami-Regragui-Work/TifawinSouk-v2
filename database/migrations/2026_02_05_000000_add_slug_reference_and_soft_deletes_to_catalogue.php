<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('title');
            $table->softDeletes();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('reference')->nullable()->unique()->after('name');
            $table->softDeletes();
        });

        // Backfill existing rows so slug/reference are usable immediately.
        DB::table('categories')->orderBy('id')->each(function ($category) {
            $base = Str::slug($category->title) ?: 'category';
            $slug = $base;
            $suffix = 2;
            while (DB::table('categories')->where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
                $slug = $base.'-'.$suffix++;
            }
            DB::table('categories')->where('id', $category->id)->update(['slug' => $slug]);
        });

        DB::table('products')->orderBy('id')->each(function ($product) {
            DB::table('products')->where('id', $product->id)
                ->update(['reference' => 'REF-'.str_pad((string) $product->id, 5, '0', STR_PAD_LEFT)]);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['reference', 'deleted_at']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['slug', 'deleted_at']);
        });
    }
};
