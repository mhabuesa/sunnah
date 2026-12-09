@extends('backend.layouts.app')

@section('title', 'Free Shipping')

@push('style')
    <link rel="stylesheet" href="{{ asset('assets/js/plugins/select2/css/select2.min.css') }}">
    <style>
        .free-shipping-products {
            max-height: 360px;
            overflow-y: auto;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="row">
            @can('settings.manage')
                <div class="col-lg-4">
                    <div class="block block-rounded">
                        <div class="block-header block-header-default">
                            <h3 class="block-title">Product Assignment</h3>
                        </div>
                        <div class="block-content block-content-full">
                            <form action="{{ route('admin.free-shipping.store') }}" method="POST" id="product-assignment-form">
                                @csrf
                                <h2 class="h4 text-center mb-4">Free Shipping</h2>
                                <div class="mb-3">
                                    <label class="form-label" for="validity-date">Validity Date</label>
                                    <input type="date" name="validity_date" id="validity-date" class="form-control"
                                        min="{{ today()->toDateString() }}" value="{{ old('assignment_id') ? '' : old('validity_date') }}">
                                    <small class="text-muted">Leave blank for unlimited validity. The selected date is included.</small>
                                    @error('validity_date')
                                        <div class="text-danger fs-sm">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="filter-category">Select Category</label>
                                    <select class="form-select w-100" id="filter-category">
                                        <option value="">Select Category</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="filter-subcategory">Select Subcategory</label>
                                    <select class="form-select w-100" id="filter-subcategory">
                                        <option value="">Select Subcategory</option>
                                        @foreach ($subcategories as $subcategory)
                                            <option value="{{ $subcategory->id }}" @selected(($filters['subcategory_id'] ?? '') == $subcategory->id)>
                                                {{ $subcategory->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label mb-0" for="product-search">Select Products</label>
                                        <small class="text-muted" id="product-count">{{ $products->count() }} products</small>
                                    </div>
                                    <input type="search" class="form-control mb-2" id="product-search" placeholder="Search products">
                                    <div class="free-shipping-products border rounded p-2 bg-light" id="product-list" aria-live="polite">
                                        @include('backend.settings.partials.free_shipping_products')
                                    </div>
                                    @error('product_ids')
                                        <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                    @enderror
                                    @error('product_ids.*')
                                        <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="d-flex justify-content-between">
                                    <button type="button" class="btn btn-info mt-3" id="reset-filters">
                                        <i class="fas fa-rotate-left"></i> Reset
                                    </button>
                                    <button class="btn btn-primary mt-3" type="submit" id="save-products">Save Products</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endcan

            <div class="@can('settings.manage') col-lg-8 @else col-12 @endcan">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Assigned Product List</h3>
                    </div>
                    <div class="block-content block-content-full">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-vcenter">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Validity</th>
                                        @can('settings.manage')
                                            <th>Action</th>
                                        @endcan
                                    </tr>
                                </thead>
                                <tbody id="assigned-products">
                                    @foreach ($assignments as $assignment)
                                        <tr class="assigned-product">
                                            <td>{{ $assignment->product?->name ?? 'Deleted product' }}</td>
                                            <td>
                                                @if ($assignment->expire_date)
                                                    {{ $assignment->expire_date->format('d-m-Y') }}
                                                    @if ($assignment->expire_date->lt(today()))
                                                        <span class="badge bg-warning text-dark">Expired</span>
                                                    @endif
                                                @else
                                                    Unlimited
                                                @endif
                                            </td>
                                            @can('settings.manage')
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-sm edit-free-shipping"
                                                        data-assignment-id="{{ $assignment->id }}"
                                                        data-product-name="{{ $assignment->product?->name ?? 'Deleted product' }}"
                                                        data-validity="{{ $assignment->expire_date?->format('Y-m-d') }}"
                                                        data-update-url="{{ route('admin.free-shipping.update', $assignment) }}"
                                                        aria-label="Edit {{ $assignment->product?->name ?? 'product' }}">
                                                        <i class="fa fa-pencil text-secondary fa-xl"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm delete-free-shipping"
                                                        data-product-id="{{ $assignment->product_id }}"
                                                        data-delete-url="{{ route('admin.free-shipping.destroy', $assignment) }}"
                                                        aria-label="Remove {{ $assignment->product?->name ?? 'product' }}">
                                                        <i class="fa fa-trash text-danger fa-xl"></i>
                                                    </button>
                                                </td>
                                            @endcan
                                        </tr>
                                    @endforeach
                                    <tr id="no-assigned-products" @class(['d-none' => $assignments->isNotEmpty()])>
                                        <td class="text-center text-muted" colspan="@can('settings.manage') 3 @else 2 @endcan">No products assigned yet.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @can('settings.manage')
        <div class="modal fade" id="editFreeShippingModal" tabindex="-1" aria-labelledby="edit-free-shipping-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" id="edit-free-shipping-form">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="assignment_id" id="edit-assignment-id">
                        <div class="modal-header">
                            <h5 class="modal-title" id="edit-free-shipping-title">Edit Free Shipping Product Validity</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label d-block">Product</label>
                                <div class="form-control bg-light fw-semibold" id="edit-product-name"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="edit-validity">Validity Date</label>
                                <input type="date" name="validity_date" id="edit-validity" class="form-control"
                                    min="{{ today()->toDateString() }}">
                                <small class="text-muted">Leave blank for unlimited validity. The selected date is included.</small>
                                @error('validity_date', 'freeShippingUpdate')
                                    <div class="text-danger fs-sm" id="edit-validity-error">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('footer_scripts')
    <script src="{{ asset('assets/js/plugins/select2/js/select2.full.min.js') }}"></script>
    <script>
        $(function () {
            const category = $('#filter-category');
            const subcategory = $('#filter-subcategory');
            const productList = $('#product-list');
            const deletedProducts = new Set();
            let pendingRequest;

            category.add(subcategory).select2({ width: '100%' });

            function applySearch() {
                const search = $('#product-search').val().trim().toLowerCase();
                productList.find('.product-option').each(function () {
                    $(this).toggleClass('d-none', !$(this).text().toLowerCase().includes(search));
                });
            }

            function enableDeletedProduct(id) {
                const checkbox = document.getElementById('product-' + id);
                if (checkbox) {
                    $(checkbox).prop('disabled', false).closest('.product-option').find('.assigned-label').remove();
                }
            }

            function loadProducts(updateSubcategories) {
                if (pendingRequest) pendingRequest.abort();
                $('#save-products').prop('disabled', true);
                productList.html('<div class="text-center text-muted py-3">Loading products...</div>');
                $('#product-count').text('');

                pendingRequest = $.ajax({
                    url: @json(route('admin.free-shipping.index')),
                    dataType: 'json',
                    data: { category_id: category.val(), subcategory_id: subcategory.val() },
                    success: function (response) {
                        if (updateSubcategories) {
                            subcategory.empty().append(new Option('Select Subcategory', ''));
                            response.subcategories.forEach(function (item) {
                                subcategory.append(new Option(item.name, item.id));
                            });
                            subcategory.prop('disabled', false).trigger('change.select2');
                        }
                        productList.html(response.html);
                        deletedProducts.forEach(enableDeletedProduct);
                        $('#product-count').text(response.count + ' products');
                        applySearch();
                        $('#save-products').prop('disabled', false);
                    },
                    error: function (xhr, status) {
                        if (status === 'abort') return;
                        if (updateSubcategories) subcategory.prop('disabled', false).trigger('change.select2');
                        productList.empty().append($('<div class="text-center text-danger py-3">').text('Failed to load products. Change the filter or reset to retry.'));
                    }
                });
            }

            category.on('change', function () {
                subcategory.empty().append(new Option('Select Subcategory', '')).prop('disabled', true).trigger('change.select2');
                loadProducts(true);
            });

            subcategory.on('change', function () {
                loadProducts(false);
            });

            $('#reset-filters').on('click', function () {
                category.val('').trigger('change.select2');
                subcategory.empty().append(new Option('Select Subcategory', '')).prop('disabled', true).trigger('change.select2');
                $('#product-search').val('');
                loadProducts(true);
            });

            $('#product-search').on('input', applySearch);

            $('.edit-free-shipping').on('click', function () {
                const button = $(this);
                $('#edit-free-shipping-form').attr('action', button.attr('data-update-url'));
                $('#edit-assignment-id').val(button.attr('data-assignment-id'));
                $('#edit-product-name').text(button.attr('data-product-name'));
                $('#edit-validity').val(button.attr('data-validity'));
                $('#edit-validity-error').hide();
                $('#editFreeShippingModal').modal('show');
            });

            $('.delete-free-shipping').on('click', function () {
                const button = $(this);
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'This product will be removed from free shipping.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, remove it!'
                }).then(function (result) {
                    if (!result.isConfirmed) return;

                    button.prop('disabled', true);
                    $.ajax({
                        url: button.attr('data-delete-url'),
                        type: 'DELETE',
                        dataType: 'json',
                        success: function (response) {
                            button.closest('tr').remove();
                            if (!$('#assigned-products .assigned-product').length) {
                                $('#no-assigned-products').removeClass('d-none');
                            }
                            const productId = button.attr('data-product-id');
                            deletedProducts.add(productId);
                            enableDeletedProduct(productId);
                            showToast(response.message, 'success');
                        },
                        error: function () {
                            button.prop('disabled', false);
                            showToast('Could not remove the product. Please try again.', 'error');
                        }
                    });
                });
            });

            @if ($errors->freeShippingUpdate->has('validity_date') && old('assignment_id'))
                const failedAssignmentId = @json(old('assignment_id'));
                const failedButton = $('.edit-free-shipping').filter(function () {
                    return $(this).attr('data-assignment-id') === String(failedAssignmentId);
                });
                if (failedButton.length) {
                    failedButton.trigger('click');
                    $('#edit-validity').val(@json(old('validity_date')));
                    $('#edit-validity-error').show();
                } else {
                    showToast('Unable to update validity. The assigned product may no longer exist.', 'error');
                }
            @endif
        });
    </script>
@endpush
