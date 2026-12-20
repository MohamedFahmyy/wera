@extends('layouts.app')

@section('header-title', __('Add Grid Advertisement'))

@section('content')
    <div class="page-title">
        <div class="d-flex gap-2 align-items-center text-muted">
            <i class="bi bi-plus-circle"></i> {{ __('Add Grid Advertisement') }}
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <form action="{{ route('admin.grid-advertisement.store') }}" method="POST"
                enctype="multipart/form-data">
                @csrf
                @include('admin.grid-advertisements._form', [
                    'submitLabel' => __('Submit'),
                ])
            </form>
        </div>
    </div>
@endsection
