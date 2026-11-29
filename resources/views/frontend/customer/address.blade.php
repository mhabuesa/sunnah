@extends('frontend.layouts.app')

@section('title', 'My Address')

@push('header_script')
    @include('frontend.customer.partials.panel-styles')
@endpush

@section('content')
    <div class="container py-5">
        <div class="row g-4">
            @include('frontend.customer.partials.sidebar')

            <div class="col-lg-9 col-md-8">
                <div class="customer-content">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <div>
                                <h3>Delivery address</h3>
                                <p>This address is saved for future orders. Existing orders keep their original shipping address.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('customer.address.update') }}">
                            @csrf
                            @method('PUT')
                            <div class="mb-3">
                                <label class="form-label" for="customer-address">Address</label>
                                <textarea class="form-control" id="customer-address" name="address" rows="4"
                                    maxlength="255">{{ old('address', $customer->address) }}</textarea>
                                @error('address')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <button class="btn btn-primary" type="submit">Save address</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
