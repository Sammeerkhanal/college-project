<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Simulated checkout. No payment gateway is contacted and no money moves:
 * choosing a method and confirming marks the order as paid.
 */
class PaymentController extends Controller
{
    public function show(Order $order)
    {
        abort_if($order->user_id !== auth()->id(), 403);

        if ($order->status !== 'pending') {
            return redirect()->route('orders.show', $order);
        }

        $order->load(['items.event', 'items.ticketType']);

        return view('orders.pay', [
            'order'   => $order,
            'methods' => config('sajilo.payment_methods'),
        ]);
    }

    public function pay(Request $request, Order $order, OrderService $orders)
    {
        abort_if($order->user_id !== auth()->id(), 403);

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(config('sajilo.payment_methods')))],
        ], [
            'payment_method.required' => 'Please choose a payment method.',
        ]);

        try {
            $orders->markPaid($order, $data['payment_method']);
        } catch (DomainException $e) {
            return redirect()->route('orders.show', $order)->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Payment successful! Your e-tickets are ready.');
    }
}
