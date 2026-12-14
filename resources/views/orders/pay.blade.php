@extends('layouts.user')

@section('title', 'Pay for order ' . $order->order_code)

@push('framework')
    @vite('resources/css/bootstrap.css')
@endpush

@section('content')
<style>
    .pay-wrap { max-width: 960px; margin: 0 auto; padding: 36px 24px 0; }
    .pay-wrap .card { border-radius: 16px; border-color: var(--border); background: var(--surface); }
    .pay-wrap h1 { font-family: 'DM Sans', sans-serif; font-weight: 700; letter-spacing: -0.3px; }
    .method-option { cursor: pointer; border-radius: 12px !important; }
    .btn-check:checked + .method-option { border-color: var(--accent) !important; background: var(--accent-soft); }
    .btn-check:focus-visible + .method-option { outline: 2px solid var(--accent); outline-offset: 2px; }
    .method-logo {
        width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 13px; color: #fff;
    }
    .pay-wrap .btn-primary {
        --bs-btn-bg: var(--accent); --bs-btn-border-color: var(--accent);
        --bs-btn-hover-bg: var(--accent-dark); --bs-btn-hover-border-color: var(--accent-dark);
        --bs-btn-active-bg: var(--accent-dark); --bs-btn-active-border-color: var(--accent-dark);
    }
</style>

@php
    $logos = [
        'esewa'       => ['eS', '#60bb46'],
        'khalti'      => ['K', '#5c2d91'],
        'connect_ips' => ['IPS', '#0b5ea8'],
        'card'        => ['💳', '#334155'],
    ];
    $hints = [
        'esewa'       => 'Pay from your eSewa wallet',
        'khalti'      => 'Pay from your Khalti wallet',
        'connect_ips' => 'Pay directly from your bank account',
        'card'        => 'Visa, Mastercard or SCT card',
    ];
@endphp

<div class="pay-wrap">
    <nav aria-label="breadcrumb" class="mb-3 small">
        <a href="{{ route('orders.show', $order) }}" class="text-decoration-none text-secondary">← Back to order</a>
    </nav>

    <h1 class="h3 mb-1">Checkout</h1>
    <p class="text-secondary mb-4">Order {{ $order->order_code }}</p>

    <div class="alert alert-warning d-flex gap-2 align-items-start" role="alert">
        <span aria-hidden="true">🧪</span>
        <div>
            <strong>Demo payment.</strong> No real payment gateway is connected and no money is charged.
            Choosing a method and confirming simply marks this order as paid.
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold mb-3">Choose a payment method</h2>

                    <form method="POST" action="{{ route('payment.pay', $order) }}" id="payForm">
                        @csrf

                        <div class="d-grid gap-2 mb-3">
                            @foreach($methods as $key => $label)
                            <div>
                                <input type="radio" class="btn-check" name="payment_method" id="method-{{ $key }}"
                                       value="{{ $key }}" {{ old('payment_method', 'esewa') === $key ? 'checked' : '' }} required>
                                <label class="method-option border d-flex align-items-center gap-3 p-3 w-100" for="method-{{ $key }}">
                                    <span class="method-logo" style="background: {{ $logos[$key][1] ?? '#64748b' }};">{{ $logos[$key][0] ?? '•' }}</span>
                                    <span>
                                        <span class="d-block fw-semibold">{{ $label }}</span>
                                        <span class="d-block small text-secondary">{{ $hints[$key] ?? '' }}</span>
                                    </span>
                                </label>
                            </div>
                            @endforeach
                        </div>

                        @error('payment_method')
                            <div class="text-danger small mb-3">{{ $message }}</div>
                        @enderror

                        <button type="submit" class="btn btn-primary btn-lg w-100" id="payBtn">
                            Pay {{ money($order->total_price) }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('orders.cancel', $order) }}" class="mt-2"
                          onsubmit="return confirm('Cancel this order? The reserved tickets will be released.');">
                        @csrf
                        <button type="submit" class="btn btn-link text-danger text-decoration-none w-100">Cancel order</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold mb-3">Order summary</h2>

                    @foreach($order->items as $item)
                    <div class="d-flex justify-content-between gap-3 mb-3">
                        <div>
                            <div class="fw-semibold">{{ $item->event->title ?? 'Event' }}</div>
                            <div class="small text-secondary">
                                {{ $item->quantity }} × {{ $item->ticketType->name ?? 'Ticket' }} @ {{ money($item->unit_price) }}
                            </div>
                            @if($item->event?->event_date)
                            <div class="small text-secondary">📅 {{ $item->event->event_date->format('d M Y, g:i A') }}</div>
                            <div class="small text-secondary">📍 {{ $item->event->location }}</div>
                            @endif
                        </div>
                        <div class="fw-semibold text-nowrap">{{ money($item->subtotal) }}</div>
                    </div>
                    @endforeach

                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-secondary">Total to pay</span>
                        <span class="fs-4 fw-bold">{{ money($order->total_price) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('payForm').addEventListener('submit', function () {
        const btn = document.getElementById('payBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Processing…';
    });
</script>
@endsection
