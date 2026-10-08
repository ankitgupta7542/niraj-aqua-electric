@extends('layouts.app', [
    'title' => 'Edit ' . $product->name,
    'pageHeading' => 'Edit Product',
    'pageSubheading' => 'Update product details, prices, stock and photos.'
])

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('products.show', $product) }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-slate-500 hover:text-slate-900 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span>Back to Product Details</span>
        </a>
    </div>

    <!-- Existing Images Management Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center justify-between">
            <span class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-600"></span>
                Product Photos Gallery ({{ $product->images->count() }})
            </span>
            <span class="text-xs text-slate-400 font-normal">Mark primary image or delete old photos</span>
        </h3>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            @forelse($product->images as $img)
                <div class="relative group bg-slate-50 rounded-xl border {{ $img->is_primary ? 'border-blue-500 ring-2 ring-blue-500/20' : 'border-slate-200' }} p-2">
                    <div class="aspect-square rounded-lg overflow-hidden bg-white mb-2">
                        <img src="{{ $img->url }}" alt="Product Image" class="w-full h-full object-contain">
                    </div>

                    <div class="flex items-center justify-between text-xs pt-1">
                        @if($img->is_primary)
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">
                                Primary
                            </span>
                        @else
                            <form action="{{ route('products.images.primary', [$product, $img]) }}" method="POST">
                                @csrf
                                <button type="submit" class="text-blue-600 hover:underline text-[11px] font-semibold">
                                    Set Primary
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('products.images.destroy', [$product, $img]) }}" method="POST"
                            onsubmit="return confirm('Delete this image?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-800 text-[11px]">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-6 text-slate-400 text-xs">
                    No images uploaded yet. You can upload below!
                </div>
            @endforelse
        </div>
    </div>

    <!-- Main Update Form -->
    <form action="{{ route('products.update', $product) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Card 1: Basic Information -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                Basic Product Information
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Product Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required value="{{ old('name', $product->name) }}"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">SKU / Product Code <span class="text-red-500">*</span></label>
                    <input type="text" name="sku" required value="{{ old('sku', $product->sku) }}"
                        class="w-full text-sm font-mono uppercase rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Category <span class="text-red-500">*</span></label>
                    <select name="category_id" required
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Brand</label>
                    <input type="text" name="brand" value="{{ old('brand', $product->brand) }}"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Model / Part Number</label>
                    <input type="text" name="model_number" value="{{ old('model_number', $product->model_number) }}"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" required
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                        <option value="active" {{ old('status', $product->status) === 'active' ? 'selected' : '' }}>Active (Visible to Staff)</option>
                        <option value="inactive" {{ old('status', $product->status) === 'inactive' ? 'selected' : '' }}>Inactive (Hidden from Staff)</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Card 2: Pricing -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                Pricing Structure
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Purchase Price ({{ $currencySymbol }}) <span class="text-red-500">*</span>
                        <span class="text-[10px] text-amber-600 font-normal block">Admin only</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="purchase_price" required value="{{ old('purchase_price', $product->purchase_price) }}"
                        class="w-full text-sm font-mono rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Selling Price ({{ $currencySymbol }}) <span class="text-red-500">*</span>
                        <span class="text-[10px] text-slate-500 font-normal block">Standard retail price</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="selling_price" required value="{{ old('selling_price', $product->selling_price) }}"
                        class="w-full text-sm font-mono font-bold rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Minimum Price ({{ $currencySymbol }}) <span class="text-red-500">*</span>
                        <span class="text-[10px] text-amber-700 font-normal block">Lowest bargain floor</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="minimum_selling_price" required value="{{ old('minimum_selling_price', $product->minimum_selling_price) }}"
                        class="w-full text-sm font-mono font-bold rounded-lg border border-slate-300 px-3 py-2.5 text-amber-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>
            </div>
        </div>

        <!-- Card 3: Stock -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                Stock & Thresholds
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Current Stock Quantity (pcs) <span class="text-red-500">*</span></label>
                    <input type="number" min="0" name="current_stock" required value="{{ old('current_stock', $product->current_stock) }}"
                        class="w-full text-sm font-mono rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Low Stock Warning Threshold <span class="text-red-500">*</span></label>
                    <input type="number" min="0" name="low_stock_threshold" required value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}"
                        class="w-full text-sm font-mono rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>
            </div>
        </div>

        <!-- Card 4: Description -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-slate-600"></span>
                Descriptions & Notes
            </h3>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Short Summary</label>
                    <input type="text" name="short_description" value="{{ old('short_description', $product->short_description) }}"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Full Technical Description</label>
                    <textarea name="description" rows="3"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">{{ old('description', $product->description) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Internal Notes</label>
                    <textarea name="notes" rows="2"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">{{ old('notes', $product->notes) }}</textarea>
                </div>
            </div>
        </div>

        <!-- Card 5: Upload Additional Images -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-600"></span>
                Upload Additional Photos
            </h3>

            <div>
                <input type="file" name="images[]" multiple accept="image/*"
                    class="block w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition cursor-pointer">
            </div>
        </div>

        <!-- Buttons -->
        <div class="flex items-center justify-end gap-3 pt-4">
            <a href="{{ route('products.show', $product) }}"
                class="px-5 py-2.5 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="submit"
                class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Update Product
            </button>
        </div>
    </form>
</div>
@endsection

