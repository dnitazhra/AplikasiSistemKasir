<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Services\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Tampilkan halaman laporan penjualan dan analitik transaksi.
     */
    public function index(Request $request): View
    {
        $data = $this->buildReportData($request);
        $isPrint = $request->boolean('print', false);

        /** @var Builder<Order> $ordersListQuery */
        $ordersListQuery = $data['ordersListQuery'];
        $orders = $isPrint ? $ordersListQuery->get() : $ordersListQuery->paginate(15)->withQueryString();

        unset($data['ordersListQuery']);

        return view('reports.index', array_merge($data, [
            'orders' => $orders,
            'isPrint' => $isPrint,
        ]));
    }

    /**
     * Unduh laporan penjualan Admin dalam format Excel (.xlsx) mengikuti filter aktif.
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $data = $this->buildReportData($request);

        /** @var Builder<Order> $ordersListQuery */
        $ordersListQuery = $data['ordersListQuery'];
        $orders = $ordersListQuery->get();

        /** @var Carbon $startDate */
        $startDate = $data['startDate'];
        /** @var Carbon $endDate */
        $endDate = $data['endDate'];

        $paymentMethodLabel = match ($data['paymentMethod']) {
            'cash' => 'Tunai (Cash)',
            'qris' => 'QRIS',
            default => 'Semua Metode',
        };
        $orderTypeLabel = match ($data['orderType']) {
            'dine_in' => 'Dine In',
            'take_away' => 'Take Away',
            default => 'Semua Tipe',
        };
        $paymentStatusLabel = match ($data['paymentStatus']) {
            'paid' => 'Lunas',
            'pending' => 'Menunggu',
            'failed' => 'Gagal',
            'cancelled' => 'Dibatalkan',
            default => 'Semua Status',
        };

        $rows = [];
        $rows[] = [
            SimpleXlsxWriter::text("LAPORAN PENJUALAN — d'nale caffe", SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
        ];
        $rows[] = [];

        // A. Informasi Periode & Filter
        $rows[] = [SimpleXlsxWriter::text('INFORMASI PERIODE & FILTER', SimpleXlsxWriter::STYLE_SECTION)];
        $rows[] = [
            SimpleXlsxWriter::text('Periode Laporan', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::text($startDate->format('d/m/Y').' s/d '.$endDate->format('d/m/Y')),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Metode Bayar', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::text($paymentMethodLabel),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Tipe Pesanan', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::text($orderTypeLabel),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Filter Status', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::text($paymentStatusLabel),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Waktu Unduh', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::text(now()->format('d/m/Y H:i').' WIB'),
        ];
        $rows[] = [];

        // B. Ringkasan Finansial
        $rows[] = [SimpleXlsxWriter::text('RINGKASAN FINANSIAL', SimpleXlsxWriter::STYLE_SECTION)];
        $rows[] = [
            SimpleXlsxWriter::text('Total Omzet (Lunas)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::currency($data['totalRevenue']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Total Transaksi Lunas', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['totalPaidOrders']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Rata-rata Transaksi', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::currency($data['averageOrderValue']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Pemasukan Kotor (Gross)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::currency($data['grossRevenue']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Pemasukan Bersih (Net)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::currency($data['netRevenue'], SimpleXlsxWriter::STYLE_CURRENCY_NET),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Pesanan Dibatalkan (Jumlah)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['cancelledOrdersCount']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Pesanan Dibatalkan (Nominal)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::currency($data['cancelledRevenue'], SimpleXlsxWriter::STYLE_CURRENCY_CANCELLED),
        ];
        $rows[] = [];

        // C. Rincian Kanal Pembayaran & Tipe Pesanan
        $rows[] = [SimpleXlsxWriter::text('RINCIAN KANAL PEMBAYARAN (LUNAS)', SimpleXlsxWriter::STYLE_SECTION)];
        $rows[] = [
            SimpleXlsxWriter::text('Kanal / Tipe', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Jumlah Transaksi', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Total Nominal', SimpleXlsxWriter::STYLE_TABLE_HEADER),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Tunai (Cash)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['cashOrdersCount']),
            SimpleXlsxWriter::currency($data['cashRevenue']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('QRIS Dinamis', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['qrisOrdersCount']),
            SimpleXlsxWriter::currency($data['qrisRevenue']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Dine In (Di Kafe)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['dineInCount']),
            SimpleXlsxWriter::text('-'),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Take Away', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['takeAwayCount']),
            SimpleXlsxWriter::text('-'),
        ];
        $rows[] = [];

        // D. Daftar Transaksi
        $rows[] = [SimpleXlsxWriter::text('DAFTAR TRANSAKSI PERIODE INI', SimpleXlsxWriter::STYLE_SECTION)];
        $rows[] = [
            SimpleXlsxWriter::text('No. Order', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Waktu (WIB)', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Kasir', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Pelanggan', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Tipe / Meja', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Metode Bayar', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Subtotal', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Total Bayar', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Status', SimpleXlsxWriter::STYLE_TABLE_HEADER),
        ];

        foreach ($orders as $order) {
            $typeText = $order->order_type === 'dine_in'
                ? 'Dine In'.($order->cafeTable ? ' ('.$order->cafeTable->table_number.')' : '')
                : 'Take Away';

            $statusText = match ($order->payment_status) {
                'paid' => 'Lunas',
                'cancelled' => 'Dibatalkan',
                'pending' => 'Menunggu',
                default => ucfirst((string) $order->payment_status),
            };

            $amountStyle = $order->payment_status === 'cancelled'
                ? SimpleXlsxWriter::STYLE_CURRENCY_CANCELLED
                : SimpleXlsxWriter::STYLE_CURRENCY;

            $rows[] = [
                SimpleXlsxWriter::text('#'.$order->order_number),
                SimpleXlsxWriter::text($order->created_at->format('d/m/Y H:i').' WIB'),
                SimpleXlsxWriter::text($order->user?->name ?? 'Kasir'),
                SimpleXlsxWriter::text($order->customer_name ?: 'Pelanggan Umum'),
                SimpleXlsxWriter::text($typeText),
                SimpleXlsxWriter::text(strtoupper((string) $order->payment_method)),
                SimpleXlsxWriter::currency((float) $order->subtotal, $amountStyle),
                SimpleXlsxWriter::currency((float) $order->total_amount, $amountStyle),
                SimpleXlsxWriter::text($statusText),
            ];
        }

        if ($orders->isEmpty()) {
            $rows[] = [SimpleXlsxWriter::text('Tidak ada transaksi pada periode dan filter yang dipilih.')];
        }

        $writer = new SimpleXlsxWriter;
        $writer->addSheet('Laporan Penjualan', $rows, [28, 22, 18, 22, 22, 16, 18, 18, 15]);

        return $writer->download('laporan-penjualan-'.$startDate->format('Y-m-d').'.xlsx');
    }

    /**
     * Kumpulkan data laporan penjualan terfilter untuk halaman web & export Excel.
     *
     * @return array<string, mixed>
     */
    protected function buildReportData(Request $request): array
    {
        $preset = $request->query('preset', 'today');
        $now = Carbon::now();

        // Tentukan rentang tanggal berdasarkan filter atau preset
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = Carbon::parse($request->query('start_date'))->startOfDay();
            $endDate = Carbon::parse($request->query('end_date'))->endOfDay();
            $preset = 'custom';
        } else {
            switch ($preset) {
                case 'yesterday':
                    $startDate = Carbon::yesterday()->startOfDay();
                    $endDate = Carbon::yesterday()->endOfDay();
                    break;
                case '7_days':
                    $startDate = $now->copy()->subDays(6)->startOfDay();
                    $endDate = $now->copy()->endOfDay();
                    break;
                case 'this_month':
                    $startDate = $now->copy()->startOfMonth();
                    $endDate = $now->copy()->endOfMonth();
                    break;
                case 'all_time':
                    $startDate = Carbon::create(2020, 1, 1);
                    $endDate = $now->copy()->endOfDay();
                    break;
                case 'today':
                default:
                    $preset = 'today';
                    $startDate = $now->copy()->startOfDay();
                    $endDate = $now->copy()->endOfDay();
                    break;
            }
        }

        $paymentMethod = $request->query('payment_method');
        $paymentStatus = $request->query('payment_status', 'all');
        $orderType = $request->query('order_type');

        // Query dasar order sesuai rentang tanggal, metode bayar, dan tipe pesanan
        $filteredPeriodQuery = Order::whereBetween('created_at', [$startDate, $endDate]);

        if ($paymentMethod && in_array($paymentMethod, ['cash', 'qris'], true)) {
            $filteredPeriodQuery->where('payment_method', $paymentMethod);
        }

        if ($orderType && in_array($orderType, ['dine_in', 'take_away'], true)) {
            $filteredPeriodQuery->where('order_type', $orderType);
        }

        $baseOrdersQuery = clone $filteredPeriodQuery;
        if ($paymentStatus && in_array($paymentStatus, ['paid', 'pending', 'failed', 'cancelled'], true)) {
            $baseOrdersQuery->where('payment_status', $paymentStatus);
        }

        // 1. Metrik Ringkasan (mengikuti rentang tanggal, metode bayar, & tipe pesanan aktif)
        $paidOrdersQuery = (clone $filteredPeriodQuery)->where('payment_status', 'paid');

        $totalRevenue = (float) (clone $paidOrdersQuery)->sum('total_amount');
        $totalPaidOrders = (clone $paidOrdersQuery)->count();
        $totalDiscountGiven = (float) (clone $paidOrdersQuery)->sum('discount_amount');

        $averageOrderValue = $totalPaidOrders > 0 ? ($totalRevenue / $totalPaidOrders) : 0;

        // Pemasukan Bersih, Pesanan Dibatalkan, & Pemasukan Kotor
        $cancelledOrdersQuery = (clone $filteredPeriodQuery)->where('payment_status', 'cancelled');
        $cancelledOrdersCount = (clone $cancelledOrdersQuery)->count();
        $cancelledRevenue = (float) (clone $cancelledOrdersQuery)->sum('total_amount');

        $netRevenue = $totalRevenue;
        $grossRevenue = $netRevenue + $cancelledRevenue;

        // Breakdown Metode Pembayaran (Paid)
        $cashRevenue = (clone $paidOrdersQuery)->where('payment_method', 'cash')->sum('total_amount');
        $cashOrdersCount = (clone $paidOrdersQuery)->where('payment_method', 'cash')->count();

        $qrisRevenue = (clone $paidOrdersQuery)->where('payment_method', 'qris')->sum('total_amount');
        $qrisOrdersCount = (clone $paidOrdersQuery)->where('payment_method', 'qris')->count();

        // Breakdown Tipe Pesanan
        $dineInCount = (clone $paidOrdersQuery)->where('order_type', 'dine_in')->count();
        $takeAwayCount = (clone $paidOrdersQuery)->where('order_type', 'take_away')->count();

        // 2. Menu Terlaris dalam Periode Ini
        $topMenus = OrderDetail::select(
            'menu_id',
            DB::raw('SUM(quantity) as total_sold'),
            DB::raw('SUM(subtotal) as total_sales')
        )
            ->whereHas('order', function ($query) use ($startDate, $endDate, $paymentMethod, $orderType): void {
                $query->whereBetween('created_at', [$startDate, $endDate])
                    ->where('payment_status', 'paid');

                if ($paymentMethod && in_array($paymentMethod, ['cash', 'qris'], true)) {
                    $query->where('payment_method', $paymentMethod);
                }

                if ($orderType && in_array($orderType, ['dine_in', 'take_away'], true)) {
                    $query->where('order_type', $orderType);
                }
            })
            ->with(['menu.category'])
            ->groupBy('menu_id')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();

        // 3. Daftar Transaksi (Orders)
        $ordersListQuery = (clone $baseOrdersQuery)
            ->with(['user', 'cafeTable', 'voucher', 'orderDetails.menu'])
            ->orderBy('created_at', 'asc')
            ->orderBy('order_number', 'asc');

        return compact(
            'startDate',
            'endDate',
            'preset',
            'paymentMethod',
            'paymentStatus',
            'orderType',
            'totalRevenue',
            'netRevenue',
            'grossRevenue',
            'cancelledOrdersCount',
            'cancelledRevenue',
            'totalPaidOrders',
            'totalDiscountGiven',
            'averageOrderValue',
            'cashRevenue',
            'cashOrdersCount',
            'qrisRevenue',
            'qrisOrdersCount',
            'dineInCount',
            'takeAwayCount',
            'topMenus',
            'ordersListQuery'
        );
    }
}
