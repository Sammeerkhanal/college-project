<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    /** Order statuses that count as money earned. */
    private const SOLD = ['paid', 'refund_requested'];

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        return view('admin.reports.index', $this->build($from, $to) + compact('from', 'to'));
    }

    /** Download the per-event sales table as a CSV file. */
    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = $this->build($from, $to)['byEvent'];

        $filename = 'sales-report-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Event', 'Category', 'Event date', 'Orders', 'Tickets sold', 'Revenue (NPR)']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['title'],
                    category_label($row['category']),
                    $row['event_date']?->format('Y-m-d H:i'),
                    $row['orders'],
                    $row['tickets'],
                    $row['revenue'],
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => 'nullable|date',
            'to'   => 'nullable|date',
        ]);

        $to   = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : now()->endOfDay();
        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : $to->copy()->subDays(29)->startOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    private function build(Carbon $from, Carbon $to): array
    {
        $orders = Order::whereBetween('created_at', [$from, $to])->get(['id', 'status', 'total_price', 'created_at']);
        $sold   = $orders->whereIn('status', self::SOLD);

        $items = OrderItem::with(['event', 'ticketType'])
            ->whereIn('order_id', $sold->pluck('id'))
            ->get();

        $summary = [
            'revenue'       => (int) $sold->sum('total_price'),
            'orders'        => $orders->count(),
            'paid_orders'   => $sold->count(),
            'tickets'       => (int) $items->sum('quantity'),
            'pending'       => $orders->where('status', 'pending')->count(),
            'cancelled'     => $orders->where('status', 'cancelled')->count(),
            'refunded'      => $orders->where('status', 'refunded')->count(),
            'refund_amount' => (int) $orders->where('status', 'refunded')->sum('total_price'),
        ];

        $byEvent = $items->groupBy('event_id')->map(function (Collection $group) {
            $event = $group->first()->event;

            return [
                'title'      => $event->title ?? 'Deleted event',
                'category'   => $event->category ?? null,
                'event_date' => $event->event_date ?? null,
                'orders'     => $group->pluck('order_id')->unique()->count(),
                'tickets'    => (int) $group->sum('quantity'),
                'revenue'    => (int) $group->sum('subtotal'),
            ];
        })->sortByDesc('revenue')->values();

        $byCategory = $byEvent->groupBy('category')->map(fn (Collection $group, $category) => [
            'category' => $category,
            'events'   => $group->count(),
            'tickets'  => $group->sum('tickets'),
            'revenue'  => $group->sum('revenue'),
        ])->sortByDesc('revenue')->values();

        $daily = $sold->groupBy(fn ($order) => $order->created_at->format('Y-m-d'))
            ->map(fn (Collection $group, $day) => [
                'day'     => Carbon::parse($day),
                'orders'  => $group->count(),
                'revenue' => (int) $group->sum('total_price'),
            ])->sortKeysDesc()->values();

        return compact('summary', 'byEvent', 'byCategory', 'daily');
    }
}
