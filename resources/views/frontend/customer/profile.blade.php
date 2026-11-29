@extends('frontend.layouts.app')

@section('title', 'My Profile')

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
                                <h3>Profile</h3>
                                <p>Update your name and email address. Your phone number cannot be changed here.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('customer.profile.update') }}">
                            @csrf
                            @method('PUT')
                            <div class="mb-3">
                                <label class="form-label" for="customer-name">Name</label>
                                <input class="form-control" id="customer-name" name="name" required
                                    maxlength="255" value="{{ old('name', $customer->name) }}">
                                @error('name')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="customer-email">Email</label>
                                <input class="form-control" id="customer-email" name="email" type="email"
                                    maxlength="255" value="{{ old('email', $customer->email) }}">
                                @error('email')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label class="form-label" for="customer-phone">Phone number</label>
                                <input class="form-control" id="customer-phone" value="{{ $customer->phone }}" readonly>
                                <div class="form-text">Phone changes require assistance from customer support.</div>
                            </div>

                            <button class="btn btn-primary" type="submit">Save profile</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
