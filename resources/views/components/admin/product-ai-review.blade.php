@props(['product', 'detailed' => false])

{{-- AI pre-check before approval (ProductAiReviewer). Advice only. --}}
@php
    $review = $product->ai_review;
@endphp
@if (! empty($review['verdict']) && ! $product->is_approve)
    @php
        $style = ['ok' => 'text-bg-success', 'check' => 'text-bg-warning', 'reject_suggested' => 'text-bg-danger'][$review['verdict']] ?? 'text-bg-secondary';
        $label = ['ok' => __('AI: looks fine'), 'check' => __('AI: check this'), 'reject_suggested' => __('AI: reject suggested')][$review['verdict']] ?? $review['verdict'];
        $issues = implode(' · ', $review['issues'] ?? []);
    @endphp

    @if ($detailed)
        <div class="border rounded p-3 my-3">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="badge {{ $style }}"><i class="bi bi-stars"></i> {{ $label }}</span>
                <span class="small text-muted">{{ __('An AI read this listing; you make the decision.') }}</span>
            </div>
            @if (! empty($review['issues']))
                <ul class="mb-1 small">
                    @foreach ($review['issues'] as $issue)
                        <li>{{ $issue }}</li>
                    @endforeach
                </ul>
            @endif
            @if (! empty($review['suggested_category']))
                <div class="small">{{ __('Better category') }}: <strong>{{ $review['suggested_category'] }}</strong></div>
            @endif
        </div>
    @else
        <span class="badge {{ $style }} d-inline-block mt-1" data-bs-toggle="tooltip" title="{{ $issues }}">
            <i class="bi bi-stars"></i> {{ $label }}
        </span>
    @endif
@endif
