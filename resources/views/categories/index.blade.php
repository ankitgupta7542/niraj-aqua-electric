@extends('layouts.app', [
    'title' => 'Categories',
    'pageHeading' => 'Categories',
])

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <form action="{{ route('categories.index') }}" method="GET" class="flex gap-2 w-full sm:max-w-sm">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search categories..."
                class="flex-1 min-w-0 px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600">
            <button type="submit" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-sm font-semibold shrink-0">Search</button>
        </form>

        @if($isAdmin)
        <a href="{{ route('categories.create') }}"
            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add Category
        </a>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="hidden md:grid grid-cols-12 gap-3 px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
            <div class="col-span-5">Category</div>
            <div class="col-span-2 text-center">Products</div>
            <div class="col-span-2 text-center">@if($isAdmin) Status @endif</div>
            <div class="col-span-3 text-right">Actions</div>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($categories as $category)
                <div class="px-4 py-3 grid grid-cols-12 gap-x-3 gap-y-2 items-center">
                    <div class="col-span-9 md:col-span-5 min-w-0">
                        <p class="font-semibold text-slate-900">{{ $category->name }}</p>
                        @if($category->description)
                            <p class="text-xs text-slate-500 truncate">{{ $category->description }}</p>
                        @endif
                    </div>

                    <div class="col-span-3 md:col-span-2 md:order-none text-right md:text-center">
                        @if($isAdmin)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $category->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }} md:hidden">
                            {{ ucfirst($category->status) }}
                        </span>
                        @endif
                        <a href="{{ route('products.index', ['category_id' => $category->id]) }}" class="hidden md:inline text-sm font-semibold text-blue-600 hover:underline">
                            {{ $category->products_count }}
                        </a>
                    </div>

                    <div class="hidden md:block md:col-span-2 text-center">
                        @if($isAdmin)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $category->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ ucfirst($category->status) }}
                        </span>
                        @endif
                    </div>

                    <div class="col-span-12 md:col-span-3 flex items-center gap-2 md:justify-end">
                        <a href="{{ route('products.index', ['category_id' => $category->id]) }}"
                            class="md:hidden flex-1 text-center px-3 py-2 bg-blue-50 text-blue-700 rounded-lg text-sm font-medium">
                            {{ $category->products_count }} products
                        </a>
                        @if($isAdmin)
                        <a href="{{ route('categories.edit', $category) }}"
                            class="flex-1 md:flex-none text-center px-3 py-2 md:py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg md:rounded-md text-sm md:text-xs font-medium">
                            Edit
                        </a>
                        <form action="{{ route('categories.destroy', $category) }}" method="POST" class="flex-1 md:flex-none"
                            onsubmit="return confirm(@js("Delete category '{$category->name}'?"));">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="w-full px-3 py-2 md:py-1 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg md:rounded-md text-sm md:text-xs font-medium">
                                Delete
                            </button>
                        </form>
                        @else
                        <a href="{{ route('products.index', ['category_id' => $category->id]) }}"
                            class="hidden md:inline-flex px-3 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-md text-xs font-medium">
                            View products
                        </a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="py-10 text-center text-slate-400 text-sm">No categories found.</p>
            @endforelse
        </div>
    </div>

    <div>
        {{ $categories->links() }}
    </div>
</div>
@endsection
