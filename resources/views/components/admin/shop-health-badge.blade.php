@props(['shop'])

{{-- Seller health flag from the weekly check (admin:seller-health). --}}
@if (! empty($shop->health['flags']))
    <span class="badge text-bg-danger d-inline-block mt-1" data-bs-toggle="tooltip"
        title="{{ __('Last 30 days') }}: {{ \App\Console\Commands\CheckSellerHealthCommand::describe($shop->health) }}">
        <i class="bi bi-graph-down-arrow"></i> {{ __('Needs attention') }}
    </span>
@endif
