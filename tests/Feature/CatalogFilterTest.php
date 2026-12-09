<?php

namespace Tests\Feature;

use App\Http\Controllers\Frontend\ProductController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CatalogFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        foreach ([
            '2026_03_06_223651_create_categories_table.php',
            '2026_03_06_232919_create_subcategories_table.php',
            '2026_03_07_125010_create_brands_table.php',
            '2026_03_07_215913_create_products_table.php',
            '2026_03_10_145027_create_product_variations_table.php',
            '2026_04_10_182409_create_banners_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
    }

    public function test_initial_pages_use_their_category_subcategory_or_brand(): void
    {
        [$category, $subcategory, $brand] = $this->catalog();
        $inside = $this->product('Inside', 1, $category->id, $subcategory->id, $brand->id);
        $outside = $this->product('Outside', 2, $category->id + 1, null, null);
        $this->product('Inactive', 3, $category->id, $subcategory->id, $brand->id, 'inactive');
        $controller = new ProductController;

        foreach ([
            $controller->category_products(Request::create('/'), $category->slug),
            $controller->subcategory_products(Request::create('/'), $subcategory->slug),
            $controller->brand_product(Request::create('/'), $brand->slug),
        ] as $view) {
            $this->assertSame([$inside->id], $view->getData()['products']->pluck('id')->all());
        }

        $reset = $controller->category_products(Request::create('/', 'GET', ['filters_active' => 1]), $category->slug);
        $this->assertEqualsCanonicalizing([$inside->id, $outside->id], $reset->getData()['products']->pluck('id')->all());
    }

    public function test_combined_filters_use_lowest_variation_price(): void
    {
        [$category, $subcategory, $brand] = $this->catalog();
        $first = $this->product('First', 1, $category->id, $subcategory->id, $brand->id);
        $second = $this->product('Second', 2, $category->id, $subcategory->id, $brand->id);
        $this->product('Other brand', 3, $category->id, $subcategory->id, null);
        foreach ([['product' => $first, 'price' => '90'], ['product' => $first, 'price' => '100'], ['product' => $second, 'price' => '20']] as $variation) {
            ProductVariation::create([
                'product_id' => $variation['product']->id,
                'attribute_id' => 1,
                'attributeValue_id' => 1,
                'price' => $variation['price'],
                'stock' => 5,
                'sku' => 'variation-'.$variation['product']->id.'-'.$variation['price'],
            ]);
        }
        $request = Request::create('/category/test', 'GET', [
            'filters_active' => 1,
            'category_ids' => [$category->id],
            'subcategory_ids' => [$subcategory->id],
            'brand_ids' => [$brand->id],
            'min_price' => 80,
            'max_price' => 100,
            'sort' => 'low',
        ]);
        $view = (new ProductController)->category_products($request, $category->slug);
        $this->assertSame([$first->id], $view->getData()['products']->pluck('id')->all());
        $this->assertSame(1000, $view->getData()['priceMax']);
    }

    public function test_catalog_sidebar_renders_initial_selection_and_price_controls(): void
    {
        [$category, $subcategory, $brand] = $this->catalog();
        $this->product('Inside', 1, $category->id, $subcategory->id, $brand->id);
        $view = (new ProductController)->subcategory_products(Request::create('/'), $subcategory->slug);
        $template = file_get_contents(resource_path('views/frontend/product/filtered-catalog.blade.php'));
        $template = str_replace("@extends('frontend.layouts.app')", '', $template);
        $html = Blade::render($template."\n@yield('content')", array_merge(
            $view->getData(),
            ['errors' => new ViewErrorBag]
        ));

        $this->assertStringContainsString('name="category_ids[]" value="'.$category->id.'"', $html);
        $this->assertStringContainsString('name="subcategory_ids[]" value="'.$subcategory->id.'"', $html);
        $this->assertSame(2, substr_count($html, 'checked'));
        $this->assertStringContainsString('data-category-toggle', $html);
        $this->assertStringContainsString('data-subcategory-list', $html);
        $this->assertStringNotContainsString('Subcategories</summary>', $html);
        $this->assertStringContainsString('name="brand_ids[]"', $html);
        $this->assertStringContainsString('id="catalog-price-slider"', $html);
        $this->assertStringContainsString('class="catalog-price-card"', $html);
        $this->assertStringContainsString('>Minimum</span>', $html);
        $this->assertStringContainsString('>৳', $html);
        $this->assertStringContainsString('Inside', $html);
    }

    public function test_ajax_results_pagination_and_empty_state(): void
    {
        [$category] = $this->catalog();
        for ($i = 1; $i <= 22; $i++) {
            $this->product('Product '.$i, $i, $category->id, null, null);
        }
        $query = http_build_query(['filters_active' => 1, 'category_ids' => [$category->id], 'page' => 2]);
        $response = $this->get(route('category', $category->slug).'?'.$query, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ]);
        $response->assertOk()->assertJsonPath('html', fn ($html) => str_contains($html, '22 products found')
            && substr_count($html, 'product-card-custom') === 1
            && str_contains($html, 'filters_active=1')
            && str_contains($html, 'category_ids%5B0%5D='));

        $empty = $this->get(route('category', $category->slug).'?filters_active=1&brand_ids%5B%5D=999', [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ]);
        $empty->assertOk()->assertJsonPath('html', fn ($html) => str_contains($html, 'No products found'));
    }

    public function test_products_page_uses_the_same_sidebar_catalog_with_all_products(): void
    {
        [$category, $subcategory, $brand] = $this->catalog();
        $a = $this->product('A', 1, $category->id, $subcategory->id, $brand->id);
        $b = $this->product('B', 2, $category->id + 1, null, null);

        $view = (new ProductController)->products(Request::create('/products'));
        $this->assertSame('frontend.product.filtered-catalog', $view->name());
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $view->getData()['products']->pluck('id')->all());

        $filtered = (new ProductController)->products(Request::create('/products', 'GET', ['brand_ids' => [$brand->id]]));
        $this->assertSame([$a->id], $filtered->getData()['products']->pluck('id')->all());
    }

    public function test_invalid_price_range_is_rejected(): void
    {
        [$category] = $this->catalog();
        $this->expectException(ValidationException::class);
        (new ProductController)->category_products(Request::create('/', 'GET', [
            'min_price' => 100, 'max_price' => 50,
        ]), $category->slug);
    }

    private function catalog(): array
    {
        $category = Category::create(['name' => 'Category', 'slug' => 'category', 'logo' => 'x']);
        $subcategory = Subcategory::create(['category_id' => $category->id, 'name' => 'Subcategory', 'slug' => 'subcategory']);
        $brand = Brand::create(['name' => 'Brand', 'slug' => 'brand', 'logo' => 'x']);

        return [$category, $subcategory, $brand];
    }

    private function product(string $name, int $sku, int $category, ?int $subcategory, ?int $brand, string $status = 'active'): Product
    {
        return Product::create([
            'name' => $name, 'description' => 'Description', 'category_id' => $category,
            'subcategory_id' => $subcategory, 'brand_id' => $brand, 'sku' => $sku,
            'price' => 200, 'stock' => 5, 'slug' => 'product-'.$sku, 'status' => $status,
        ]);
    }
}
