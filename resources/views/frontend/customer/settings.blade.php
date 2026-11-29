@extends('frontend.layouts.app')

@section('title', 'Account Settings')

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
                                <h3>Security settings</h3>
                                <p>Change your account password. Your existing password is required to confirm the change.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('customer.settings.password') }}">
                            @csrf
                            @method('PUT')
                            <div class="mb-3">
                                <label class="form-label" for="current-password">Current password</label>
                                <input class="form-control" id="current-password" name="current_password"
                                    type="password" autocomplete="current-password" required>
                                @error('current_password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="new-password">New password</label>
                                <input class="form-control" id="new-password" name="password" type="password"
                                    minlength="8" autocomplete="new-password" required>
                                @error('password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-4">
                                <label class="form-label" for="confirm-password">Confirm new password</label>
                                <input class="form-control" id="confirm-password" name="password_confirmation"
                                    type="password" minlength="8" autocomplete="new-password" required>
                            </div>
                            <button class="btn btn-primary" type="submit">Update password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
