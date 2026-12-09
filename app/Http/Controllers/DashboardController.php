<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Daily sales: last 14 days
        $dayStart = today()->subDays(13);
        $dayRows = Payment::query()
            ->selectRaw('DATE(paid_at) as k, SUM(amount) as total')
            ->where('paid_at', '>=', $dayStart->copy()->startOfDay())
            ->groupByRaw('DATE(paid_at)')
            ->pluck('total', 'k');

        $dailyLabels = [];
        $dailyValues = [];
        for ($i = 0; $i < 14; $i++) {
            $day = $dayStart->copy()->addDays($i);
            $dailyLabels[] = $day->format('M j');
            $dailyValues[] = round((float) ($dayRows[$day->toDateString()] ?? 0), 2);
        }

        // Monthly sales: last 12 months
        $monthStart = today()->startOfMonth()->subMonths(11);
        $monthRows = Payment::query()
            ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') as k, SUM(amount) as total")
            ->where('paid_at', '>=', $monthStart)
            ->groupByRaw("DATE_FORMAT(paid_at, '%Y-%m')")
            ->pluck('total', 'k');

        $monthlyLabels = [];
        $monthlyValues = [];
        for ($i = 0; $i < 12; $i++) {
            $month = $monthStart->copy()->addMonths($i);
            $monthlyLabels[] = $month->format('M Y');
            $monthlyValues[] = round((float) ($monthRows[$month->format('Y-m')] ?? 0), 2);
        }

        $stock = Inventory::forActiveProducts();

        return view('dashboard', [
            'customers' => Customer::count(),
            'orders' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'completed' => Order::where('status', 'completed')->count(),
            'totalSales' => Payment::sum('amount'),
            'todaySales' => Payment::whereDate('paid_at', today())->sum('amount'),
            'filled' => (clone $stock)->where('type', 'filled')->sum('quantity'),
            'empty' => (clone $stock)->where('type', 'empty')->sum('quantity'),
            'lowStock' => Inventory::lowStock()->orderBy('name')->get(),
            'recent' => Order::with('customer')->latest()->limit(8)->get(),
            'dailyLabels' => $dailyLabels,
            'dailyValues' => $dailyValues,
            'monthlyLabels' => $monthlyLabels,
            'monthlyValues' => $monthlyValues,
        ]);
    }
}
