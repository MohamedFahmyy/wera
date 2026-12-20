@extends('layouts.app')

@section('header-title', __('Stock insights'))

@section('content')
    <div class="d-flex align-items-center flex-wrap gap-3 justify-content-between px-3">
        <h4>{{ __('Stock insights') }}</h4>
    </div>

    {{-- Running out: what to restock first --}}
    <div class="mt-4">
        <div class="card rounded-12">
            <div class="card-body">
                <h5 class="mb-1">{{ __('Running out soon') }}</h5>
                <p class="text-muted small mb-3">
                    {{ __('Days left are estimated from the last :days days of sales.', ['days' => config('seller_automation.forecast_days', 30)]) }}
                </p>

                @if ($lowStock->isEmpty())
                    <p class="mb-0 text-muted">{{ __('Nothing is running low.') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>{{ __('Product') }}</th>
                                    <th>{{ __('In stock') }}</th>
                                    <th>{{ __('Sold per day') }}</th>
                                    <th>{{ __('Days left') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lowStock as $item)
                                    <tr>
                                        <td>{{ $item['name'] }}</td>
                                        <td>{{ $item['quantity'] }}</td>
                                        <td>{{ $item['per_day'] }}</td>
                                        <td>
                                            @if ($item['quantity'] <= 0)
                                                <span class="badge bg-danger">{{ __('Out of stock') }}</span>
                                            @elseif ($item['days_left'] === null)
                                                <span class="text-muted">{{ __('Not selling') }}</span>
                                            @else
                                                <span class="badge {{ $item['days_left'] <= 3 ? 'bg-danger' : 'bg-warning text-dark' }}">
                                                    ~{{ $item['days_left'] }} {{ __('days') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('shop.product.edit', $item['id']) }}" class="btn btn-sm btn-outline-primary">
                                                {{ __('Restock') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Not selling: what to discount or drop --}}
    <div class="mt-4">
        <div class="card rounded-12">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
                    <div>
                        <h5 class="mb-1">{{ __('Not selling') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('In stock, but no sales in the last :days days. Biggest stock value first.', ['days' => $days]) }}
                        </p>
                    </div>
                    <div class="btn-group">
                        @foreach ($windows as $window)
                            <a href="{{ route('shop.product.slow-moving', ['days' => $window]) }}"
                                class="btn btn-sm {{ $window === $days ? 'btn-primary' : 'btn-outline-primary' }}">
                                {{ $window }} {{ __('days') }}
                            </a>
                        @endforeach
                    </div>
                </div>

                @if ($products->isEmpty())
                    <p class="mb-0 text-muted">{{ __('Every product with stock sold something in this period.') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>{{ __('Product') }}</th>
                                    <th>{{ __('In stock') }}</th>
                                    <th>{{ __('Price') }}</th>
                                    <th>{{ __('Stock value') }}</th>
                                    <th>{{ __('Last sold') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($products as $product)
                                    <tr>
                                        <td>{{ $product->name }}</td>
                                        <td>{{ $product->quantity }}</td>
                                        <td>{{ showCurrency($product->price) }}</td>
                                        <td>{{ showCurrency($product->quantity * $product->price) }}</td>
                                        <td>
                                            {{ $product->last_sold_at ? \Carbon\Carbon::parse($product->last_sold_at)->diffForHumans() : __('Never') }}
                                        </td>
                                        <td class="d-flex gap-2">
                                            <a href="{{ route('shop.product.edit', $product->id) }}" class="btn btn-sm btn-outline-primary">
                                                {{ __('Add discount') }}
                                            </a>
                                            <a href="{{ route('shop.voucher.create') }}" class="btn btn-sm btn-outline-secondary">
                                                {{ __('Create coupon') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{ $products->links() }}
                @endif
            </div>
        </div>
    </div>
@endsection
