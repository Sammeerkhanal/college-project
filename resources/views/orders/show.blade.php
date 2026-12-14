@extends('layouts.user')

@section('title', 'Order ' . $order->order_code)

@section('content')

<style>
    .container { max-width: 900px; margin: 0 auto; padding: 40px 24px 60px; }

    .back-link {
        display: inline-flex; align-items: center; gap: 7px;
        font-size: 13px; color: var(--text-3); text-decoration: none;
        margin-bottom: 24px; transition: color 0.15s;
    }
    .back-link:hover { color: var(--text); }

    .order-top {
        display: flex; align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap; gap: 12px;
        margin-bottom: 24px;
    }

    .order-title {
        font-family: 'DM Sans', sans-serif;
        font-size: 26px; font-weight: 700;
        color: var(--text); letter-spacing: -0.5px;
    }

    .order-date-text { font-size: 13px; color: var(--text-3); margin-top: 4px; }

    .status-badge {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 6px 14px; border-radius: 20px;
        font-size: 12px; font-weight: 600;
    }

    .status-badge.pending   { background: #fffbeb; color: #d97706; }
    .status-badge.paid      { background: #ecfdf5; color: #059669; }
    .status-badge.cancelled { background: #fff1f2; color: #e11d48; }

    [data-theme="dark"] .status-badge.pending   { background: #451a03; color: #fbbf24; }
    [data-theme="dark"] .status-badge.paid      { background: #052e16; color: #4ade80; }
    [data-theme="dark"] .status-badge.cancelled { background: #2d0a0a; color: #f87171; }

    .card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        overflow: hidden;
        margin-bottom: 16px;
    }

    .card-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--border);
        display: flex; align-items: center; gap: 10px;
    }

    .card-icon {
        width: 28px; height: 28px; border-radius: 7px;
        background: var(--accent-soft);
        display: flex; align-items: center; justify-content: center;
        font-size: 13px;
    }

    .card-title {
        font-family: 'DM Sans', sans-serif;
        font-size: 14px; font-weight: 600; color: var(--text);
    }

    .items-table { width: 100%; border-collapse: collapse; }

    .items-table th {
        padding: 10px 20px;
        font-size: 10px; font-weight: 600;
        text-transform: uppercase; letter-spacing: 0.8px;
        color: var(--text-3); background: var(--bg);
        text-align: left;
    }

    .items-table td {
        padding: 14px 20px;
        font-size: 13px; color: var(--text-2);
        border-bottom: 1px solid var(--border);
        vertical-align: middle;
    }

    .items-table tr:last-child td { border-bottom: none; }

    .event-name-cell { font-weight: 500; color: var(--text); }
    .event-meta-cell { font-size: 11.5px; color: var(--text-3); margin-top: 2px; }

    .total-row {
        display: flex; justify-content: space-between; align-items: center;
        padding: 16px 20px; border-top: 2px solid var(--border);
        background: var(--bg);
    }

    .total-label { font-size: 14px; font-weight: 600; color: var(--text-2); }
    .total-value {
        font-family: 'DM Sans', sans-serif;
        font-size: 22px; font-weight: 700; color: var(--text);
    }

    .info-grid {
        display: grid; grid-template-columns: 1fr 1fr;
        gap: 14px; padding: 20px;
    }

    .info-label { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-3); margin-bottom: 4px; }
    .info-value { font-size: 14px; font-weight: 500; color: var(--text); }

    .ticket-item {
        display: flex; align-items: center; gap: 12px;
        padding: 12px 20px;
        border-bottom: 1px solid var(--border);
    }

    .ticket-item:last-child { border-bottom: none; }

    .ticket-code {
        font-family: 'Courier New', monospace;
        font-size: 13px; font-weight: 700;
        color: var(--accent); background: var(--accent-soft);
        padding: 5px 12px; border-radius: 7px;
        letter-spacing: 1px; flex: 1;
    }

    .ticket-event { font-size: 12px; color: var(--text-3); }

    /* Payment pending box */
    .payment-pending-box {
        background: linear-gradient(135deg, var(--accent-soft), rgba(37,99,235,0.03));
        border: 1.5px solid rgba(37,99,235,0.2);
        border-radius: 14px;
        padding: 28px;
        text-align: center;
        margin-bottom: 16px;
    }

    .payment-pending-box .icon { font-size: 36px; margin-bottom: 10px; }

    .payment-pending-box h3 {
        font-family: 'DM Sans', sans-serif;
        font-size: 18px; font-weight: 700;
        color: var(--text); margin-bottom: 6px;
    }

    .payment-pending-box p {
        font-size: 13px; color: var(--text-2); margin-bottom: 16px;
    }

    .total-display {
        font-family: 'DM Sans', sans-serif;
        font-size: 32px; font-weight: 700;
        color: var(--text); margin-bottom: 20px;
    }

    /* Pay button */
    .pay-now-btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 14px 32px;
        background: var(--accent); color: white;
        border-radius: 12px; font-size: 15px; font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        border: none; cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 3px 14px rgba(37,99,235,0.35);
    }

    .pay-now-btn:hover:not(:disabled) {
        background: var(--accent-dark);
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(37,99,235,0.45);
    }

    .pay-now-btn:disabled {
        opacity: 0.6; cursor: not-allowed; transform: none;
    }

    .pay-loading {
        display: inline-flex; align-items: center; gap: 8px;
        font-size: 13px; color: var(--text-3);
        margin-top: 10px;
    }

    @keyframes spin { to { transform: rotate(360deg); } }
    .spinner {
        width: 14px; height: 14px;
        border: 2px solid var(--border);
        border-top-color: var(--accent);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    /* Flash */
    .flash-success {
        background: #ecfdf5; border: 1px solid #bbf7d0; color: #16a34a;
        padding: 12px 16px; border-radius: 10px; font-size: 13px;
        margin-bottom: 16px; display: flex; gap: 8px; align-items: center;
    }

    [data-theme="dark"] .flash-success { background: #052e16; border-color: #166534; color: #4ade80; }

    @media (max-width: 600px) {
        .info-grid { grid-template-columns: 1fr; }
        .order-top { flex-direction: column; }
    }

    .status-badge.refund_requested { background: #eff6ff; color: #2563eb; }
    .status-badge.refunded         { background: #f5f3ff; color: #7c3aed; }
    [data-theme="dark"] .status-badge.refund_requested { background: #172554; color: #93c5fd; }
    [data-theme="dark"] .status-badge.refunded         { background: #2e1065; color: #c4b5fd; }

    .action-row { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 4px; }
    .btn-line {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 10px 18px; border-radius: 10px;
        border: 1px solid var(--border-2); background: var(--surface); color: var(--text-2);
        font-size: 13px; font-weight: 600; font-family: 'DM Sans', sans-serif;
        text-decoration: none; cursor: pointer; transition: all 0.15s;
    }
    .btn-line:hover { color: var(--text); border-color: var(--text-3); }
    .btn-line.danger { color: #dc2626; border-color: #fecaca; }
    .btn-line.danger:hover { background: #fff5f5; }
    [data-theme="dark"] .btn-line.danger { border-color: #7f1d1d; }
    [data-theme="dark"] .btn-line.danger:hover { background: #2d0a0a; }
    .card-pad { padding: 18px 20px; }
    .note-box {
        padding: 12px 14px; border-radius: 10px; font-size: 13px; line-height: 1.6;
        background: var(--bg); border: 1px solid var(--border); color: var(--text-2);
    }
    .note-box strong { color: var(--text); }
    .refund-form textarea {
        width: 100%; min-height: 90px; padding: 10px 12px; border-radius: 10px;
        border: 1px solid var(--border-2); background: var(--surface); color: var(--text);
        font-family: 'DM Sans', sans-serif; font-size: 14px; resize: vertical; margin: 10px 0;
    }
    .refund-form textarea:focus { outline: 2px solid var(--accent); outline-offset: 1px; }
    .field-error { color: #dc2626; font-size: 12px; margin-bottom: 8px; }
    .ticket-item.void .ticket-code { text-decoration: line-through; color: var(--text-3); background: var(--bg-2); }
    .ticket-view {
        font-size: 12px; font-weight: 600; color: var(--accent); text-decoration: none; white-space: nowrap;
    }
    .ticket-view:hover { text-decoration: underline; }
    .card-header .header-action { margin-left: auto; }
</style>

<div class="container">

    <a href="{{ route('orders.index') }}" class="back-link">
        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path d="M19 12H5M12 5l-7 7 7 7"/>
        </svg>
        Back to My Orders
    </a>

    <div class="order-top">
        <div>
            <div class="order-title">Order {{ $order->order_code }}</div>
            <div class="order-date-text">Booked on {{ $order->created_at->format('d F Y, g:i A') }}</div>
        </div>
        <span class="status-badge {{ $order->status }}">{{ $order->statusIcon() }} {{ $order->statusLabel() }}</span>
    </div>

    {{-- Pending: pay or cancel --}}
    @if($order->status === 'pending')
    <div class="payment-pending-box">
        <div class="icon">💳</div>
        <h3>Complete Your Payment</h3>
        <p>Your tickets are reserved. Pay now to confirm the booking. Amount due:</p>
        <div class="total-display">{{ money($order->total_price) }}</div>

        <div class="action-row">
            <a href="{{ route('payment.show', $order) }}" class="pay-now-btn" style="text-decoration:none;">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/>
                </svg>
                Pay Now
            </a>
        </div>
        <form method="POST" action="{{ route('orders.cancel', $order) }}" class="action-row" style="margin-top:14px;"
              onsubmit="return confirm('Cancel this order? The reserved tickets will be released.');">
            @csrf
            <button type="submit" class="btn-line danger">Cancel Order</button>
        </form>
    </div>
    @endif

    {{-- Refund status --}}
    @if($order->status === 'refund_requested')
    <div class="card">
        <div class="card-header">
            <div class="card-icon">↩️</div>
            <div class="card-title">Refund Requested</div>
        </div>
        <div class="card-pad">
            <div class="note-box">
                We received your refund request on <strong>{{ $order->refund_requested_at?->format('d M Y, g:i A') }}</strong> and an administrator will review it.
                Your tickets stay valid until a decision is made.<br>
                <strong>Your reason:</strong> {{ $order->refund_reason }}
            </div>
        </div>
    </div>
    @elseif($order->status === 'refunded')
    <div class="card">
        <div class="card-header">
            <div class="card-icon">💸</div>
            <div class="card-title">Order Refunded</div>
        </div>
        <div class="card-pad">
            <div class="note-box">
                <strong>{{ money($order->total_price, false) }}</strong> was refunded on
                <strong>{{ $order->refunded_at?->format('d M Y, g:i A') }}</strong>. The tickets for this order are no longer valid.
                @if($order->refund_note)<br><strong>Note from us:</strong> {{ $order->refund_note }}@endif
            </div>
        </div>
    </div>
    @elseif($order->status === 'paid' && $order->refund_note)
    <div class="card">
        <div class="card-header">
            <div class="card-icon">ℹ️</div>
            <div class="card-title">Refund Request Declined</div>
        </div>
        <div class="card-pad">
            <div class="note-box">
                Your refund request was not approved, so your tickets remain valid.<br>
                <strong>Note from us:</strong> {{ $order->refund_note }}
            </div>
        </div>
    </div>
    @endif

    {{-- Tickets (paid orders) --}}
    @if($order->tickets->isNotEmpty())
    <div class="card">
        <div class="card-header">
            <div class="card-icon">🎫</div>
            <div class="card-title">Your E-Tickets ({{ $order->tickets->count() }})</div>
            @if(in_array($order->status, ['paid', 'refund_requested']))
            <a href="{{ route('orders.tickets', $order) }}" class="btn-line header-action">
                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                </svg>
                Download All
            </a>
            @endif
        </div>
        @foreach($order->tickets as $ticket)
        <div class="ticket-item {{ $ticket->status === 'cancelled' ? 'void' : '' }}">
            <div class="ticket-code">{{ $ticket->ticket_code }}</div>
            <div class="ticket-event">
                {{ $ticket->ticketType->name ?? 'Ticket' }} · {{ Str::limit($ticket->event->title ?? '-', 28) }}
            </div>
            @if($ticket->status === 'cancelled')
                <span class="ticket-event">Void</span>
            @else
                <a href="{{ route('tickets.show', $ticket) }}" class="ticket-view">View ticket →</a>
            @endif
        </div>
        @endforeach
    </div>
    @endif

    {{-- Order items --}}
    <div class="card">
        <div class="card-header">
            <div class="card-icon">🎟️</div>
            <div class="card-title">Order Items</div>
        </div>
        <div style="overflow-x:auto;">
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Ticket</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th style="text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                    <tr>
                        <td>
                            <div class="event-name-cell">{{ $item->event->title ?? 'Event removed' }}</div>
                            @if($item->event && $item->event->event_date)
                            <div class="event-meta-cell">
                                📅 {{ $item->event->event_date->format('d M Y, g:i A') }}
                                @if($item->event->location) · 📍 {{ $item->event->location }} @endif
                            </div>
                            @endif
                        </td>
                        <td>{{ $item->ticketType->name ?? 'General' }}</td>
                        <td>{{ money($item->unit_price) }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td style="text-align:right;font-weight:600;color:var(--text);">{{ money($item->subtotal) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="total-row">
            <span class="total-label">Total</span>
            <span class="total-value" @if($order->total_price == 0) style="color:#059669;" @endif>{{ money($order->total_price) }}</span>
        </div>
    </div>

    {{-- Payment info --}}
    @if($order->payment)
    @php
        $pStatus = $order->payment->transaction_status ?? 'pending';
        $pClass  = match ($pStatus) { 'success' => 'paid', 'refunded' => 'refunded', 'pending' => 'pending', default => 'cancelled' };
        $methods = config('sajilo.payment_methods') + ['free' => 'Free ticket', 'manual' => 'Confirmed by admin'];
    @endphp
    <div class="card">
        <div class="card-header">
            <div class="card-icon">💳</div>
            <div class="card-title">Payment</div>
        </div>
        <div class="info-grid">
            <div>
                <div class="info-label">Method</div>
                <div class="info-value">{{ $methods[$order->payment->payment_type] ?? ucfirst($order->payment->payment_type ?? '-') }}</div>
            </div>
            <div>
                <div class="info-label">Status</div>
                <div class="info-value">
                    <span class="status-badge {{ $pClass }}" style="padding:3px 10px;font-size:11px;">{{ ucfirst($pStatus) }}</span>
                </div>
            </div>
            <div>
                <div class="info-label">Transaction ID</div>
                <div class="info-value" style="font-size:12px;word-break:break-all;">{{ $order->payment->transaction_id ?? '-' }}</div>
            </div>
            <div>
                <div class="info-label">Date</div>
                <div class="info-value" style="font-size:13px;">{{ $order->payment->created_at->format('d M Y, g:i A') }}</div>
            </div>
        </div>
    </div>
    @endif

    {{-- Request a refund --}}
    @if($order->canRequestRefund())
    <div class="card" id="refund">
        <div class="card-header">
            <div class="card-icon">↩️</div>
            <div class="card-title">Can't make it?</div>
        </div>
        <div class="card-pad">
            @if($order->total_price > 0)
            <p style="font-size:13px;color:var(--text-2);line-height:1.6;">
                You can ask for a refund any time before the event starts. Once approved, your tickets are cancelled and
                {{ money($order->total_price) }} is returned to you.
            </p>
            @else
            <p style="font-size:13px;color:var(--text-2);line-height:1.6;">
                Can't attend? Release your free tickets so someone else can use them.
            </p>
            @endif
            <form method="POST" action="{{ route('orders.refund', $order) }}" class="refund-form">
                @csrf
                <textarea name="refund_reason" maxlength="500" required
                          placeholder="Tell us why you are cancelling (for example: change of plans)">{{ old('refund_reason') }}</textarea>
                @error('refund_reason')<div class="field-error">{{ $message }}</div>@enderror
                <button type="submit" class="btn-line danger"
                        onclick="return confirm('Send this cancellation and refund request?');">
                    Request Cancellation & Refund
                </button>
            </form>
        </div>
    </div>
    @endif

</div>

@endsection
