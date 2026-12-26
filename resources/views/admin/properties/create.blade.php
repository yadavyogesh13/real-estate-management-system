@extends('admin.layouts.app')

@section('title', 'Add Property')
@section('page-heading', 'Add New Property')

@section('content')

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Add New Property</h4>
        <p class="text-muted mb-0">
            Enter the property information, pricing, amenities and images.
        </p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please correct the following errors:</strong>

            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $property = null;
    @endphp

    <form method="POST" action="{{ route('admin.properties.store') }}" enctype="multipart/form-data">
        @csrf

        @include('admin.properties.partials.form')

    </form>

@endsection