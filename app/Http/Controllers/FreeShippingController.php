<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FreeShipping;
use App\Models\Product;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FreeShippingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'required_with:subcategory_id', 'exists:categories,id'],
            'subcategory_id' => [
                'nullable', 'integer',
                Rule::exists('subcategories', 'id')->where('category_id', $request->input('category_id')),
            ],
        ]);

        $subcategories = Subcategory::query()
            ->where('category_id', $filters['category_id'] ?? null)
            ->orderBy('priority')
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->where('status', 'active')
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($filters['subcategory_id'] ?? null, fn ($query, $id) => $query->where('subcategory_id', $id))
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($request->expectsJson()) {
            $assignedProductIds = FreeShipping::pluck('product_id')->all();

            return response()->json([
                'html' => view('backend.settings.partials.free_shipping_products', compact('products', 'assignedProductIds'))->render(),
                'count' => $products->count(),
                'subcategories' => $subcategories->map->only(['id', 'name']),
            ]);
        }

        $assignments = FreeShipping::with('product')->latest()->get();
        $assignedProductIds = $assignments->pluck('product_id')->all();
        $categories = Category::where('status', 1)->orderBy('priority')->orderBy('name')->get();

        return view('backend.settings.free_shipping', compact(
            'categories', 'subcategories', 'products', 'assignments', 'assignedProductIds', 'filters'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'validity_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => [
                'required', 'integer', 'distinct',
                Rule::exists('products', 'id')->where('status', 'active')->whereNull('deleted_at'),
                Rule::unique('free_shippings', 'product_id'),
            ],
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['product_ids'] as $productId) {
                FreeShipping::create([
                    'product_id' => $productId,
                    'expire_date' => $validated['validity_date'] ?? null,
                ]);
            }
        });

        return back()->with('success', 'Free shipping products added successfully.');
    }

    public function update(Request $request, FreeShipping $freeShipping)
    {
        $validated = $request->validateWithBag('freeShippingUpdate', [
            'validity_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $freeShipping->update(['expire_date' => $validated['validity_date'] ?? null]);

        return back()->with('success', 'Free shipping validity updated successfully.');
    }

    public function destroy(Request $request, FreeShipping $freeShipping)
    {
        abort_unless($freeShipping->delete(), 500, 'Could not remove the free shipping product.');

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Free shipping product removed successfully.']);
        }

        return back()->with('success', 'Free shipping product removed successfully.');
    }
}
