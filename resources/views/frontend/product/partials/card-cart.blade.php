<div class="product-cart-custom">
    @if (productStock($product->id) > 0)
        <button type="button"
            class="btn btn-primary btn-sm text-white w-100 border-primary rounded transition-3d-hover py-2 ajax-add-to-cart"
            data-product-id="{{ $product->id }}">
            <i class="ec ec-add-to-cart"></i> Add to Cart
        </button>
    @else
        <button type="button" disabled class="btn btn-primary btn-sm text-white w-100 rounded py-2"
            style="cursor: not-allowed; background-color: #6c757d; border-color: #6c757d;">
            Out of Stock
        </button>
    @endif
</div>
