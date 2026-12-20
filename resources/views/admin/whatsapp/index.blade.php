@extends('layouts.app')

@section('header-title', __('WhatsApp Configuration'))
@section('header-subtitle', __('Send OTPs over WhatsApp'))

@section('content')
    @php
        $isOfficial = ($config?->mode ?? 'official') === 'official';
        $savedTemplates = $config?->templates ?? [];
        $hasKey = filled($config?->api_key);
    @endphp
    <div class="container-fluid my-4">
        <form action="{{ route('admin.whatsapp.update') }}" method="POST">
            @csrf
            @method('put')

            <div class="card shadow">
                <div class="card-header bg-custom py-2">
                    <h3 class="m-0">{{ __('WhatsApp') }}</h3>
                    <small class="text-muted">
                        {{ __('Used when Manage Verification delivers phone OTPs via WhatsApp.') }}
                        <a href="https://wasendpilot.com/api-docs" target="_blank" rel="noopener">{{ __('API docs') }}</a>
                    </small>
                </div>

                <div class="card-body">
                    <div class="row gy-3">
                        <div class="col-12">
                            <label class="form-label fw-medium">{{ __('Messaging type') }}</label>
                            <div class="d-flex flex-wrap gap-3">
                                <label class="border rounded p-3 flex-grow-1 cursor-pointer" style="min-width: 260px">
                                    <input type="radio" name="mode" value="official" class="form-check-input me-1 wa-mode"
                                        {{ $isOfficial ? 'checked' : '' }}>
                                    <span class="fw-semibold">{{ __('Official (approved templates)') }}</span>
                                    <span class="badge bg-success ms-1">{{ __('Recommended') }}</span>
                                    <div class="text-muted small mt-1">
                                        {{ __('Sends approved WhatsApp templates. Reliable delivery for OTPs.') }}
                                    </div>
                                </label>
                                <label class="border rounded p-3 flex-grow-1 cursor-pointer" style="min-width: 260px">
                                    <input type="radio" name="mode" value="unofficial" class="form-check-input me-1 wa-mode"
                                        {{ $isOfficial ? '' : 'checked' }}>
                                    <span class="fw-semibold">{{ __('Unofficial (plain text)') }}</span>
                                    <div class="text-muted small mt-1">
                                        {{ __('Sends plain text. Delivered only within 24 hours of the customer\'s last message.') }}
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <label class="form-label">{{ __('API Key') }}</label>
                            <input type="password" name="api_key" class="form-control" autocomplete="new-password"
                                placeholder="{{ $hasKey ? __('Saved. Enter a new key to replace it.') : __('Paste the API key from your provider dashboard') }}">
                            <small class="text-muted">{{ __('The dashboard shows the key only once. Leave blank to keep the saved key.') }}</small>
                            @error('api_key') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-lg-6">
                            <x-input type="text" name="instance_id" label="Instance ID" placeholder="54ea4bc1-f31b-45b0-a377-e200e03eab31"
                                :value="$config?->instance_id" />
                            <small class="text-muted">{{ __('The connected WhatsApp number\'s instance.') }}</small>
                        </div>
                    </div>

                    {{-- one card per group; two messages per row --}}
                    @foreach ($groups as $group)
                        <div class="border rounded-3 mt-4">
                            <div class="border-bottom p-2">
                                <div class="fw-bold fz-16">{{ __($group['label']) }}</div>
                                <small class="text-muted d-block">{{ __($group['note']) }}</small>
                                <small class="text-muted d-block wa-official-only {{ $isOfficial ? '' : 'd-none' }}">{{ __('Enter the names of the templates approved on your provider dashboard.') }}</small>
                            </div>
                            <div class="p-3">
                                <div class="row g-3">
                                    @foreach ($group['messages'] as $key => $meta)
                                        <div class="col-lg-6">
                                            <div class="border rounded-3 p-3 h-100">
                                                <div class="d-flex justify-content-between align-items-start gap-3">
                                                    <div>
                                                        <div class="fw-medium">{{ __($meta['label']) }}</div>
                                                        <small class="text-muted">{{ __($meta['note']) }}</small>
                                                    </div>
                                                    @if ($meta['toggle'])
                                                        <div class="form-check form-switch d-flex align-items-center gap-2 m-0 p-0 flex-shrink-0">
                                                            <input type="hidden" name="messages[{{ $key }}]" value="0">
                                                            <input class="form-check-input m-0" type="checkbox" role="switch" name="messages[{{ $key }}]" value="1"
                                                                id="wa_msg_{{ $key }}" {{ ($config?->messageEnabled($key) ?? true) ? 'checked' : '' }}>
                                                            <label class="form-check-label mb-0" for="wa_msg_{{ $key }}">{{ __('Send') }}</label>
                                                        </div>
                                                    @endif
                                                </div>

                                                <div class="wa-official-only mt-3 {{ $isOfficial ? '' : 'd-none' }}">
                                                    <x-input type="text" name="templates[{{ $key }}]" :label="__('Template name')"
                                                        placeholder="e.g. {{ $key }}" :value="$savedTemplates[$key] ?? ''" />
                                                    <small class="text-muted">{{ __('Variables') }}: {{ implode(', ', $meta['variables']) }}</small>
                                                    @error('templates.'.$key) <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="border rounded-3 mt-4">
                        <div class="border-bottom p-2 fw-bold fz-16">{{ __('Good to know') }}</div>
                        <ul class="mb-0 p-3 ps-4 text-muted small">
                            <li>{{ __('Numbers are sent as country code + number without "+" or the leading zero, using the Default Phone Code from Business Setup when a user has none.') }}</li>
                            <li>{{ __('Messages are queued; one number sends roughly one message every 30 seconds.') }}</li>
                            <li>{{ __('Switch phone OTP delivery to WhatsApp under Business Settings → Manage Verification.') }}</li>
                        </ul>
                    </div>
                </div>

                @if (session('wa_check'))
                    <div class="mx-3 mb-3 alert {{ session('wa_check')['ok'] ? 'alert-success' : 'alert-danger' }} mb-0" id="waCheckResult">
                        <strong>{{ __('Connection check') }}:</strong> {{ session('wa_check')['message'] }}
                    </div>
                @endif

                <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    @hasPermission('admin.whatsapp.update')
                        <button type="submit" class="btn btn-primary">{{ __('Save And Update') }}</button>
                    @endhasPermission
                    <div class="d-flex align-items-center gap-2">
                        @unless ($hasKey)
                            <small class="text-muted">{{ __('Save an API key first') }}</small>
                        @endunless
                        <button type="submit" class="btn btn-outline-secondary" form="waCheckForm" {{ $hasKey ? '' : 'disabled' }}>
                            {{ __('Check connection') }}
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <form id="waCheckForm" action="{{ route('admin.whatsapp.check') }}" method="POST" class="d-none">@csrf</form>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('waCheckResult')?.scrollIntoView({ block: 'center' });
        document.querySelectorAll('.wa-mode').forEach(function (radio) {
            radio.addEventListener('change', function () {
                const official = this.value === 'official';
                document.querySelectorAll('.wa-official-only').forEach(function (el) { el.classList.toggle('d-none', !official); });
            });
        });
    </script>
@endpush
