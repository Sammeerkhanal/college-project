@extends('layouts.admin')

@section('title', 'User Details')

@section('content')
@include('admin.partials.bootstrap')

@php
    $isSelf = $user->id === auth('admin')->id();
    $badges = [
        'pending' => 'text-bg-warning', 'paid' => 'text-bg-success', 'cancelled' => 'text-bg-secondary',
        'refund_requested' => 'text-bg-info', 'refunded' => 'text-bg-dark',
    ];
@endphp

<div class="bs-admin">
    <a href="{{ route('admin.users.index') }}" class="text-decoration-none text-secondary small d-inline-block mb-3">← All users</a>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-body text-center py-4">
                    <span class="avatar mb-3" style="width:64px;height:64px;font-size:20px;">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                    <h2 class="h5 fw-bold mb-1">{{ $user->name }}</h2>
                    <div class="text-secondary mb-3">{{ $user->email }}</div>
                    <span class="badge {{ $user->role === 'admin' ? 'text-bg-primary' : 'text-bg-light border' }}">{{ $user->role === 'admin' ? 'Admin' : 'Customer' }}</span>
                    @if(! $user->is_active)
                        <span class="badge text-bg-danger">Blocked</span>
                    @elseif(! $user->email_verified_at)
                        <span class="badge text-bg-warning">Email not verified</span>
                    @else
                        <span class="badge text-bg-success">Active</span>
                    @endif
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Joined</span><span>{{ $user->created_at->format('d M Y') }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Orders</span><span>{{ $summary['orders'] }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Valid tickets</span><span>{{ $summary['tickets'] }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-secondary">Total spent</span><span class="fw-semibold">{{ money($summary['spent'], false) }}</span></li>
                </ul>
            </div>

            <div class="card">
                <div class="card-header py-3">Manage account</div>
                <div class="card-body">
                    @if($isSelf)
                        <p class="text-secondary mb-0">This is your own account. You cannot block it, change its role or delete it here.</p>
                    @else
                        <form method="POST" action="{{ route('admin.users.active', $user) }}" class="mb-3"
                              onsubmit="return confirm('{{ $user->is_active ? 'Block this account? The user will be signed out and cannot log in.' : 'Allow this user to log in again?' }}');">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn w-100 {{ $user->is_active ? 'btn-outline-danger' : 'btn-success' }}">
                                {{ $user->is_active ? 'Block account' : 'Unblock account' }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.users.role', $user) }}" class="mb-3">
                            @csrf @method('PATCH')
                            <label for="role" class="form-label small text-secondary">Role</label>
                            <div class="input-group">
                                <select name="role" id="role" class="form-select">
                                    <option value="user" @selected($user->role === 'user')>Customer</option>
                                    <option value="admin" @selected($user->role === 'admin')>Administrator</option>
                                </select>
                                <button type="submit" class="btn btn-primary">Save</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                              onsubmit="return confirm('Delete this account permanently? This cannot be undone.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-link text-danger text-decoration-none p-0"
                                    @disabled($summary['orders'] > 0)>Delete account</button>
                            @if($summary['orders'] > 0)
                                <div class="form-text">Accounts with bookings cannot be deleted. Block the account instead.</div>
                            @endif
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header py-3">Booking history</div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th class="ps-3">Order</th>
                                <th>Tickets</th>
                                <th>Status</th>
                                <th class="num">Total</th>
                                <th class="pe-3">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                            <tr>
                                <td class="ps-3">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->order_code }}</a>
                                </td>
                                <td>
                                    @foreach($order->items as $item)
                                        <div>{{ $item->quantity }} × {{ $item->ticketType->name ?? 'Ticket' }} — {{ Str::limit($item->event->title ?? 'Event removed', 34) }}</div>
                                    @endforeach
                                </td>
                                <td><span class="badge {{ $badges[$order->status] ?? 'text-bg-secondary' }}">{{ $order->statusLabel() }}</span></td>
                                <td class="num">{{ money($order->total_price) }}</td>
                                <td class="pe-3 text-nowrap">{{ $order->created_at->format('d M Y') }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-secondary py-5">This user has not booked anything yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($orders->hasPages())
                <div class="card-footer bg-white py-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
