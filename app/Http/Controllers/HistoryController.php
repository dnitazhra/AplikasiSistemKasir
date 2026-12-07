<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    /**
     * Tampilkan halaman riwayat transaksi (lunas dan dibatalkan) khusus hari ini.
     */
    public function index(Request $request): View
    {
        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();

        $search = trim((string) $request->query('search', ''));
        $paymentMethod = $request->query('payment_method');
        $statusFilter = $request->query('status', 'all');

        // Query pesanan lunas hari ini (untuk omzet bersih / metrik valid)
        $paidQuery = Order::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('payment_status', 'paid');

        // Query pesanan dibatalkan hari ini (catatan jejak pembatalan)
        $cancelledQuery = Order::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('payment_status', 'cancelled');

        // Statistik Ringkasan Hari Ini (hanya menghitung transaksi lunas/valid)
        $totalPaidOrders = (clone $paidQuery)->count();
        $totalRevenue = (clone $paidQuery)->sum('total_amount');
        $totalItemsSold = (int) OrderDetail::whereHas('order', function ($query) use ($todayStart, $todayEnd) {
            $query->whereBetween('created_at', [$todayStart, $todayEnd])
                ->where('payment_status', 'paid');
        })->sum('quantity');

        $totalCancelledOrders = (clone $cancelledQuery)->count();
        $totalCancelledAmount = (clone $cancelledQuery)->sum('total_amount');

        // Query tabel riwayat pesanan hari ini (tampilkan lunas & dibatalkan)
        $ordersQuery = Order::whereBetween('created_at', [$todayStart, $todayEnd])
            ->whereIn('payment_status', ['paid', 'cancelled'])
            ->with(['user', 'cafeTable', 'orderDetails.menu']);

        if (in_array($statusFilter, ['paid', 'cancelled'], true)) {
            $ordersQuery->where('payment_status', $statusFilter);
        }

        if ($search !== '') {
            $ordersQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        if ($paymentMethod && in_array($paymentMethod, ['cash', 'qris'], true)) {
            $ordersQuery->where('payment_method', $paymentMethod);
        }

        $orders = $ordersQuery->orderBy('created_at', 'asc')
            ->orderBy('order_number', 'asc')
            ->paginate(15)
            ->withQueryString();

        return view('history.index', compact(
            'orders',
            'totalPaidOrders',
            'totalItemsSold',
            'totalRevenue',
            'totalCancelledOrders',
            'totalCancelledAmount',
            'search',
            'paymentMethod',
            'statusFilter'
        ));
    }
}
