<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboardAdmin', [
            'events'             => Event::latest()->paginate(20),
            'totalEvents'        => Event::count(),
            'totalRegistrations' => Ticket::where('status', '!=', 'cancelled')->count(),
            'upcomingEvents'     => Event::where('event_date', '>=', now())->count(),
            'soldOutEvents'      => Event::where('available_quota', '<=', 0)->count(),
            'totalRevenue'       => Order::whereIn('status', ['paid', 'refund_requested'])->sum('total_price'),
            'totalUsers'         => User::where('role', 'user')->count(),
            'refundRequests'     => Order::where('status', 'refund_requested')->count(),
        ]);
    }
}
