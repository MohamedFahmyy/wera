@extends('layouts.app')

@section('header-title', __('Rider Cash Deposits'))

@section('content')
    <div class="d-flex align-items-center flex-wrap gap-3 justify-content-between px-3">
        <h4>{{ __('Rider Cash Deposits') }}</h4>
        @if ($pendingCount)
            <span class="badge badgePending fz-14">{{ $pendingCount }} {{ __('waiting for verification') }}</span>
        @endif
    </div>

    <div class="container-fluid mt-3">
        <div class="mb-3 card">
            <div class="card-header d-flex align-items-center flex-wrap justify-content-between gap-2 py-3">
                <h5 class="card-title m-0">{{ __('Deposits') }}</h5>

                <form action="{{ route('admin.rider.cash-submission.index') }}" method="GET"
                    class="d-flex align-items-center flex-wrap gap-2">
                    <input type="hidden" name="status" value="{{ request('status') }}">
                    <div class="input-group" style="max-width: 300px">
                        <input type="text" name="search" class="form-control"
                            placeholder="{{ __('Rider, bank or transaction ID') }}" value="{{ request('search') }}">
                        <button type="submit" class="input-group-text btn btn-primary"><i class="fa fa-search"></i></button>
                    </div>
                    <div class="btn-group">
                        @foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'denied' => 'Rejected'] as $value => $label)
                            <a href="{{ route('admin.rider.cash-submission.index', array_filter(['status' => $value, 'search' => request('search')])) }}"
                                class="btn btn-sm {{ request('status', '') === $value ? 'btn-primary' : 'btn-outline-primary' }}">
                                {{ __($label) }}
                            </a>
                        @endforeach
                    </div>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-responsive-md">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Deposit') }}</th>
                                <th>{{ __('Rider') }}</th>
                                <th>{{ __('Bank') }}</th>
                                <th>{{ __('Transaction ID') }}</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Submitted') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-center">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($submissions as $submission)
                                <tr>
                                    <td>#{{ str_pad($submission->id, 6, '0', STR_PAD_LEFT) }}</td>
                                    <td>
                                        {{ $submission->driver?->user?->fullName ?? $submission->driver?->user?->name }}<br>
                                        <small class="text-muted">{{ $submission->driver?->user?->phone }}</small>
                                    </td>
                                    <td>{{ $submission->bank_name ?? '-' }}</td>
                                    <td>{{ $submission->transaction_id ?? '-' }}</td>
                                    <td>{{ showCurrency($submission->amount) }}</td>
                                    <td>
                                        {{ $submission->created_at->format('M d, Y') }}<br>
                                        <small>{{ $submission->created_at->diffForHumans() }}</small>
                                    </td>
                                    <td>@include('admin.rider.cash-submission.status', ['status' => $submission->status])</td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.rider.cash-submission.show', $submission->id) }}"
                                            class="btn btn-sm btn-outline-primary circleIcon" title="{{ __('View') }}">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center" colspan="100%">{{ __('No Data Found') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="my-3">{{ $submissions->links() }}</div>
    </div>
@endsection
