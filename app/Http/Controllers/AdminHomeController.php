<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminHomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $destinations = [
            ['dashboard.view', 'admin.dashboard', []],
            ['orders.view', 'admin.orders.list', ['all']],
            ['products.view', 'admin.product.index', []],
            ['customers.view', 'admin.customer.index', []],
            ['users.view', 'admin.user.index', []],
            ['transactions.view', 'admin.transactions', []],
            ['pos.access', 'admin.pos.index', []],
            ['sunnah.view', 'admin.sunnah.products.index', []],
            ['categories.view', 'admin.category.index', []],
            ['subcategories.view', 'admin.subcategory.index', []],
            ['brands.view', 'admin.brand.index', []],
            ['attributes.view', 'admin.attribute.index', []],
            ['offers.view', 'admin.offer.index', []],
            ['coupons.view', 'admin.coupon.index', []],
            ['special-deals.view', 'admin.specialDeal.index', []],
            ['featured-products.view', 'admin.featuredProduct.index', []],
            ['campaigns.view', 'admin.campaign.index', []],
            ['sms.view', 'admin.sms.index', []],
            ['banners.view', 'admin.banner.index', []],
            ['blogs.view', 'admin.blog.index', []],
            ['charity.view', 'admin.charity.content', []],
            ['pages.view', 'admin.pages.footer.index', []],
            ['settings.view', 'admin.settings.business', []],
            ['roles.view', 'admin.roles.index', []],
            ['roles.manage', 'admin.roles.index', []],
            ['roles.assign', 'admin.roles.index', []],
        ];

        foreach ($destinations as [$permission, $route, $parameters]) {
            if ($request->user()->can($permission)) {
                return redirect()->route($route, $parameters);
            }
        }

        return response()->view('backend.no_access', status: 403);
    }
}
