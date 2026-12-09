<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\FeaturedProduct;
use App\Models\Product;
use App\Models\Review;
use App\Models\SpecialDeal;
use App\Models\Subcategory;
use App\Models\TodaysDeal;
use App\Services\CartService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function product($slug)
    {
        if (Product::where('slug', $slug)->doesntExist()) {
            abort(404);
        }

        $product = Product::where('slug', $slug)
            ->with(
                'category',
                'subcategory',
                'brand',
                'meta',
                'galleries',
                'variations'
            )
            ->first();

        // Store product in recently viewed
        $this->recentlyViewed($product->id);

        $relatedProduct = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->get();

        $cartCount = CartService::count();

        $banner = Cache::remember('homeBanners', 86400, function () {
            return Banner::where('status', 1)->get();
        });

        $productBanner = $banner->where('type', 'product_banner')->first();

        return view('frontend.product.single', compact(
            'product',
            'relatedProduct',
            'cartCount',
            'productBanner'
        ));
    }

    public function products(Request $request)
    {
        return $this->filteredCatalog($request, 'Shop', []);
    }

    public function ajaxProducts(Request $request)
    {
        try {

            $query = Product::query()
                ->where('status', 'active')
                ->with([
                    'orderDetails',
                    'category',
                    'variations.attribute',
                    'variations.attributeValue'
                ]);


            // Category Filter
            if (!empty($request->categories)) {
                $query->whereIn('category_id', $request->categories);
            }


            // Brand Filter
            if (!empty($request->brands)) {
                $query->whereIn('brand_id', $request->brands);
            }


            // Price Filter
            if ($request->filled('min_price') && $request->filled('max_price')) {
                $query->whereBetween('price', [
                    $request->min_price,
                    $request->max_price
                ]);
            }


            // Sorting
            switch ($request->sort) {

                case 'low':
                    $query->orderBy('price', 'asc');
                    break;

                case 'high':
                    $query->orderBy('price', 'desc');
                    break;

                case 'aToz':
                    $query->orderBy('name', 'asc');
                    break;

                case 'zToa':
                    $query->orderBy('name', 'desc');
                    break;

                case 'pop':
                    $query->withCount('orderDetails')
                        ->orderBy('order_details_count', 'desc');
                    break;

                default:
                    $query->latest();
                    break;
            }


            // Pagination
            $products = $query->paginate(21);


            return response()->json([
                'html' => view(
                    'frontend.product.partials.product-list',
                    compact('products')
                )->render(),

                'pagination' => $products
                    ->links('pagination::bootstrap-5')
                    ->render(),
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function category_products(Request $request, $slug)
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        return $this->filteredCatalog($request, $category->name, ['category_ids' => [$category->id]]);
    }

    public function subcategory_products(Request $request, $slug)
    {
        $subcategory = Subcategory::with('category')->where('slug', $slug)->firstOrFail();

        return $this->filteredCatalog($request, $subcategory->name, [
            'category_ids' => [$subcategory->category_id],
            'subcategory_ids' => [$subcategory->id],
        ], $subcategory->category);
    }


    public function brands()
    {
        $brands = Brand::where('status', '1')->orderBy('priority', 'asc')
            ->paginate(14);
        return view('frontend.brand.brand_list', compact('brands'));
    }

    public function brand_product(Request $request, $slug)
    {
        $brand = Brand::where('slug', $slug)->firstOrFail();

        return $this->filteredCatalog($request, $brand->name, ['brand_ids' => [$brand->id]]);
    }

    private function filteredCatalog(Request $request, string $title, array $defaults, ?Category $parentCategory = null)
    {
        $validated = $request->validate([
            'filters_active' => ['nullable', 'in:1'],
            'category_ids' => ['sometimes', 'array', 'max:100'],
            'category_ids.*' => ['integer', 'distinct', 'min:1'],
            'subcategory_ids' => ['sometimes', 'array', 'max:100'],
            'subcategory_ids.*' => ['integer', 'distinct', 'min:1'],
            'brand_ids' => ['sometimes', 'array', 'max:100'],
            'brand_ids.*' => ['integer', 'distinct', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', 'in:low,high,aToz,zToa,pop'],
        ]);

        $filters = [];
        foreach (['category_ids', 'subcategory_ids', 'brand_ids'] as $key) {
            $values = $validated[$key] ?? (empty($validated['filters_active']) ? ($defaults[$key] ?? []) : []);
            $filters[$key] = array_map('intval', $values);
        }
        $filters['min_price'] = $validated['min_price'] ?? null;
        $filters['max_price'] = $validated['max_price'] ?? null;
        $filters['sort'] = $validated['sort'] ?? '';

        if ($filters['min_price'] !== null && $filters['max_price'] !== null
            && (float) $filters['min_price'] > (float) $filters['max_price']) {
            throw ValidationException::withMessages(['max_price' => 'Maximum price must be greater than or equal to minimum price.']);
        }

        $price = 'COALESCE((SELECT MIN(CAST(product_variations.price AS DECIMAL(20,2))) FROM product_variations WHERE product_variations.product_id = products.id), products.price)';
        $query = Product::query()->where('status', 'active');
        foreach (['category_ids' => 'category_id', 'subcategory_ids' => 'subcategory_id', 'brand_ids' => 'brand_id'] as $key => $column) {
            if ($filters[$key]) {
                $query->whereIn($column, $filters[$key]);
            }
        }
        if ($filters['min_price'] !== null) {
            $query->whereRaw("$price >= ?", [$filters['min_price']]);
        }
        if ($filters['max_price'] !== null) {
            $query->whereRaw("$price <= ?", [$filters['max_price']]);
        }
        switch ($filters['sort']) {
            case 'low':
                $query->orderByRaw("$price ASC");
                break;
            case 'high':
                $query->orderByRaw("$price DESC");
                break;
            case 'aToz':
                $query->orderBy('name');
                break;
            case 'zToa':
                $query->orderByDesc('name');
                break;
            case 'pop':
                $query->withCount('orderDetails')->orderByDesc('order_details_count');
                break;
            default:
                $query->latest();
        }
        $products = $query->orderByDesc('id')->paginate(21)->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('frontend.product.partials.catalog-results', compact('products'))->render(),
            ]);
        }

        $activeProducts = fn (Builder $query) => $query->where('status', 'active');
        $categories = Category::where('status', 1)->orderBy('priority')->orderBy('name')
            ->withCount(['products' => $activeProducts])
            ->with(['subcategories' => fn ($query) => $query->where('status', 1)->orderBy('priority')
                ->orderBy('name')->withCount(['products' => $activeProducts])])
            ->get();
        $brands = Brand::where('status', 1)->orderBy('priority')->orderBy('name')
            ->withCount(['products' => $activeProducts])->get();
        $banner = Banner::where('type', 'product_banner')->where('status', 1)->first();
        $maxProductPrice = Product::where('status', 'active')->max('price');
        $maxVariationPrice = \App\Models\ProductVariation::whereHas('variant', $activeProducts)
            ->selectRaw('MAX(CAST(price AS DECIMAL(20,2))) AS maximum')->first()->maximum;
        $priceMax = max(1000, ceil(max((float) $maxProductPrice, (float) $maxVariationPrice, (float) $filters['min_price'], (float) $filters['max_price']) / 1000) * 1000);

        return view('frontend.product.filtered-catalog', compact(
            'title', 'parentCategory', 'filters', 'products', 'categories', 'brands', 'banner', 'priceMax'
        ));
    }

    public function supperDeals()
    {
        $productIds = FeaturedProduct::where('status', 1)
            ->latest()
            ->pluck('product_id');

        $products = Product::whereIn('id', $productIds)
            ->latest()
            ->paginate(21);
        $banner = Banner::where('type', 'product_banner')->first();
        return view('frontend.supperDeals.supperDeals_product', compact('banner', 'products'));
    }
    public function specialDeal()
    {
        $specialDeals = SpecialDeal::where('status', 1)
            ->latest()
            ->paginate(21);

        $banner = Banner::where('type', 'product_banner')->first();
        return view('frontend.todaysDeal.todaysDeal_product', compact('banner', 'specialDeals'));
    }

    public function search_product_ajax(Request $request)
    {
        $query = $request->search;

        $products = Product::where('name', 'LIKE', "%{$query}%")
            ->latest()
            ->take(5)
            ->get();

        return response()->json($products);
    }

    public function search_product(Request $request)
    {
        $query = $request->q;
        $products = Product::where('name', 'LIKE', "%{$query}%")
            ->latest()
            ->paginate(21);
        $banner = Banner::where('type', 'product_banner')->first();
        return view('frontend.search.search_page', compact('products', 'banner'));
    }


















    private function recentlyViewed($productId)
    {
        $recentlyViewed = request()->cookie('recently_viewed_products', []);

        if (is_string($recentlyViewed)) {
            $recentlyViewed = json_decode($recentlyViewed, true) ?? [];
        }

        // Remove product if already exists
        $recentlyViewed = array_values(
            array_diff($recentlyViewed, [$productId])
        );

        // Add current product at the beginning
        array_unshift($recentlyViewed, $productId);

        // Keep only latest 10 products
        $recentlyViewed = array_slice($recentlyViewed, 0, 10);

        // Store cookie for 30 days
        cookie()->queue(
            'recently_viewed_products',
            json_encode($recentlyViewed),
            60 * 24 * 30
        );
    }
}