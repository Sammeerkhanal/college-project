{{-- Shared setup for admin pages built with Bootstrap. --}}
@push('framework')
    @vite('resources/css/bootstrap.css')
@endpush

<style>
    .bs-admin { --bs-primary: #2563eb; --bs-primary-rgb: 37, 99, 235; font-size: 14px; }
    .bs-admin .card { border-color: #e5e7eb; border-radius: 14px; }
    .bs-admin .card-header { background: #fff; border-bottom-color: #f0f0f0; font-weight: 600; border-radius: 14px 14px 0 0; }
    .bs-admin .table { --bs-table-bg: transparent; margin-bottom: 0; }
    .bs-admin .table thead th {
        font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;
        color: #6b7280; font-weight: 600; background: #f9fafb; white-space: nowrap;
    }
    .bs-admin .table td { vertical-align: middle; }
    .bs-admin .stat-tile .stat-number { font-family: 'DM Sans', sans-serif; font-size: 26px; font-weight: 700; line-height: 1.1; color: #111827; }
    .bs-admin .stat-tile .stat-caption { font-size: 12.5px; color: #6b7280; }
    .bs-admin .btn-primary {
        --bs-btn-bg: #2563eb; --bs-btn-border-color: #2563eb;
        --bs-btn-hover-bg: #1d4ed8; --bs-btn-hover-border-color: #1d4ed8;
        --bs-btn-active-bg: #1d4ed8; --bs-btn-active-border-color: #1d4ed8;
    }
    .bs-admin .avatar {
        width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
        background: linear-gradient(135deg, #2563eb, #06b6d4); color: #fff;
        display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px;
    }
    .bs-admin .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .bs-admin .pagination { margin-bottom: 0; }
</style>
