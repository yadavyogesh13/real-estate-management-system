@extends('admin.layouts.app')

@section('title', 'Edit Property')
@section('page-heading', 'Edit Property')

@section('content')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

        <div>
            <h4 class="fw-bold mb-1">Edit Property</h4>

            <p class="text-muted mb-0">
                {{ $property->property_code }} |
                {{ $property->title }}
            </p>
        </div>

        <a href="{{ route('admin.properties.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>
            Back to Properties
        </a>

    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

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

    <form method="POST" action="{{ route('admin.properties.update', $property) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        @include('admin.properties.partials.form')

    </form>

    {{-- Current property status --}}
    <div class="card content-card mt-4">

        <div class="card-body">

            <h6 class="fw-bold mb-3">Property Publication Status</h6>

            <form method="POST" action="{{ route('admin.properties.status', $property) }}" class="row align-items-end g-3">
                @csrf
                @method('PATCH')

                <div class="col-md-6">

                    <label class="form-label">Current / New Status</label>

                    <select name="status" class="form-select" required>
                        @foreach(['draft', 'published', 'sold', 'rented', 'inactive'] as $status)
                            <option value="{{ $status }}" @selected($property->status === $status)>
                                {{ ucfirst(str_replace('_', ' ', $status)) }}
                            </option>
                        @endforeach
                    </select>

                </div>

                <div class="col-md-3">
                    <button class="btn btn-outline-primary w-100">
                        Update Status
                    </button>
                </div>

            </form>

        </div>

    </div>

@endsection