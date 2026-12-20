@props(['order', 'detailed' => false])

{{-- Suspicious-order flag (OrderRiskService). --}}
@if ($order->risk_level)
    @php
        $labels = \App\Services\OrderRiskService::LABELS;
        $reasons = collect($order->risk_flags ?? [])->map(fn ($f) => __($labels[$f] ?? $f))->implode(', ');
    @endphp
    <span class="badge {{ $order->risk_level === 'high' ? 'text-bg-danger' : 'text-bg-warning' }}"
        data-bs-toggle="tooltip" title="{{ $reasons }}">
        <i class="bi bi-exclamation-triangle"></i>
        {{ $order->risk_level === 'high' ? __('Check before shipping') : __('Suspicious') }}
    </span>
    @if ($detailed)
        <span class="small text-muted d-block mt-1">{{ $reasons }}</span>
    @endif
@endif
