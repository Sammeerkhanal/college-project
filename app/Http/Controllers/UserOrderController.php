<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\Request;

class UserOrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['items.event', 'items.ticketType', 'payment', 'tickets'])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $this->authorizeOwner($order);

        $order->load(['items.event', 'items.ticketType', 'payment', 'tickets.event', 'tickets.ticketType']);

        return view('orders.show', compact('order'));
    }

    /** Cancel an order that has not been paid yet. */
    public function cancel(Order $order, OrderService $orders)
    {
        $this->authorizeOwner($order);

        try {
            $orders->cancel($order);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Your order has been cancelled.');
    }

    /** Ask for a refund on a paid order. An administrator reviews the request. */
    public function requestRefund(Request $request, Order $order, OrderService $orders)
    {
        $this->authorizeOwner($order);

        $data = $request->validate([
            'refund_reason' => 'required|string|min:5|max:500',
        ], [
            'refund_reason.required' => 'Please tell us why you want a refund.',
        ]);

        try {
            $orders->requestRefund($order, $data['refund_reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Refund requested. We will review it shortly.');
    }

    private function authorizeOwner(Order $order): void
    {
        abort_if($order->user_id !== auth()->id(), 403);
    }
}
