@extends('layouts.user')

@section('title', $tickets->count() > 1 ? 'E-tickets for order ' . $order->order_code : 'E-ticket ' . $tickets->first()->ticket_code)

@push('framework')
    @vite('resources/css/bootstrap.css')
@endpush

@section('content')
<style>
    .ticket-wrap { max-width: 760px; margin: 0 auto; padding: 36px 24px 0; }
    .eticket {
        display: flex; background: #fff; color: #0f172a;
        border: 1px solid #cbd5e1; border-radius: 18px; overflow: hidden;
        margin-bottom: 20px; break-inside: avoid;
    }
    .eticket-main { flex: 1; padding: 22px 24px; min-width: 0; }
    .eticket-stub {
        width: 200px; flex-shrink: 0; padding: 20px 16px; text-align: center;
        border-left: 2px dashed #cbd5e1; background: #f8fafc;
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;
    }
    .eticket-brand { font-size: 12px; font-weight: 700; letter-spacing: 0.8px; text-transform: uppercase; color: #1d4ed8; }
    .eticket-title { font-family: 'DM Sans', sans-serif; font-size: 22px; font-weight: 700; line-height: 1.25; margin: 6px 0 14px; }
    .eticket-label { font-size: 10.5px; font-weight: 600; letter-spacing: 0.6px; text-transform: uppercase; color: #64748b; }
    .eticket-value { font-size: 14px; font-weight: 600; color: #0f172a; }
    .eticket-code { font-family: 'Courier New', monospace; font-size: 13px; font-weight: 700; letter-spacing: 1px; word-break: break-all; }
    .eticket-stub svg { width: 140px; height: 140px; }
    .eticket.void { opacity: 0.55; }
    .void-stamp { color: #dc2626; font-weight: 800; letter-spacing: 2px; border: 2px solid #dc2626; padding: 2px 10px; border-radius: 6px; }
    @media (max-width: 576px) {
        .eticket { flex-direction: column; }
        .eticket-stub { width: 100%; border-left: 0; border-top: 2px dashed #cbd5e1; }
    }
    @media print {
        .navbar, .footer, .flash-container, .no-print { display: none !important; }
        .main-content { padding-top: 0 !important; }
        html, body { background: #fff !important; }
        .ticket-wrap { padding: 0; max-width: none; }
        .eticket { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>

<div class="ticket-wrap">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
        <a href="{{ route('orders.show', $order) }}" class="text-decoration-none text-secondary small">← Back to order {{ $order->order_code }}</a>
        <button type="button" class="btn btn-dark" onclick="window.print()">
            ⬇ Download / Print {{ $tickets->count() > 1 ? 'tickets' : 'ticket' }}
        </button>
    </div>

    <p class="text-secondary small no-print">
        Choose <strong>Save as PDF</strong> in the print window to keep a copy on your device. Show the QR code at the entrance.
    </p>

    @foreach($tickets as $ticket)
    @php $void = $ticket->status === 'cancelled'; @endphp
    <div class="eticket {{ $void ? 'void' : '' }}">
        <div class="eticket-main">
            <div class="eticket-brand">🎟️ Sajilo Ticketing Sewa · {{ category_label($ticket->event->category ?? null) }}</div>
            <div class="eticket-title">{{ $ticket->event->title ?? 'Event' }}</div>

            <div class="row g-3">
                <div class="col-6">
                    <div class="eticket-label">Date & time</div>
                    <div class="eticket-value">{{ $ticket->event?->event_date?->format('D, d M Y · g:i A') ?? '—' }}</div>
                </div>
                <div class="col-6">
                    <div class="eticket-label">Ticket type</div>
                    <div class="eticket-value">{{ $ticket->ticketType->name ?? 'General' }}</div>
                </div>
                <div class="col-12">
                    <div class="eticket-label">Venue</div>
                    <div class="eticket-value">{{ $ticket->event->location ?? '—' }}</div>
                </div>
                <div class="col-6">
                    <div class="eticket-label">Ticket holder</div>
                    <div class="eticket-value">{{ $ticket->user->name ?? '—' }}</div>
                </div>
                <div class="col-6">
                    <div class="eticket-label">Order</div>
                    <div class="eticket-value">{{ $order->order_code }}</div>
                </div>
            </div>
        </div>
        <div class="eticket-stub">
            @if($void)
                <span class="void-stamp">VOID</span>
                <div class="small text-secondary">This ticket was cancelled</div>
            @else
                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(140)->margin(0)->generate($ticket->ticket_code) !!}
            @endif
            <div class="eticket-code">{{ $ticket->ticket_code }}</div>
            <div class="eticket-label">Admit one</div>
        </div>
    </div>
    @endforeach
</div>
@endsection
