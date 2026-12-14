@extends('layouts.admin')

@section('title', 'Reports')

@section('content')
@include('admin.partials.bootstrap')

@php
    $query = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
    $maxDaily = max(1, (int) $daily->max('revenue'));
    $maxCategory = max(1, (int) $byCategory->max('revenue'));
@endphp

<div class="bs-admin">

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label for="from" class="form-label small text-secondary mb-1">From</label>
                    <input type="date" id="from" name="from" value="{{ $query['from'] }}" class="form-control">
                </div>
                <div class="col-6 col-md-3">
                    <label for="to" class="form-label small text-secondary mb-1">To</label>
                    <input type="date" id="to" name="to" value="{{ $query['to'] }}" class="form-control">
                </div>
                <div class="col-md-6 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Show report</button>
                    <a href="{{ route('admin.reports.index', ['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()]) }}" class="btn btn-outline-secondary">Last 7 days</a>
                    <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary">Last 30 days</a>
                    <a href="{{ route('admin.reports.export', $query) }}" class="btn btn-outline-success ms-md-auto">⬇ Export CSV</a>
                </div>
            </form>
            @error('from')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            @error('to')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
        </div>
    </div>

    <p class="text-secondary small mb-3">
        Orders placed between <strong>{{ $from->format('d M Y') }}</strong> and <strong>{{ $to->format('d M Y') }}</strong>.
        Revenue counts paid orders and excludes refunded ones.
    </p>

    <div class="row g-3 mb-4">
        @foreach([
            ['Revenue', money($summary['revenue'], false)],
            ['Tickets sold', number_format($summary['tickets'])],
            ['Paid orders', number_format($summary['paid_orders']) . ' of ' . number_format($summary['orders'])],
            ['Refunded', number_format($summary['refunded']) . ' · ' . money($summary['refund_amount'], false)],
        ] as [$label, $value])
        <div class="col-6 col-xl-3">
            <div class="card stat-tile h-100">
                <div class="card-body">
                    <div class="stat-number">{{ $value }}</div>
                    <div class="stat-caption">{{ $label }}</div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header py-3">Sales by event</div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th class="ps-3">Event</th>
                                <th>Category</th>
                                <th class="num">Orders</th>
                                <th class="num">Tickets</th>
                                <th class="num pe-3">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($byEvent as $row)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">{{ $row['title'] }}</div>
                                    <div class="text-secondary small">{{ $row['event_date']?->format('d M Y') }}</div>
                                </td>
                                <td>{{ category_icon($row['category']) }} {{ category_label($row['category']) }}</td>
                                <td class="num">{{ number_format($row['orders']) }}</td>
                                <td class="num">{{ number_format($row['tickets']) }}</td>
                                <td class="num pe-3 fw-semibold">{{ money($row['revenue'], false) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-secondary py-5">No paid orders in this period.</td></tr>
                            @endforelse
                        </tbody>
                        @if($byEvent->isNotEmpty())
                        <tfoot>
                            <tr class="fw-bold">
                                <td class="ps-3" colspan="3">Total</td>
                                <td class="num">{{ number_format($summary['tickets']) }}</td>
                                <td class="num pe-3">{{ money($summary['revenue'], false) }}</td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header py-3">Sales by category</div>
                <div class="card-body">
                    @forelse($byCategory as $row)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>{{ category_icon($row['category']) }} {{ category_label($row['category']) }}
                                <span class="text-secondary small">· {{ number_format($row['tickets']) }} tickets</span></span>
                            <span class="fw-semibold">{{ money($row['revenue'], false) }}</span>
                        </div>
                        <div class="progress" style="height:8px;" role="progressbar" aria-label="{{ category_label($row['category']) }} revenue share"
                             aria-valuenow="{{ round($row['revenue'] / $maxCategory * 100) }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: {{ $row['revenue'] / $maxCategory * 100 }}%; background:#2563eb;"></div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center text-secondary py-4">Nothing sold in this period.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header py-3">Order outcomes</div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between"><span>Paid</span><span class="fw-semibold">{{ number_format($summary['paid_orders']) }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span>Awaiting payment</span><span class="fw-semibold">{{ number_format($summary['pending']) }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span>Cancelled</span><span class="fw-semibold">{{ number_format($summary['cancelled']) }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span>Refunded</span><span class="fw-semibold">{{ number_format($summary['refunded']) }}</span></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header py-3">Daily revenue</div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th class="ps-3">Date</th>
                        <th class="num">Paid orders</th>
                        <th class="num">Revenue</th>
                        <th class="pe-3" style="width:45%;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daily as $row)
                    <tr>
                        <td class="ps-3 text-nowrap">{{ $row['day']->format('D, d M Y') }}</td>
                        <td class="num">{{ number_format($row['orders']) }}</td>
                        <td class="num fw-semibold">{{ money($row['revenue'], false) }}</td>
                        <td class="pe-3">
                            <div class="progress" style="height:8px;" aria-hidden="true">
                                <div class="progress-bar" style="width: {{ $row['revenue'] / $maxDaily * 100 }}%; background:#2563eb;"></div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center text-secondary py-5">No revenue recorded in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
