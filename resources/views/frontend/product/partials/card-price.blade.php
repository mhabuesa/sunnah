@php
    $currentPrice = productPrice($product->id);
    $previousPrice = previousPrice($product->id);
@endphp

<div class="product-price-custom text-black d-flex align-items-center justify-content-between">
    @if ($currentPrice < $previousPrice)
        <del class="text-gray-100 font-size-14">৳ {{ $previousPrice }}</del>
    @endif
    <span class="text-gray-100 font-size-15 font-weight-bold">৳ {{ $currentPrice }}</span>
</div>
