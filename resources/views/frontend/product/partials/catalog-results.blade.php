<p class="text-muted mb-2" role="status">{{ $products->total() }} products found</p>
<ul class="row list-unstyled products-group no-gutters">
    @forelse ($products as $product)
        <li class="col-6 col-md-4 col-lg-3 product-item remove-divider mt-2">
            <div class="product-item__outer h-100 m-1">
                <div class="product-item__inner p-2 p-md-3 border rounded bg-light h-100">
                    <div class="product-card-custom">
                        <div class="product-image-box rounded">
                            <a href="{{ route('product', $product->slug) }}">
                                <img class="img-fluid" src="{{ asset($product->image) }}"
                                    alt="{{ $product->name }}" loading="lazy">
                            </a>
                        </div>
                        <h5 class="product-title-custom">
                            <a href="{{ route('product', $product->slug) }}" class="text-primary font-weight-bold">
                                {{ $product->name }}
                            </a>
                        </h5>
                        @include('frontend.product.partials.card-details')
                    </div>
                </div>
            </div>
        </li>
    @empty
        <li class="col-12 text-center py-5">
            <img src="{{ asset('frontend/assets/images/emptyBox.png') }}" alt="" class="img-fluid mb-4"
                style="opacity: .6; max-height: 180px;">
            <h2 class="h4">No products found</h2>
            <p class="text-muted">Try changing or resetting your filters.</p>
        </li>
    @endforelse
</ul>
@if ($products->hasPages())
    <nav class="custom-pagination" aria-label="Product pages">{{ $products->links() }}</nav>
@endif
