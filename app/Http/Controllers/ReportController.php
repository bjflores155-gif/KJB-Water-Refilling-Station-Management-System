<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $period = in_array($request->query('period'), ['daily', 'weekly', 'monthly', 'annual'], true)
            ? $request->query('period')
            : 'daily';

        $date = $request->query('date');
        $anchor = ($date && strtotime((string) $date)) ? Carbon::parse($date) : today();

        [$start, $end, $label] = match ($period) {
            'daily' => [$anchor->copy()->startOfDay(), $anchor->copy()->endOfDay(), $anchor->format('l, F j, Y')],
            'weekly' => [
                $anchor->copy()->startOfWeek(), $anchor->copy()->endOfWeek(),
                'Week of '.$anchor->copy()->startOfWeek()->format('M j').' to '.$anchor->copy()->endOfWeek()->format('M j, Y'),
            ],
            'monthly' => [$anchor->copy()->startOfMonth(), $anchor->copy()->endOfMonth(), $anchor->format('F Y')],
            'annual' => [$anchor->copy()->startOfYear(), $anchor->copy()->endOfYear(), 'Year '.$anchor->format('Y')],
        };

        $payments = Payment::whereBetween('paid_at', [$start, $end]);
        $orders = Order::whereBetween('created_at', [$start, $end]);

        $summary = [
            'sales' => (float) (clone $payments)->sum('amount'),
            'cash' => (float) (clone $payments)->where('method', 'cash')->sum('amount'),
            'gcash' => (float) (clone $payments)->where('method', 'gcash')->sum('amount'),
            'payment_count' => (clone $payments)->count(),
            'orders' => (clone $orders)->where('status', '!=', 'cancelled')->count(),
            'orders_value' => (float) (clone $orders)->where('status', '!=', 'cancelled')->sum('total_amount'),
            'completed' => (clone $orders)->where('status', 'completed')->count(),
            'cancelled' => (clone $orders)->where('status', 'cancelled')->count(),
        ];

        $bestSellers = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', '!=', 'cancelled')
            ->whereBetween('orders.created_at', [$start, $end])
            ->selectRaw('products.name as name, SUM(order_items.quantity) as units, SUM(order_items.subtotal) as revenue')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('units')
            ->limit(10)
            ->get();

        $rows = [];
        $transactions = collect();

        if ($period === 'daily') {
            $transactions = Payment::with(['order.customer', 'user'])
                ->whereBetween('paid_at', [$start, $end])
                ->orderBy('paid_at')
                ->get();
        } else {
            $byMonth = $period === 'annual';
            $payExpr = $byMonth ? "DATE_FORMAT(paid_at, '%Y-%m')" : 'DATE(paid_at)';
            $ordExpr = $byMonth ? "DATE_FORMAT(created_at, '%Y-%m')" : 'DATE(created_at)';

            $payRows = Payment::query()
                ->selectRaw("{$payExpr} as k, COUNT(*) as n, SUM(amount) as total")
                ->whereBetween('paid_at', [$start, $end])
                ->groupByRaw($payExpr)
                ->get()->keyBy('k');

            $ordRows = Order::query()
                ->selectRaw("{$ordExpr} as k, COUNT(*) as n, SUM(total_amount) as total")
                ->where('status', '!=', 'cancelled')
                ->whereBetween('created_at', [$start, $end])
                ->groupByRaw($ordExpr)
                ->get()->keyBy('k');

            $buckets = $byMonth
                ? CarbonPeriod::create($start->copy()->startOfMonth(), '1 month', $end)
                : CarbonPeriod::create($start->copy()->startOfDay(), $end);

            foreach ($buckets as $bucket) {
                $key = $byMonth ? $bucket->format('Y-m') : $bucket->toDateString();
                $rows[] = [
                    'label' => $byMonth ? $bucket->format('F Y') : $bucket->format('D, M j'),
                    'orders' => (int) ($ordRows[$key]->n ?? 0),
                    'orders_value' => (float) ($ordRows[$key]->total ?? 0),
                    'payments' => (int) ($payRows[$key]->n ?? 0),
                    'sales' => (float) ($payRows[$key]->total ?? 0),
                ];
            }
        }

        return view('reports.index', [
            'period' => $period,
            'date' => $anchor->toDateString(),
            'label' => $label,
            'summary' => $summary,
            'bestSellers' => $bestSellers,
            'rows' => $rows,
            'transactions' => $transactions,
        ]);
    }
}
