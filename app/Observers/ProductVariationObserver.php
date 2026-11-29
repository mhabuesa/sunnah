<?php

namespace App\Observers;

use App\Models\ProductVariation;

class ProductVariationObserver
{
    public function created(ProductVariation $productVariation): void
    {
        $this->forgetDashboardSummary();
    }

    public function updated(ProductVariation $productVariation): void
    {
        $this->forgetDashboardSummary();
    }

    public function deleted(ProductVariation $productVariation): void
    {
        $this->forgetDashboardSummary();
    }

    private function forgetDashboardSummary(): void
    {
        cache()->forget('admin.dashboard.overview.v1');
    }
}
