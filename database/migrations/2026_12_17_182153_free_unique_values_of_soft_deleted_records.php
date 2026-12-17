<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tag the unique columns of already soft-deleted products and categories so their
     * SKU, name and slug can be reused, matching how deletes work from now on.
     */
    public function up(): void
    {
        DB::table('products')
            ->whereNotNull('deleted_at')
            ->where('sku', 'not like', '%-DELETED-%')
            ->orderBy('id')
            ->each(function (object $product): void {
                DB::table('products')->where('id', $product->id)->update([
                    'sku' => "{$product->sku}-DELETED-{$product->id}",
                ]);
            });

        DB::table('categories')
            ->whereNotNull('deleted_at')
            ->where('slug', 'not like', '%-deleted-%')
            ->orderBy('id')
            ->each(function (object $category): void {
                DB::table('categories')->where('id', $category->id)->update([
                    'name' => mb_substr($category->name, 0, 230)." (deleted #{$category->id})",
                    'slug' => "{$category->slug}-deleted-{$category->id}",
                ]);
            });
    }

    /**
     * The original values are kept inside the tagged text, so no automatic rollback is attempted.
     */
    public function down(): void
    {
        //
    }
};
