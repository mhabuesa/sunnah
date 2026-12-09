<?php

namespace Tests\Feature;

use App\Http\Controllers\Frontend\OrderController;
use App\Jobs\OrderConfirmationJob;
use App\Models\Coupon;
use App\Models\FreeShipping;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Session;
use Mockery;
use Raziul\Sslcommerz\Data\PaymentResponse;
use Raziul\Sslcommerz\Facades\Sslcommerz;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FreeShippingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_03_06_223651_create_categories_table.php',
            '2026_03_06_232919_create_subcategories_table.php',
            '2026_03_07_215913_create_products_table.php',
            '2026_03_10_145027_create_product_variations_table.php',
            '2026_03_18_232059_create_customers_table.php',
            '2026_03_22_082827_create_orders_table.php',
            '2026_03_22_091514_create_order_details_table.php',
            '2026_04_05_110010_create_coupons_table.php',
            '2026_11_05_184754_create_transactions_table.php',
            '2026_11_25_222258_create_special_deals_table.php',
            '2026_11_29_114719_create_permission_tables.php',
            '2026_12_08_000000_create_free_shippings_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }

        Carbon::setTestNow('2026-12-08 15:00:00');
        Queue::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_validity_includes_today_and_unlimited_but_excludes_expired(): void
    {
        $today = $this->product('Today', 1);
        $unlimited = $this->product('Unlimited', 2);
        $expired = $this->product('Expired', 3);

        FreeShipping::create(['product_id' => $today->id, 'expire_date' => '2026-12-08']);
        FreeShipping::create(['product_id' => $unlimited->id, 'expire_date' => null]);
        FreeShipping::create(['product_id' => $expired->id, 'expire_date' => '2026-12-07']);

        $this->assertEqualsCanonicalizing(
            [$today->id, $unlimited->id],
            FreeShipping::valid()->pluck('product_id')->all()
        );
    }

    public function test_eligible_product_in_mixed_cart_makes_order_shipping_free(): void
    {
        $eligible = $this->product('Eligible', 1);
        $ordinary = $this->product('Ordinary', 2);
        FreeShipping::create(['product_id' => $eligible->id, 'expire_date' => '2026-12-08']);
        $this->cart($eligible, $ordinary);

        $response = $this->placeOrder(['shipping_charge' => 120]);
        $order = Order::firstOrFail();

        $this->assertSame('frontend.order.order_placed', $response->name());
        $this->assertSame(0, $order->shipping_cost);
        $this->assertSame(200, $order->total);
        Queue::assertPushed(OrderConfirmationJob::class);
    }

    public function test_expired_offer_with_stale_zero_shipping_requires_review(): void
    {
        $product = $this->product('Expired', 1);
        FreeShipping::create(['product_id' => $product->id, 'expire_date' => '2026-12-07']);
        $this->cart($product);

        $response = $this->placeOrder(['shipping_charge' => 0]);

        $this->assertTrue($response->isRedirect());
        $this->assertStringContainsString('Shipping eligibility changed', session('error'));
        $this->assertSame('Customer', session()->getOldInput('name'));
        $this->assertSame(0, Order::count());
    }

    public function test_normal_shipping_and_valid_free_delivery_coupon_are_preserved(): void
    {
        $product = $this->product('Ordinary', 1);
        $this->cart($product);
        $this->placeOrder(['shipping_charge' => 70, 'district' => 'Dhaka']);
        $this->assertSame(70, Order::firstOrFail()->shipping_cost);
        $this->assertSame(170, Order::firstOrFail()->total);

        Coupon::create([
            'coupon_type' => 'free_delivery',
            'coupon_title' => 'Free delivery',
            'coupon_code' => 'FREE',
            'coupon_limit' => '10',
            'minimum_purchase' => '100',
            'expire_date' => '2026-12-09',
            'status' => 1,
        ]);
        $this->cart($product);
        $this->placeOrder(['shipping_charge' => 0, 'coupon_code' => 'FREE']);
        $this->assertSame(0, Order::latest('id')->firstOrFail()->shipping_cost);
    }

    public function test_online_payment_uses_the_server_calculated_free_shipping_total(): void
    {
        $product = $this->product('Eligible', 1);
        FreeShipping::create(['product_id' => $product->id, 'expire_date' => null]);
        $this->cart($product);

        $result = Mockery::mock(PaymentResponse::class);
        Sslcommerz::shouldReceive('setOrder')->once()
            ->with(100, Mockery::type('string'), Mockery::type('string'))
            ->andReturnSelf();
        Sslcommerz::shouldReceive('setCustomer')->once()->andReturnSelf();
        Sslcommerz::shouldReceive('makePayment')->once()->andReturn($result);
        $result->shouldReceive('success')->once()->andReturn(true);
        $result->shouldReceive('gatewayPageURL')->once()->andReturn('https://payment.example');

        $response = $this->placeOrder([
            'payment_method' => 'sslcommerz',
            'shipping_charge' => 120,
            'grand_total' => 220,
        ]);

        $this->assertSame('https://payment.example', $response->getTargetUrl());
        $this->assertDatabaseHas('transactions', ['amount' => 100]);
        $this->assertSame(0, Order::firstOrFail()->shipping_cost);
    }

    public function test_free_shipping_admin_routes_require_settings_permissions(): void
    {
        $routes = app('router')->getRoutes();

        $this->assertContains('permission:settings.view', $routes->getByName('admin.free-shipping.index')->gatherMiddleware());
        foreach (['store', 'update', 'destroy'] as $action) {
            $this->assertContains('permission:settings.manage', $routes->getByName('admin.free-shipping.'.$action)->gatherMiddleware());
        }
    }

    public function test_admin_can_assign_update_and_remove_products_only_with_manage_permission(): void
    {
        $product = $this->product('Eligible', 1);
        $user = User::factory()->create();
        Permission::findOrCreate('settings.view', 'web');
        Permission::findOrCreate('settings.manage', 'web');
        $user->givePermissionTo('settings.view');

        $this->actingAs($user)->post(route('admin.free-shipping.store'), [
            'product_ids' => [$product->id],
            'validity_date' => '2026-12-08',
        ])->assertForbidden();

        $user->givePermissionTo('settings.manage');
        $this->actingAs($user)->post(route('admin.free-shipping.store'), [
            'product_ids' => [$product->id],
            'validity_date' => '2026-12-08',
        ])->assertSessionHasNoErrors();

        $assignment = FreeShipping::firstOrFail();
        $this->assertSame('2026-12-08', $assignment->expire_date->format('Y-m-d'));

        $this->actingAs($user)->post(route('admin.free-shipping.store'), [
            'product_ids' => [$product->id],
        ])->assertSessionHasErrors('product_ids.0');
        $this->assertSame(1, FreeShipping::count());

        $this->actingAs($user)->put(route('admin.free-shipping.update', $assignment), [
            'validity_date' => '2026-12-07',
        ])->assertSessionHasErrorsIn('freeShippingUpdate', 'validity_date');
        $this->assertSame('2026-12-08', $assignment->fresh()->expire_date->format('Y-m-d'));

        $this->actingAs($user)->from(route('admin.free-shipping.index'))
            ->put(route('admin.free-shipping.update', $assignment), [
                'assignment_id' => $assignment->id,
                'validity_date' => '2026-12-10',
            ])->assertRedirect(route('admin.free-shipping.index'))->assertSessionHasNoErrors();
        $this->assertSame('2026-12-10', $assignment->fresh()->expire_date->format('Y-m-d'));

        $this->actingAs($user)->put(route('admin.free-shipping.update', $assignment), [
            'validity_date' => '',
        ])->assertSessionHasNoErrors();
        $this->assertNull($assignment->fresh()->expire_date);

        $this->actingAs($user)->delete(route('admin.free-shipping.destroy', $assignment))
            ->assertSessionHasNoErrors();
        $this->assertSame(0, FreeShipping::count());
    }

    public function test_ajax_delete_requires_manage_permission_and_removes_the_assignment(): void
    {
        $product = $this->product('Eligible', 1);
        $assignment = FreeShipping::create(['product_id' => $product->id]);
        $user = User::factory()->create();
        Permission::findOrCreate('settings.view', 'web');
        Permission::findOrCreate('settings.manage', 'web');
        $user->givePermissionTo('settings.view');
        $url = route('admin.free-shipping.destroy', $assignment);

        $this->actingAs($user)->deleteJson($url)->assertForbidden();
        $this->assertDatabaseHas('free_shippings', ['id' => $assignment->id]);

        $user->givePermissionTo('settings.manage');
        $this->deleteJson($url)->assertOk()->assertJsonPath('message', 'Free shipping product removed successfully.');
        $this->assertDatabaseMissing('free_shippings', ['id' => $assignment->id]);
        $this->deleteJson($url)->assertNotFound();
    }

    public function test_product_assignment_filters_update_products_and_subcategories(): void
    {
        DB::table('categories')->insert([
            ['id' => 1, 'name' => 'First category', 'slug' => 'first', 'logo' => 'first.png'],
            ['id' => 2, 'name' => 'Second category', 'slug' => 'second', 'logo' => 'second.png'],
        ]);
        DB::table('subcategories')->insert([
            ['id' => 1, 'category_id' => 1, 'name' => 'First subcategory', 'slug' => 'first-sub'],
            ['id' => 2, 'category_id' => 1, 'name' => 'Second subcategory', 'slug' => 'second-sub'],
            ['id' => 3, 'category_id' => 2, 'name' => 'Other subcategory', 'slug' => 'other-sub'],
        ]);
        $first = $this->product('First product', 1);
        $first->update(['subcategory_id' => 1]);
        $second = $this->product('Second product', 2);
        $second->update(['subcategory_id' => 2]);
        $other = $this->product('Other product', 3);
        $other->update(['category_id' => 2, 'subcategory_id' => 3]);
        FreeShipping::create(['product_id' => $first->id]);

        $user = User::factory()->create();
        Permission::findOrCreate('settings.view', 'web');
        $user->givePermissionTo('settings.view');
        $url = route('admin.free-shipping.index');

        $all = $this->actingAs($user)->getJson($url);
        $all->assertOk()->assertJsonPath('count', 3)->assertJsonCount(0, 'subcategories');
        $this->assertStringContainsString('First product', $all->json('html'));
        $this->assertStringContainsString('Other product', $all->json('html'));
        $this->assertStringContainsString('disabled', $all->json('html'));

        $category = $this->getJson($url.'?category_id=1');
        $category->assertOk()->assertJsonPath('count', 2)->assertJsonCount(2, 'subcategories');
        $this->assertStringContainsString('Second product', $category->json('html'));
        $this->assertStringNotContainsString('Other product', $category->json('html'));

        $subcategory = $this->getJson($url.'?category_id=1&subcategory_id=1');
        $subcategory->assertOk()->assertJsonPath('count', 1);
        $this->assertStringContainsString('First product', $subcategory->json('html'));
        $this->assertStringNotContainsString('Second product', $subcategory->json('html'));

        $this->getJson($url.'?category_id=1&subcategory_id=3')->assertUnprocessable();
        $this->getJson($url.'?subcategory_id=1')->assertUnprocessable();
        $this->getJson($url)->assertOk()->assertJsonPath('count', 3);
    }

    private function product(string $name, int $sku): Product
    {
        return Product::create([
            'name' => $name,
            'description' => 'Description',
            'category_id' => 1,
            'sku' => $sku,
            'price' => 100,
            'stock' => 10,
            'slug' => strtolower($name),
            'status' => 'active',
        ]);
    }

    private function cart(Product ...$products): void
    {
        $cart = [];
        foreach ($products as $product) {
            $cart[$product->id.'_'] = ['product_id' => $product->id, 'variation_id' => null, 'qty' => 1];
        }
        Session::put('cart', $cart);
    }

    private function placeOrder(array $overrides = [])
    {
        $request = Request::create('/placeOrder', 'POST', array_merge([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'phone' => '01700000000',
            'address' => 'Address',
            'district' => 'Chattogram',
            'payment_method' => 'cod',
            'coupon_discount' => 0,
            'shipping_charge' => 0,
        ], $overrides));
        $request->setUserResolver(fn () => null);

        return app(OrderController::class)->placeOrder($request);
    }
}
