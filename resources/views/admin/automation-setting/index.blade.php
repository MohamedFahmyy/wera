@extends('layouts.app')

@section('title', __('Automations'))

@section('content')
    <div class="page-title">
        <div class="d-flex gap-2 align-items-center">
            <i class="bi bi-robot"></i> {{ __('Automations') }}
        </div>
    </div>

    <form action="{{ route('admin.automation-setting.update') }}" method="POST">
        @csrf

        @foreach ($groups as $group => $types)
            <div class="card mt-4">
                <div class="card-header d-flex align-items-center gap-2 border-bottom py-3">
                    <i class="bi {{ ['customer' => 'bi-people', 'seller' => 'bi-shop', 'rider' => 'bi-bicycle', 'admin' => 'bi-shield-check'][$group] ?? 'bi-bell' }}"></i>
                    <h5 class="mb-0">{{ ['customer' => __('Customer messages'), 'seller' => __('Seller messages'), 'rider' => __('Rider messages'), 'admin' => __('Admin tools')][$group] ?? ucfirst($group) }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        @foreach ($types as $type => $info)
                            <div class="col-lg-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <label class="form-label fw-semibold mb-0" for="auto-{{ $type }}">{{ __($info['label']) }}</label>
                                        <label class="switch mb-0">
                                            <input type="checkbox" id="auto-{{ $type }}" name="enabled[{{ $type }}]" value="1"
                                                @checked(\App\Support\Automations::enabled($type))>
                                            <span class="slider round"></span>
                                        </label>
                                    </div>
                                    <p class="text-muted small mb-0">{{ __($info['note']) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @php($groupValues = collect($values)->where('group', $group))
                    @php($groupTexts = collect($texts)->where('group', $group))
                    @if ($groupTexts->isNotEmpty())
                        <div class="row g-4 mt-1">
                            @foreach ($groupTexts as $key => $spec)
                                <div class="col-lg-4">
                                    <label class="form-label fw-semibold" for="text-{{ $key }}">{{ __($spec['label']) }}</label>
                                    <input type="text" class="form-control" id="text-{{ $key }}" name="texts[{{ $key }}]" maxlength="60"
                                        value="{{ old('texts.'.$key, \App\Support\Automations::text($key)) }}">
                                    <p class="text-muted small mb-0 mt-1">{{ __($spec['note']) }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if ($groupValues->isNotEmpty())
                    <h6 class="fw-semibold mt-4 mb-3">{{ __('Limits') }}</h6>

                    <div class="row g-4">
                        @foreach ($groupValues as $key => $spec)
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold" for="value-{{ $key }}">{{ __($spec['label']) }}</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="value-{{ $key }}" name="values[{{ $key }}]"
                                        min="{{ $spec['min'] }}" max="{{ $spec['max'] }}"
                                        value="{{ old('values.'.$key, \App\Support\Automations::value($key)) }}">
                                    <span class="input-group-text">
                                        {{ $spec['suffix'] === 'currency' ? (generaleSetting('setting')?->currency ?? '$') : __($spec['suffix']) }}
                                    </span>
                                </div>
                                <p class="text-muted small mb-0 mt-1">{{ __($spec['note']) }}</p>
                                @error('values.'.$key)
                                    <p class="text-danger small mb-0">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
        @endforeach

        <p class="text-muted small mt-3 mb-0">
            {{ __('Turning a message off here stops it on every channel (panel, push, WhatsApp). WhatsApp also has its own per-message switches in WhatsApp settings, and sellers can turn seller messages off for their own shop.') }}
        </p>

        <div class="d-flex justify-content-end mt-3">
            <button type="submit" class="btn btn-primary py-2 px-5">{{ __('Save') }}</button>
        </div>
    </form>
@endsection
