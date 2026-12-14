@extends('layouts.user')

@section('title', $event->title)
@section('meta_description', Str::limit($event->description, 160))

@section('content')

<style>
    .container { max-width: 1200px; margin: 0 auto; padding: 40px 24px 60px; }

    /* Breadcrumb */
    .breadcrumb {
        display: flex; align-items: center; gap: 8px;
        font-size: 13px; color: var(--text-3);
        margin-bottom: 28px;
    }

    .breadcrumb a { color: var(--text-3); text-decoration: none; transition: color 0.15s; }
    .breadcrumb a:hover { color: var(--accent); }
    .breadcrumb-sep { color: var(--border-2); }

    /* Layout */
    .detail-layout {
        display: grid;
        grid-template-columns: 1fr 360px;
        gap: 28px;
        align-items: start;
    }

    /* Event header card */
    .event-hero {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 20px;
        overflow: hidden;
        margin-bottom: 20px;
    }

    .event-banner {
        height: 240px;
        display: flex; align-items: center; justify-content: center;
        font-size: 80px;
        background: linear-gradient(135deg, #eff6ff, #bfdbfe);
        position: relative;
    }

    [data-theme="dark"] .event-banner {
        background: linear-gradient(135deg, #172554, #1e3a8a);
    }

    .event-status-badge {
        position: absolute;
        top: 16px; right: 16px;
        padding: 5px 14px;
        border-radius: 20px;
        font-size: 12px; font-weight: 600;
    }

    .event-status-badge.available { background: #ecfdf5; color: #059669; }
    .event-status-badge.low       { background: #fffbeb; color: #d97706; }
    .event-status-badge.full      { background: #fff1f2; color: #e11d48; }

    [data-theme="dark"] .event-status-badge.available { background: #052e16; color: #4ade80; }
    [data-theme="dark"] .event-status-badge.low       { background: #451a03; color: #fbbf24; }
    [data-theme="dark"] .event-status-badge.full      { background: #2d0a0a; color: #f87171; }

    .event-hero-body { padding: 28px; }

    .event-title-main {
        font-family: 'DM Sans', sans-serif;
        font-size: 30px; font-weight: 700;
        color: var(--text);
        letter-spacing: -0.5px;
        line-height: 1.2;
        margin-bottom: 16px;
    }

    /* Meta info row */
    .event-meta-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
        margin-bottom: 24px;
    }

    .meta-item {
        display: flex; align-items: center; gap: 10px;
        padding: 12px 14px;
        background: var(--bg);
        border: 1px solid var(--border);
        border-radius: 10px;
    }

    .meta-icon {
        width: 34px; height: 34px;
        border-radius: 8px;
        background: var(--accent-soft);
        display: flex; align-items: center; justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    .meta-label { font-size: 11px; color: var(--text-3); font-weight: 500; text-transform: uppercase; letter-spacing: 0.4px; }
    .meta-value { font-size: 13px; font-weight: 600; color: var(--text); margin-top: 2px; }

    /* Description */
    .card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        overflow: hidden;
        margin-bottom: 20px;
    }

    .card-header {
        padding: 16px 22px;
        border-bottom: 1px solid var(--border);
        display: flex; align-items: center; gap: 10px;
    }

    .card-icon {
        width: 28px; height: 28px; border-radius: 7px;
        background: var(--accent-soft);
        display: flex; align-items: center; justify-content: center;
        font-size: 14px;
    }

    .card-title {
        font-family: 'DM Sans', sans-serif;
        font-size: 15px; font-weight: 600; color: var(--text);
    }

    .card-body { padding: 22px; }

    .description-text {
        font-size: 15px;
        line-height: 1.75;
        color: var(--text-2);
        white-space: pre-line;
    }

    /* Quota bar */
    .quota-info {
        display: flex; justify-content: space-between;
        align-items: center;
        margin-bottom: 8px;
    }

    .quota-label { font-size: 13px; color: var(--text-2); font-weight: 500; }
    .quota-count { font-size: 13px; font-weight: 700; color: var(--text); }

    .quota-bar {
        height: 8px;
        background: var(--border);
        border-radius: 4px;
        overflow: hidden;
    }

    .quota-fill {
        height: 100%;
        border-radius: 4px;
        transition: width 0.6s ease;
    }

    .quota-fill.good { background: linear-gradient(90deg, #10b981, #34d399); }
    .quota-fill.low  { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
    .quota-fill.full { background: linear-gradient(90deg, #ef4444, #f87171); }

    /* ── BOOKING SIDEBAR ── */
    .booking-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 20px;
        overflow: hidden;
        position: sticky;
        top: 80px;
    }

    .booking-header {
        padding: 22px;
        border-bottom: 1px solid var(--border);
        background: var(--bg);
    }

    .price-display {
        font-family: 'DM Sans', sans-serif;
        font-size: 34px;
        font-weight: 700;
        color: var(--text);
        line-height: 1;
    }

    .price-display.free { color: #059669; }
    .price-label { font-size: 13px; color: var(--text-3); margin-top: 4px; }

    .booking-body { padding: 22px; }

    /* Quantity picker */
    .quantity-section { margin-bottom: 20px; }
    .quantity-label {
        font-size: 13px; font-weight: 600;
        color: var(--text); margin-bottom: 10px;
        display: block;
    }

    .quantity-picker {
        display: flex; align-items: center;
        border: 1px solid var(--border);
        border-radius: 10px;
        overflow: hidden;
        background: var(--bg);
    }

    .qty-btn {
        width: 44px; height: 44px;
        display: flex; align-items: center; justify-content: center;
        font-size: 18px; font-weight: 400;
        color: var(--text-2);
        background: transparent;
        border: none; cursor: pointer;
        transition: all 0.15s;
        flex-shrink: 0;
    }

    .qty-btn:hover:not(:disabled) {
        background: var(--border);
        color: var(--text);
    }

    .qty-btn:disabled { opacity: 0.3; cursor: not-allowed; }

    .qty-input {
        flex: 1;
        text-align: center;
        border: none;
        border-left: 1px solid var(--border);
        border-right: 1px solid var(--border);
        background: transparent;
        font-family: 'DM Sans', sans-serif;
        font-size: 18px; font-weight: 700;
        color: var(--text);
        outline: none;
        padding: 10px;
        -moz-appearance: textfield;
    }

    .qty-input::-webkit-outer-spin-button,
    .qty-input::-webkit-inner-spin-button { -webkit-appearance: none; }

    /* Order summary */
    .order-summary {
        background: var(--bg);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 18px;
    }

    .summary-row {
        display: flex; justify-content: space-between;
        font-size: 13px; color: var(--text-2);
        margin-bottom: 8px;
    }

    .summary-row:last-child {
        margin-bottom: 0;
        padding-top: 10px;
        border-top: 1px solid var(--border);
        font-size: 15px; font-weight: 700;
        color: var(--text);
    }

    /* Book button */
    .book-now-btn {
        width: 100%;
        display: flex; align-items: center; justify-content: center; gap: 8px;
        padding: 14px;
        background: var(--accent);
        color: white;
        border-radius: 12px;
        font-size: 15px; font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        border: none; cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 3px 12px rgba(37,99,235,0.35);
        text-decoration: none;
    }

    .book-now-btn:hover:not(:disabled) {
        background: var(--accent-dark);
        box-shadow: 0 6px 20px rgba(37,99,235,0.45);
        transform: translateY(-1px);
    }

    .book-now-btn:disabled {
        background: var(--border);
        color: var(--text-3);
        box-shadow: none;
        cursor: not-allowed;
        transform: none;
    }

    /* Login prompt */
    .login-prompt {
        padding: 14px;
        background: var(--accent-soft);
        border: 1px solid rgba(37,99,235,0.2);
        border-radius: 12px;
        text-align: center;
    }

    .login-prompt p { font-size: 13px; color: var(--text-2); margin-bottom: 10px; }
    .login-prompt a {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        width: 100%; padding: 11px;
        background: var(--accent); color: white;
        border-radius: 10px; font-size: 14px; font-weight: 600;
        text-decoration: none; transition: all 0.2s;
    }

    .login-prompt a:hover { background: var(--accent-dark); }

    /* Trust indicators */
    .trust-items {
        display: flex; flex-direction: column; gap: 8px;
        margin-top: 18px;
    }

    .trust-item {
        display: flex; align-items: center; gap: 8px;
        font-size: 12px; color: var(--text-3);
    }

    @media (max-width: 900px) {
        .detail-layout { grid-template-columns: 1fr; }
        .booking-card { position: static; }
        .event-meta-grid { grid-template-columns: 1fr; }
    }

    /* ── TICKET TYPES ── */
    .type-list { display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px; }
    .type-option {
        display: flex; align-items: center; gap: 12px;
        padding: 12px 14px; border-radius: 10px;
        border: 1.5px solid var(--border); background: var(--surface);
        cursor: pointer; transition: all 0.15s;
    }
    .type-option:hover { border-color: var(--border-2); }
    .type-option.selected { border-color: var(--accent); background: var(--accent-soft); }
    .type-option.sold-out { opacity: 0.55; cursor: not-allowed; }
    .type-option input { accent-color: var(--accent); width: 16px; height: 16px; flex-shrink: 0; }
    .type-main { flex: 1; min-width: 0; }
    .type-name { font-size: 14px; font-weight: 600; color: var(--text); }
    .type-left { font-size: 12px; color: var(--text-3); margin-top: 2px; }
    .type-left.low { color: #d97706; }
    .type-left.none { color: #dc2626; }
    .type-price { font-size: 14px; font-weight: 700; color: var(--text); white-space: nowrap; }
    .type-price.free { color: #059669; }
    .event-cat-pill {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 4px 12px; border-radius: 999px; margin-bottom: 10px;
        background: var(--accent-soft); color: var(--accent);
        font-size: 12px; font-weight: 600; text-decoration: none;
    }
    .live-dot {
        display: inline-block; width: 7px; height: 7px; border-radius: 50%;
        background: #10b981; margin-right: 6px; vertical-align: middle;
    }
    .closed-note {
        padding: 12px 14px; border-radius: 10px; font-size: 13px;
        background: var(--bg); border: 1px solid var(--border); color: var(--text-2);
        margin-bottom: 16px; text-align: center;
    }
</style>

<div class="container">

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="{{ url('/') }}">Home</a>
        <span class="breadcrumb-sep">›</span>
        <a href="{{ route('events.index') }}">Events</a>
        <span class="breadcrumb-sep">›</span>
        <a href="{{ route('events.index', ['category' => $event->category]) }}">{{ category_label($event->category) }}</a>
        <span class="breadcrumb-sep">›</span>
        <span>{{ Str::limit($event->title, 40) }}</span>
    </div>

    @php
        $types     = $event->ticketTypes;
        $quota     = (int) $types->sum('available_quota');
        $total     = (int) $types->sum('quota');
        $pct       = $total > 0 ? round(($total - $quota) / $total * 100) : 100;
        $qClass    = $quota === 0 ? 'full' : ($quota <= 10 ? 'low' : 'good');
        $qLabel    = $quota === 0 ? 'Sold Out' : ($quota <= 10 ? "Only $quota tickets left!" : number_format($quota) . ' tickets available');
        $eventDate = $event->event_date;
        $closed    = $event->hasStarted();
        $maxOrder  = config('sajilo.max_per_order');
        $firstOpen = $types->firstWhere('available_quota', '>', 0);
        $minPrice  = (int) $types->min('price');
        $maxPrice  = (int) $types->max('price');
    @endphp

    <div class="detail-layout">

        <!-- LEFT: Event Info -->
        <div>

            <!-- Hero -->
            <div class="event-hero">
                <div class="event-banner" style="{{ $event->image ? 'padding:0;font-size:0;' : '' }}">
                    @if($event->image)
                        <img src="{{ asset('storage/' . $event->image) }}" alt="{{ $event->title }}"
                             style="width:100%;height:100%;object-fit:cover;display:block;">
                    @else
                        {{ category_icon($event->category) }}
                    @endif
                    <span id="statusBadge" class="event-status-badge {{ $quota === 0 ? 'full' : ($quota <= 10 ? 'low' : 'available') }}">
                        {{ $closed ? 'Event started' : $qLabel }}
                    </span>
                </div>

                <div class="event-hero-body">
                    <a href="{{ route('events.index', ['category' => $event->category]) }}" class="event-cat-pill">
                        {{ category_icon($event->category) }} {{ category_label($event->category) }}
                    </a>
                    <h1 class="event-title-main">{{ $event->title }}</h1>

                    <div class="event-meta-grid">
                        @if($eventDate)
                        <div class="meta-item">
                            <div class="meta-icon">📅</div>
                            <div>
                                <div class="meta-label">Date & Time</div>
                                <div class="meta-value">{{ $eventDate->format('D, d M Y · g:i A') }}</div>
                            </div>
                        </div>
                        @endif

                        <div class="meta-item">
                            <div class="meta-icon">📍</div>
                            <div>
                                <div class="meta-label">Location</div>
                                <div class="meta-value">{{ $event->location }}</div>
                            </div>
                        </div>

                        <div class="meta-item">
                            <div class="meta-icon">🎟️</div>
                            <div>
                                <div class="meta-label">Capacity</div>
                                <div class="meta-value">{{ number_format($total) }} tickets</div>
                            </div>
                        </div>

                        <div class="meta-item">
                            <div class="meta-icon">💰</div>
                            <div>
                                <div class="meta-label">Price</div>
                                <div class="meta-value">
                                    {{ money($minPrice) }}@if($maxPrice > $minPrice) – {{ money($maxPrice) }}@endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quota bar -->
                    <div class="quota-info">
                        <span class="quota-label"><span class="live-dot"></span>Live ticket availability</span>
                        <span class="quota-count"><span id="liveAvailable">{{ number_format($quota) }}</span> / {{ number_format($total) }} remaining</span>
                    </div>
                    <div class="quota-bar">
                        <div id="quotaFill" class="quota-fill {{ $qClass }}" style="width: {{ 100 - $pct }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Description -->
            @if($event->description)
            <div class="card">
                <div class="card-header">
                    <div class="card-icon">📝</div>
                    <div class="card-title">About This Event</div>
                </div>
                <div class="card-body">
                    <div class="description-text">{{ $event->description }}</div>
                </div>
            </div>
            @endif

        </div>

        <!-- RIGHT: Booking -->
        <div>
            <div class="booking-card">

                <div class="booking-header">
                    <div class="price-display {{ $minPrice === 0 && $maxPrice === 0 ? 'free' : '' }}" id="priceDisplay">
                        {{ money($firstOpen->price ?? $minPrice) }}
                    </div>
                    <div class="price-label" id="priceLabel">
                        {{ $firstOpen ? $firstOpen->name . ' · per ticket' : 'per ticket' }}
                    </div>
                </div>

                <div class="booking-body">
                    @if($closed)
                        <div class="closed-note">This event has already started. Booking is closed.</div>
                        <button class="book-now-btn" disabled>Booking Closed</button>
                    @elseif($quota > 0)

                        @auth
                        <form action="{{ route('orders.store') }}" method="POST" id="bookingForm">
                            @csrf
                            <input type="hidden" name="event_id" value="{{ $event->id }}">

                            <!-- Ticket type -->
                            <label class="quantity-label">Ticket Type</label>
                            <div class="type-list">
                                @foreach($types as $type)
                                @php $left = $type->available_quota; @endphp
                                <label class="type-option {{ $left === 0 ? 'sold-out' : '' }} {{ $firstOpen && $firstOpen->id === $type->id ? 'selected' : '' }}"
                                       data-type="{{ $type->id }}">
                                    <input type="radio" name="ticket_type_id" value="{{ $type->id }}"
                                           data-price="{{ $type->price }}" data-name="{{ $type->name }}" data-left="{{ $left }}"
                                           {{ $firstOpen && $firstOpen->id === $type->id ? 'checked' : '' }}
                                           {{ $left === 0 ? 'disabled' : '' }}>
                                    <div class="type-main">
                                        <div class="type-name">{{ $type->name }}</div>
                                        <div class="type-left {{ $left === 0 ? 'none' : ($left <= 10 ? 'low' : '') }}" data-left-label>
                                            {{ $left === 0 ? 'Sold out' : ($left <= 10 ? "Only $left left" : number_format($left) . ' left') }}
                                        </div>
                                    </div>
                                    <div class="type-price {{ $type->price == 0 ? 'free' : '' }}">{{ money($type->price) }}</div>
                                </label>
                                @endforeach
                            </div>
                            @error('ticket_type_id')
                                <div class="closed-note" style="color:#dc2626;">{{ $message }}</div>
                            @enderror

                            <!-- Quantity -->
                            <div class="quantity-section">
                                <label class="quantity-label" for="qtyInput">Number of Tickets</label>
                                <div class="quantity-picker">
                                    <button type="button" class="qty-btn" id="decreaseBtn" onclick="changeQty(-1)" disabled aria-label="Fewer tickets">−</button>
                                    <input type="number" name="quantity" id="qtyInput"
                                           class="qty-input" value="1" min="1" max="{{ $maxOrder }}" readonly>
                                    <button type="button" class="qty-btn" id="increaseBtn" onclick="changeQty(1)" aria-label="More tickets">+</button>
                                </div>
                            </div>

                            <!-- Summary -->
                            <div class="order-summary">
                                <div class="summary-row">
                                    <span>Price per ticket</span>
                                    <span id="summaryPrice">—</span>
                                </div>
                                <div class="summary-row">
                                    <span>Quantity</span>
                                    <span id="summaryQty">1</span>
                                </div>
                                <div class="summary-row">
                                    <span>Total</span>
                                    <span id="summaryTotal">—</span>
                                </div>
                            </div>

                            <button type="submit" class="book-now-btn" id="bookBtn">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path d="M5 13l4 4L19 7"/>
                                </svg>
                                Book Now
                            </button>
                        </form>
                        @else
                        <!-- Guest: show prices, prompt login -->
                        <div class="type-list">
                            @foreach($types as $type)
                            <div class="type-option {{ $type->available_quota === 0 ? 'sold-out' : '' }}" data-type="{{ $type->id }}" style="cursor:default;">
                                <div class="type-main">
                                    <div class="type-name">{{ $type->name }}</div>
                                    <div class="type-left" data-left-label>
                                        {{ $type->available_quota === 0 ? 'Sold out' : number_format($type->available_quota) . ' left' }}
                                    </div>
                                </div>
                                <div class="type-price {{ $type->price == 0 ? 'free' : '' }}">{{ money($type->price) }}</div>
                            </div>
                            @endforeach
                        </div>
                        <div class="login-prompt">
                            <p>Log in to book tickets for this event</p>
                            <a href="{{ route('login') }}">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"/>
                                </svg>
                                Log in to Book
                            </a>
                        </div>
                        @endauth

                    @else
                        <!-- Sold out -->
                        <button class="book-now-btn" disabled>Sold Out</button>
                    @endif

                    <!-- Trust indicators -->
                    <div class="trust-items">
                        <div class="trust-item">
                            <svg width="14" height="14" fill="none" stroke="#10b981" stroke-width="2.5" viewBox="0 0 24 24">
                                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            E-ticket with QR code right after payment
                        </div>
                        <div class="trust-item">
                            <svg width="14" height="14" fill="none" stroke="#10b981" stroke-width="2.5" viewBox="0 0 24 24">
                                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Cancel or request a refund before the event starts
                        </div>
                        <div class="trust-item">
                            <svg width="14" height="14" fill="none" stroke="#10b981" stroke-width="2.5" viewBox="0 0 24 24">
                                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Up to {{ $maxOrder }} tickets per order
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    const CURRENCY   = @json(config('sajilo.currency'));
    const MAX_ORDER  = {{ $maxOrder }};
    const TOTAL      = {{ $total }};
    const form       = document.getElementById('bookingForm');
    let   qty        = 1;

    const money = (n) => n === 0 ? 'FREE' : CURRENCY + ' ' + n.toLocaleString('en-IN');
    const selected = () => form ? form.querySelector('input[name="ticket_type_id"]:checked') : null;

    function maxQty() {
        const input = selected();
        return input ? Math.max(1, Math.min(MAX_ORDER, Number(input.dataset.left))) : 1;
    }

    function refresh() {
        if (!form) return;
        const input = selected();
        const bookBtn = document.getElementById('bookBtn');

        form.querySelectorAll('.type-option').forEach(el =>
            el.classList.toggle('selected', !!input && el.dataset.type === input.value));

        if (!input) { bookBtn.disabled = true; return; }

        qty = Math.min(qty, maxQty());
        const price = Number(input.dataset.price);

        document.getElementById('qtyInput').value = qty;
        document.getElementById('decreaseBtn').disabled = qty <= 1;
        document.getElementById('increaseBtn').disabled = qty >= maxQty();
        document.getElementById('summaryPrice').textContent = money(price);
        document.getElementById('summaryQty').textContent = qty;
        document.getElementById('summaryTotal').textContent = money(price * qty);
        document.getElementById('priceDisplay').textContent = money(price);
        document.getElementById('priceDisplay').classList.toggle('free', price === 0);
        document.getElementById('priceLabel').textContent = input.dataset.name + ' · per ticket';
        bookBtn.disabled = Number(input.dataset.left) < 1;
    }

    function changeQty(delta) {
        qty = Math.min(Math.max(1, qty + delta), maxQty());
        refresh();
    }

    if (form) {
        form.querySelectorAll('input[name="ticket_type_id"]').forEach(i => i.addEventListener('change', refresh));
        refresh();
    }

    // ── Live availability (AJAX): refresh seat counts every 10 seconds ──
    async function pollAvailability() {
        try {
            const res = await fetch(@json(route('events.availability', $event)), { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();

            document.getElementById('liveAvailable').textContent = data.available.toLocaleString('en-IN');
            const fill = document.getElementById('quotaFill');
            fill.style.width = (TOTAL > 0 ? (data.available / TOTAL * 100) : 0) + '%';
            fill.className = 'quota-fill ' + (data.available === 0 ? 'full' : (data.available <= 10 ? 'low' : 'good'));

            data.types.forEach(t => {
                const row = document.querySelector('.type-option[data-type="' + t.id + '"]');
                if (!row) return;
                const label = row.querySelector('[data-left-label]');
                label.textContent = t.available === 0 ? 'Sold out'
                    : (t.available <= 10 ? 'Only ' + t.available + ' left' : t.available.toLocaleString('en-IN') + ' left');
                label.classList.toggle('none', t.available === 0);
                label.classList.toggle('low', t.available > 0 && t.available <= 10);
                row.classList.toggle('sold-out', t.available === 0);

                const input = row.querySelector('input');
                if (input) {
                    input.dataset.left = t.available;
                    input.disabled = t.available === 0;
                    if (input.disabled && input.checked) input.checked = false;
                }
            });
            refresh();
        } catch (e) { /* keep showing the last known numbers */ }
    }

    @unless($closed)
    setInterval(pollAvailability, 10000);
    @endunless
</script>

@endsection
