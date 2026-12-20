@extends('layouts.app')

@section('header-title', __('Automated messages'))

@section('content')
    <div class="d-flex align-items-center flex-wrap gap-3 justify-content-between px-3">
        <h4>{{ __('Automated messages') }}</h4>
    </div>

    <div class="mt-4 col-lg-8">
        <div class="card rounded-12">
            <div class="card-body">
                <p class="text-muted">
                    {{ __('Messages the system sends you on its own: in the panel, as a push notification and on WhatsApp (when WhatsApp is connected by the admin).') }}
                </p>

                <form action="{{ route('shop.automation.update') }}" method="POST">
                    @csrf
                    @foreach ($types as $type => $info)
                        <div class="form-check form-switch py-2 border-bottom">
                            <input class="form-check-input" type="checkbox" role="switch" id="auto-{{ $type }}"
                                name="enabled[{{ $type }}]" value="1" @checked($shop->wantsAutomation($type))>
                            <label class="form-check-label ms-2" for="auto-{{ $type }}">
                                <span class="fw-semibold d-block">{{ __($info['label']) }}</span>
                                <span class="text-muted small">{{ __($info['note']) }}</span>
                            </label>
                        </div>
                    @endforeach

                    <button type="submit" class="btn btn-primary mt-3">{{ __('Save') }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection
