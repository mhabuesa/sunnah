@extends('backend.layouts.app')

@section('title', 'No Admin Access')

@section('content')
    <div class="content">
        <div class="block block-rounded">
            <div class="block-content text-center py-5">
                <i class="fa fa-lock fs-1 text-warning mb-3"></i>
                <h1 class="h3">No admin access assigned</h1>
                <p class="text-muted mb-0">Ask a Super Admin to assign a role with the permissions you need.</p>
            </div>
        </div>
    </div>
@endsection
