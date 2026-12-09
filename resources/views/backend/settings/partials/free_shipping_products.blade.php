@forelse ($products as $product)
    <div class="border rounded px-2 py-1 my-2 bg-white product-option">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="product_ids[]" id="product-{{ $product->id }}"
                value="{{ $product->id }}" @checked(in_array($product->id, old('product_ids', [])))
                @disabled(in_array($product->id, $assignedProductIds))>
            <label class="form-check-label mb-0 w-100" for="product-{{ $product->id }}">
                {{ $product->name }}
                @if (in_array($product->id, $assignedProductIds))
                    <small class="text-muted assigned-label">(assigned)</small>
                @endif
            </label>
        </div>
    </div>
@empty
    <div class="text-center text-muted py-3">No active products found.</div>
@endforelse
