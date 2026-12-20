@extends('layouts.app')

@section('header-title', __('Edit Grid Advertisement'))

@section('content')
    <div class="page-title">
        <div class="d-flex gap-2 align-items-center text-muted">
            <i class="bi bi-pencil-square"></i> {{ __('Edit Grid Advertisement') }}
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <form action="{{ route('admin.grid-advertisement.update', $ad) }}" method="POST"
                enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin.grid-advertisements._form', [
                    'submitLabel' => __('Update'),
                ])
            </form>
        </div>
    </div>
@endsection
