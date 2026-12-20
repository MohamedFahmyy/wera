@extends('layouts.app')

@section('header-title', __('Cash Deposit Details'))

@section('content')
    @php($user = $submission->driver?->user)
    <div class="d-flex align-items-center flex-wrap gap-3 justify-content-between px-3">
        <h4>{{ __('Cash Deposit') }} #{{ str_pad($submission->id, 6, '0', STR_PAD_LEFT) }}</h4>
        <a href="{{ route('admin.rider.cash-submission.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> {{ __('Back') }}
        </a>
    </div>

    <div class="container-fluid mt-3">
        <div class="row">
            <div class="col-lg-7">
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center py-3">
                        <h5 class="m-0">{{ __('Deposit Information') }}</h5>
                        @include('admin.rider.cash-submission.status', ['status' => $submission->status])
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless m-0">
                            <tr><th style="width: 40%">{{ __('Amount') }}</th><td class="fw-bold">{{ showCurrency($submission->amount) }}</td></tr>
                            <tr><th>{{ __('Bank') }}</th><td>{{ $submission->bank_name ?? '-' }}</td></tr>
                            <tr><th>{{ __('Transaction ID') }}</th><td><code>{{ $submission->transaction_id ?? '-' }}</code></td></tr>
                            <tr><th>{{ __('Submitted At') }}</th><td>{{ $submission->created_at->format('M d, Y h:i A') }}</td></tr>
                            @if ($submission->note)
                                <tr><th>{{ __('Rider Note') }}</th><td>{{ $submission->note }}</td></tr>
                            @endif
                            @if ($submission->reviewed_at)
                                <tr><th>{{ __('Reviewed') }}</th><td>{{ $submission->reviewed_at->format('M d, Y h:i A') }} @if ($submission->approvedBy) · {{ $submission->approvedBy->name }} @endif</td></tr>
                            @endif
                            @if ($submission->reason)
                                <tr><th>{{ $submission->status == 'denied' ? __('Rejection Reason') : __('Remark') }}</th><td>{{ $submission->reason }}</td></tr>
                            @endif
                        </table>
                    </div>
                </div>

                @if ($submission->status == 'pending')
                    @hasPermission('admin.rider.cash-submission.update')
                        <div class="card mb-3">
                            <div class="card-header py-3"><h5 class="m-0">{{ __('Verify Deposit') }}</h5></div>
                            <form action="{{ route('admin.rider.cash-submission.update', $submission->id) }}" method="POST" class="card-body">
                                @csrf
                                <p class="text-muted">{{ __('Check the receipt and transaction ID against your bank statement before approving. Approving takes this amount off the cash the rider is holding.') }}</p>
                                <div class="mb-3 d-flex gap-4">
                                    <label class="d-flex align-items-center gap-2">
                                        <input type="radio" name="status" value="approved" class="form-check-input m-0" {{ old('status', 'approved') == 'approved' ? 'checked' : '' }}>
                                        {{ __('Approve') }}
                                    </label>
                                    <label class="d-flex align-items-center gap-2">
                                        <input type="radio" name="status" value="denied" class="form-check-input m-0" {{ old('status') == 'denied' ? 'checked' : '' }}>
                                        {{ __('Reject') }}
                                    </label>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">{{ __('Reason') }} <small class="text-muted">({{ __('required when rejecting') }})</small></label>
                                    <textarea name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror"
                                        placeholder="{{ __('e.g. Transaction ID not found in the bank statement') }}">{{ old('reason') }}</textarea>
                                    @error('reason')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <button type="submit" class="btn btn-primary">{{ __('Submit') }}</button>
                            </form>
                        </div>
                    @endhasPermission
                @endif
            </div>

            <div class="col-lg-5">
                <div class="card mb-3">
                    <div class="card-header py-3"><h5 class="m-0">{{ __('Bank Receipt') }}</h5></div>
                    <div class="card-body text-center">
                        @if ($submission->receipt_url)
                            <a href="{{ $submission->receipt_url }}" target="_blank" title="{{ __('Open full size') }}">
                                <img src="{{ $submission->receipt_url }}" alt="{{ __('Bank Receipt') }}" class="img-fluid rounded border" style="max-height: 420px">
                            </a>
                        @else
                            <span class="text-muted">{{ __('No receipt attached') }}</span>
                        @endif
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header py-3"><h5 class="m-0"><i class="bi bi-person-circle"></i> {{ __('Rider') }}</h5></div>
                    <div class="card-body">
                        <div class="mb-1"><span class="fw-medium">{{ __('Name') }}:</span> {{ $user?->fullName ?? $user?->name }}</div>
                        <div class="mb-1"><span class="fw-medium">{{ __('Phone') }}:</span> {{ $user?->phone }}</div>
                        <div class="mb-1"><span class="fw-medium">{{ __('Cash In Hand') }}:</span> {{ showCurrency($submission->driver?->total_cash_collected ?? 0) }}</div>
                        <div class="mb-2"><span class="fw-medium">{{ __('Total Deposited') }}:</span> {{ showCurrency($submission->driver?->cash_send_admin ?? 0) }}</div>
                        @if ($user)
                            <a href="{{ route('admin.rider.show', $user->id) }}">{{ __('View rider') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
