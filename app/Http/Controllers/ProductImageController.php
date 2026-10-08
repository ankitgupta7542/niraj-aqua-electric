<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductImageController extends Controller
{
    public function setPrimary(Product $product, ProductImage $image): RedirectResponse
    {
        if ($image->product_id !== $product->id) {
            abort(404);
        }

        DB::transaction(function () use ($product, $image) {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        ActivityLog::record(
            action: 'product_image_primary_set',
            entityType: 'Product',
            entityId: $product->id,
            description: "Set image #{$image->id} as primary for product '{$product->name}'."
        );

        return back()->with('success', 'Primary image updated successfully.');
    }

    public function destroy(Product $product, ProductImage $image): RedirectResponse
    {
        if ($image->product_id !== $product->id) {
            abort(404);
        }

        DB::transaction(function () use ($product, $image) {
            $wasPrimary = $image->is_primary;
            $image->deleteImageFile();
            $image->delete();

            // If we deleted the primary image, set another one as primary
            if ($wasPrimary) {
                $next = $product->images()->first();
                if ($next) {
                    $next->update(['is_primary' => true]);
                }
            }
        });

        ActivityLog::record(
            action: 'product_image_deleted',
            entityType: 'Product',
            entityId: $product->id,
            description: "Deleted an image for product '{$product->name}'."
        );

        return back()->with('success', 'Image removed successfully.');
    }
}

