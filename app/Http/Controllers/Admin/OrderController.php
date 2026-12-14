<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user', 'items.event', 'items.ticketType', 'payment'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%$search%")
                  ->orWhereHas('user', function ($u) use ($search) {
                      $u->where('name', 'like', "%$search%")
                        ->orWhere('email', 'like', "%$search%");
                  });
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        $stats = [
            'total'     => Order::count(),
            'pending'   => Order::where('status', 'pending')->count(),
            'paid'      => Order::where('status', 'paid')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
            'refunds'   => Order::where('status', 'refund_requested')->count(),
            'refunded'  => Order::where('status', 'refunded')->count(),
            'revenue'   => Order::whereIn('status', ['paid', 'refund_requested'])->sum('total_price'),
        ];

        return view('admin.orders.index', compact('orders', 'stats'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.event', 'items.ticketType', 'payment', 'tickets.event', 'tickets.ticketType']);

        return view('admin.orders.show', compact('order'));
    }

    /**
     * Move an order to a new status: confirm payment, cancel, refund,
     * or reject a refund request (back to paid).
     */
    public function updateStatus(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate([
            'action' => 'required|in:mark_paid,cancel,refund,reject_refund',
            'note'   => 'nullable|string|max:500',
        ]);

        try {
            $message = match ($data['action']) {
                'mark_paid'     => tap('Order marked as paid and tickets issued.', fn () => $orders->markPaid($order, 'manual')),
                'cancel'        => tap('Order cancelled and seats released.', fn () => $orders->cancel($order)),
                'refund'        => tap('Order refunded. Tickets are void and seats are back on sale.', fn () => $orders->refund($order, $data['note'] ?? null)),
                'reject_refund' => tap('Refund request rejected. The order stays paid.', fn () => $orders->rejectRefund($order, $data['note'] ?? null)),
            };
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }
}
