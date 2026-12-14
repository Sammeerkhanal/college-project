@extends('layouts.admin')

@section('title', 'Users')

@section('content')
@include('admin.partials.bootstrap')

<div class="bs-admin">

    <div class="row g-3 mb-4">
        @foreach([
            ['Total accounts', $stats['total']],
            ['Administrators', $stats['admins']],
            ['Blocked', $stats['blocked']],
            ['Joined in last 30 days', $stats['new']],
        ] as [$label, $value])
        <div class="col-6 col-xl-3">
            <div class="card stat-tile h-100">
                <div class="card-body">
                    <div class="stat-number">{{ number_format($value) }}</div>
                    <div class="stat-caption">{{ $label }}</div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header py-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control"
                           placeholder="Search by name or email" aria-label="Search users">
                </div>
                <div class="col-6 col-md-2">
                    <select name="role" class="form-select" aria-label="Role">
                        <option value="">All roles</option>
                        <option value="user" @selected(request('role') === 'user')>Customers</option>
                        <option value="admin" @selected(request('role') === 'admin')>Admins</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select" aria-label="Status">
                        <option value="">Any status</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="blocked" @selected(request('status') === 'blocked')>Blocked</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">Filter</button>
                    @if(request()->hasAny(['search', 'role', 'status']))
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th class="ps-3">User</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="num">Orders</th>
                        <th class="num">Spent</th>
                        <th>Joined</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    @php $isSelf = $user->id === auth('admin')->id(); @endphp
                    <tr>
                        <td class="ps-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                                <div>
                                    <a href="{{ route('admin.users.show', $user) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ $user->name }}
                                    </a>
                                    @if($isSelf)<span class="badge text-bg-light border ms-1">You</span>@endif
                                    <div class="text-secondary small">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $user->role === 'admin' ? 'text-bg-primary' : 'text-bg-light border' }}">
                                {{ $user->role === 'admin' ? 'Admin' : 'Customer' }}
                            </span>
                        </td>
                        <td>
                            @if(! $user->is_active)
                                <span class="badge text-bg-danger">Blocked</span>
                            @elseif(! $user->email_verified_at)
                                <span class="badge text-bg-warning">Unverified</span>
                            @else
                                <span class="badge text-bg-success">Active</span>
                            @endif
                        </td>
                        <td class="num">{{ $user->orders_count }}</td>
                        <td class="num">{{ money($user->spent, false) }}</td>
                        <td class="text-nowrap">{{ $user->created_at->format('d M Y') }}</td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            @unless($isSelf)
                            <form method="POST" action="{{ route('admin.users.active', $user) }}" class="d-inline"
                                  onsubmit="return confirm('{{ $user->is_active ? 'Block' : 'Unblock' }} {{ addslashes($user->name) }}?');">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-sm {{ $user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                    {{ $user->is_active ? 'Block' : 'Unblock' }}
                                </button>
                            </form>
                            @endunless
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">No users match these filters.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $users->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>
@endsection
