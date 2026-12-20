@extends('layouts.app')

@section('header-title', __('Verification OTP Settings'))

@section('content')
    <div class="page-title">
        <div class="d-flex gap-2 align-items-center">
            <i class="fa-solid fa-unlock"></i> {{ __('Verification OTP Settings') }}
        </div>
    </div>

    <div class="row">
        <div class="col-xl-9">
            <form action="{{ route('admin.verification.update') }}" method="POST">
                @csrf

                {{-- ######## Basic Information ########## --}}
                <div class="card mt-4">
                    <div class="card-body">

                        <div class="border mt-3 rounded-3">

                            <div class="d-flex align-items-center gap-2 border-bottom p-2">
                                <i class="bi bi-briefcase-fill"></i>
                                <h5 class="mb-0">{{ __('Verification') }}</h5>
                            </div>

                            <div class="p-3">
                                <div class="row gy-3">
                                    <div class="col-lg-6">
                                        <div class="border rounded p-2 d-flex align-items-center justify-content-between gap-2 flex-wrap flex-grow-1">
                                            <label class="form-label m-0 fw-medium" for="otpVerify">
                                                {{ __('Customer Registration OTP Verify') }}
                                            </label>
                                            <label class="switch mb-0">
                                                <input id="otpVerify" type="checkbox"
                                                    {{ $verifyManage?->register_otp ? 'checked' : '' }} name="register_otp">
                                                <span class="slider round"></span>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="col-lg-6">
                                        <div class="border rounded p-2 d-flex align-items-center justify-content-between gap-2 flex-wrap flex-grow-1">
                                            <label class="form-label m-0 fw-medium" for="verifyAccount">
                                                {{ __('Must Verify Account on Order Placement') }}
                                            </label>
                                            <label class="switch mb-0">
                                                <input id="verifyAccount" type="checkbox"
                                                    {{ $verifyManage?->order_place_account_verify ? 'checked' : '' }} name="order_place_account_verify">
                                                <span class="slider round"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="row gy-3 mt-3">
                                    <div class="col-lg-6">
                                        @php
                                            $otpType = $verifyManage?->register_otp_type ?? $verifyManage?->forgot_otp_type ?? 'phone';
                                        @endphp
                                        <label class="form-label fw-medium">
                                            {{ __('OTP Send Method') }}
                                            <small class="text-muted fw-normal">({{ __('registration, account verification and forgot password') }})</small>
                                        </label>
                                        <div class="d-flex flex-wrap align-items-center gap-5 border rounded fw-medium"
                                            style="padding: 10px;">
                                            <div class="flex-grow-1 d-flex align-items-center gap-1">
                                                <input type="radio" name="otp_type" value="phone"
                                                    class="form-check-input m-0" id="otpTypePhone"
                                                    {{ $otpType == 'phone' ? 'checked' : '' }}>
                                                <label for="otpTypePhone" class="m-0 cursor-pointer">
                                                    {{ __('Phone') }}
                                                </label>
                                            </div>

                                            <div class="flex-grow-1 d-flex align-items-center gap-1">
                                                <input type="radio" name="otp_type" value="email"
                                                    class="form-check-input m-0" id="otpTypeEmail"
                                                    {{ $otpType == 'email' ? 'checked' : '' }}>
                                                <label for="otpTypeEmail" class="m-0 cursor-pointer">
                                                    {{ __('Email') }}
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @php
                            $phoneOtpSelected = $otpType == 'phone';
                            $phoneOtpChannel = $verifyManage?->phone_otp_channel ?? 'sms';
                        @endphp
                        <div class="border mt-4 rounded-3 {{ $phoneOtpSelected ? '' : 'd-none' }}" id="phoneOtpChannelBox">
                            <div class="border-bottom p-2 fw-bold fz-16">
                                {{ __('Phone OTP Delivery') }}
                            </div>
                            <div class="p-3">
                                <p class="text-muted mb-2">{{ __('How the code reaches the phone when the OTP Send Method is Phone.') }}</p>
                                <div class="d-flex flex-wrap align-items-center gap-5 border rounded fw-medium" style="padding: 10px;">
                                    <div class="flex-grow-1 d-flex align-items-center gap-1">
                                        <input type="radio" name="phone_otp_channel" value="sms" class="form-check-input m-0"
                                            id="phoneOtpSms" {{ $phoneOtpChannel == 'sms' ? 'checked' : '' }}>
                                        <label for="phoneOtpSms" class="m-0 cursor-pointer">
                                            {{ __('SMS') }} <small class="text-muted">({{ __('SMS Gateway') }})</small>
                                        </label>
                                    </div>
                                    <div class="flex-grow-1 d-flex align-items-center gap-1">
                                        <input type="radio" name="phone_otp_channel" value="whatsapp" class="form-check-input m-0"
                                            id="phoneOtpWhatsapp" {{ $phoneOtpChannel == 'whatsapp' ? 'checked' : '' }}>
                                        <label for="phoneOtpWhatsapp" class="m-0 cursor-pointer">
                                            {{ __('WhatsApp') }}
                                            @hasPermission('admin.whatsapp.index')
                                                <small><a href="{{ route('admin.whatsapp.index') }}">({{ __('configure') }})</a></small>
                                            @endhasPermission
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="border mt-4 rounded-3">
                            <div class="border-bottom p-2 fw-bold fz-16">
                                {{ __('Phone Number Validation') }}
                            </div>

                            <div class="p-3">

                                <div class="border rounded p-2 d-flex align-items-center justify-content-between gap-2 flex-wrap"
                                    style="max-width: 400px">
                                    <label class="form-label m-0 fw-medium" for="toggle">
                                        {{ __('Registration Phone Required') }}
                                    </label>
                                    <label class="switch mb-0" data-bs-toggle="tooltip" data-bs-placement="left"
                                        data-bs-title="Optional/Required">
                                        <input id="toggle" type="checkbox"
                                            {{ $verifyManage?->phone_required ? 'checked' : '' }} name="phone_required">
                                        <span class="slider round"></span>
                                    </label>
                                </div>

                                <div class="row gy-3 mt-3">
                                    <div class="col-md-6">
                                        <x-input type="text" name="phone_min_length"
                                            label="Minimum Length (without Country Code)" :value="$verifyManage?->phone_min_length ?? 9"
                                            onlyNumber="true" />
                                    </div>

                                    <div class="col-md-6">
                                        <x-input type="text" name="phone_max_length"
                                            label="Maximum Length (without Country Code)" :value="$verifyManage?->phone_max_length ?? 14"
                                            onlyNumber="true" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        @hasPermission('admin.verification.update')
                            <div class="d-flex justify-content-end mt-4">
                                <button type="submit" class="btn btn-primary py-2.5 px-3">
                                    {{ __('Save And Update') }}
                                </button>
                            </div>
                        @endhasPermission

                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Show the delivery choice only while the OTP Send Method is Phone.
        (function () {
            const box = document.getElementById('phoneOtpChannelBox');
            const radios = document.querySelectorAll('input[name="otp_type"]');
            const refresh = function () {
                const phone = document.querySelector('input[name="otp_type"]:checked')?.value === 'phone';
                box.classList.toggle('d-none', !phone);
            };
            radios.forEach(r => r.addEventListener('change', refresh));
        })();
    </script>
@endpush
