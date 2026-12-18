<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $isAdmin = Auth::user()->isAdmin();

        $categories = Category::withCount(['products' => fn ($products) => $products->when(! $isAdmin, fn ($q) => $q->active())])
            ->when(! $isAdmin, fn ($q) => $q->active())
            ->search($search)
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('categories.index', compact('categories', 'search', 'isAdmin'));
    }

    public function create(): View
    {
        return view('categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = Auth::user();

        $category = Category::create([
            'name' => $validated['name'],
            'slug' => Category::uniqueSlugFor($validated['name']),
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
        ]);

        ActivityLog::record(
            action: 'category_created',
            entityType: 'Category',
            entityId: $category->id,
            description: "Category '{$category->name}' created by {$user->name}."
        );

        return redirect()->route('categories.index')
            ->with('success', "Category '{$category->name}' created successfully.");
    }

    public function edit(Category $category): View
    {
        return view('categories.edit', compact('category'));
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $validated = $request->validated();
        $user = Auth::user();

        $category->update([
            'name' => $validated['name'],
            'slug' => Category::uniqueSlugFor($validated['name'], $category->id),
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
        ]);

        ActivityLog::record(
            action: 'category_updated',
            entityType: 'Category',
            entityId: $category->id,
            description: "Category '{$category->name}' updated by {$user->name}."
        );

        return redirect()->route('categories.index')
            ->with('success', "Category '{$category->name}' updated successfully.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        $user = Auth::user();
        $productsCount = $category->products()->count();

        if ($productsCount > 0) {
            return back()->withErrors([
                'error' => "Cannot delete category '{$category->name}' because it contains {$productsCount} product(s). Please reassign or delete the products first.",
            ]);
        }

        $name = $category->name;
        $id = $category->id;

        DB::transaction(function () use ($category, $name, $id): void {
            // Free the name and slug so a new category can reuse them; the deleted row keeps a tagged copy.
            $category->update([
                'name' => mb_substr($name, 0, 230)." (deleted #{$id})",
                'slug' => "{$category->slug}-deleted-{$id}",
            ]);
            $category->delete();
        });

        ActivityLog::record(
            action: 'category_deleted',
            entityType: 'Category',
            entityId: $id,
            description: "Category '{$name}' deleted by {$user->name}."
        );

        return redirect()->route('categories.index')
            ->with('success', "Category '{$name}' deleted successfully.");
    }
}
