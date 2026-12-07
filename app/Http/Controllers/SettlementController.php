<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Setting;
use App\Services\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettlementController extends Controller
{
    /**
     * Tampilkan halaman Tutup Kasir (Settlement Shift).
     */
    public function index(Request $request): View
    {
        $data = $this->buildSettlementData();
        $data['isPrint'] = $request->boolean('print', false);

        return view('settlement.index', $data);
    }

    /**
     * Unduh bukti Settlement Shift (Tutup Kasir) dalam format Excel (.xlsx).
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $data = $this->buildSettlementData();
        $cashierName = $request->user()?->name ?? 'Kasir Utama';
        $today = Carbon::today();

        $rows = [];
        $rows[] = [
            SimpleXlsxWriter::text("BUKTI SETTLEMENT SHIFT — {$data['storeName']}", SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
            SimpleXlsxWriter::text('', SimpleXlsxWriter::STYLE_TITLE),
        ];
        $rows[] = [];

        // A. Identitas Shift & Toko
        $rows[] = [SimpleXlsxWriter::text('IDENTITAS SHIFT & TOKO', SimpleXlsxWriter::STYLE_SECTION)];
        $rows[] = [
            SimpleXlsxWriter::text('Nama Kafe', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::text($data['storeName']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Alamat', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::text($data['storeAddress']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Kasir Bertugas', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::text($cashierName),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Tanggal Settlement', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::text($today->format('d/m/Y')),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Waktu Cetak / Export', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::text(now()->format('d/m/Y H:i').' WIB'),
        ];
        $rows[] = [];

        // B. Ringkasan Pembayaran Tunai & QRIS, Pemasukan Kotor/Bersih, & Pembatalan
        $rows[] = [SimpleXlsxWriter::text('RINGKASAN PEMBAYARAN & REKONSILIASI SHIFT', SimpleXlsxWriter::STYLE_SECTION)];
        $rows[] = [
            SimpleXlsxWriter::text('Keterangan', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Jumlah Transaksi', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Total Nominal', SimpleXlsxWriter::STYLE_TABLE_HEADER),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Tunai (Laci Kasir)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['cashCount']),
            SimpleXlsxWriter::currency((float) $data['cashTotal']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('QRIS (Rekening / E-Wallet)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['qrisCount']),
            SimpleXlsxWriter::currency((float) $data['qrisTotal']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Pemasukan Kotor (Sebelum Pembatalan)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['totalPaidOrders'] + $data['cancelledCount']),
            SimpleXlsxWriter::currency($data['grossRevenue']),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Pemasukan Bersih (Omset Lunas)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['totalPaidOrders']),
            SimpleXlsxWriter::currency($data['netRevenue'], SimpleXlsxWriter::STYLE_CURRENCY_NET),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Pesanan Dibatalkan (Total)', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['cancelledCount']),
            SimpleXlsxWriter::currency((float) $data['cancelledTotal'], SimpleXlsxWriter::STYLE_CURRENCY_CANCELLED),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Pesanan Dibatalkan — Tunai', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['cancelledCashCount']),
            SimpleXlsxWriter::currency((float) $data['cancelledCashTotal'], SimpleXlsxWriter::STYLE_CURRENCY_CANCELLED),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Pesanan Dibatalkan — QRIS', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['cancelledQrisCount']),
            SimpleXlsxWriter::currency((float) $data['cancelledQrisTotal'], SimpleXlsxWriter::STYLE_CURRENCY_CANCELLED),
        ];
        $rows[] = [
            SimpleXlsxWriter::text('Total Produk Terjual', SimpleXlsxWriter::STYLE_LABEL),
            SimpleXlsxWriter::number($data['totalItemsSold']),
            SimpleXlsxWriter::text('-'),
        ];
        $rows[] = [];

        // C. Daftar Transaksi Sesi Settlement
        $rows[] = [SimpleXlsxWriter::text('DAFTAR TRANSAKSI SHIFT HARI INI', SimpleXlsxWriter::STYLE_SECTION)];
        $rows[] = [
            SimpleXlsxWriter::text('No. Order', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Waktu (WIB)', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Kasir', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Pelanggan', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Tipe / Meja', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Metode Bayar', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Nominal', SimpleXlsxWriter::STYLE_TABLE_HEADER),
            SimpleXlsxWriter::text('Status', SimpleXlsxWriter::STYLE_TABLE_HEADER),
        ];

        foreach ($data['todayOrders'] as $order) {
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
                SimpleXlsxWriter::currency((float) $order->total_amount, $amountStyle),
                SimpleXlsxWriter::text($statusText),
            ];
        }

        if ($data['todayOrders']->isEmpty()) {
            $rows[] = [SimpleXlsxWriter::text('Belum ada transaksi pada shift hari ini.')];
        }

        $writer = new SimpleXlsxWriter;
        $writer->addSheet('Bukti Settlement', $rows, [32, 22, 20, 22, 22, 16, 18, 15]);

        return $writer->download('settlement-kasir-'.$today->format('Y-m-d').'.xlsx');
    }

    /**
     * Kumpulkan data rekap settlement hari ini untuk halaman web dan export Excel.
     *
     * @return array<string, mixed>
     */
    protected function buildSettlementData(): array
    {
        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();

        // Query pesanan lunas hari ini
        $paidOrdersQuery = Order::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('payment_status', 'paid');

        // Statistik Utama Hari Ini
        $totalRevenue = (clone $paidOrdersQuery)->sum('total_amount');
        $totalPaidOrders = (clone $paidOrdersQuery)->count();
        $averageOrderValue = $totalPaidOrders > 0 ? ($totalRevenue / $totalPaidOrders) : 0;

        // Total Produk Terjual Hari Ini
        $totalItemsSold = (int) OrderDetail::whereHas('order', function ($query) use ($todayStart, $todayEnd): void {
            $query->whereBetween('created_at', [$todayStart, $todayEnd])
                ->where('payment_status', 'paid');
        })->sum('quantity');

        // Rincian Metode Pembayaran (Tunai & QRIS)
        $cashOrders = (clone $paidOrdersQuery)->where('payment_method', 'cash');
        $cashTotal = (clone $cashOrders)->sum('total_amount');
        $cashCount = (clone $cashOrders)->count();

        $qrisOrders = (clone $paidOrdersQuery)->where('payment_method', 'qris');
        $qrisTotal = (clone $qrisOrders)->sum('total_amount');
        $qrisCount = (clone $qrisOrders)->count();

        // Ringkasan Pesanan Dibatalkan Hari Ini (catatan pendukung rekonsiliasi shift)
        $cancelledOrdersQuery = Order::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('payment_status', 'cancelled');

        $cancelledCount = (clone $cancelledOrdersQuery)->count();
        $cancelledTotal = (clone $cancelledOrdersQuery)->sum('total_amount');
        $cancelledCashCount = (clone $cancelledOrdersQuery)->where('payment_method', 'cash')->count();
        $cancelledCashTotal = (clone $cancelledOrdersQuery)->where('payment_method', 'cash')->sum('total_amount');
        $cancelledQrisCount = (clone $cancelledOrdersQuery)->where('payment_method', 'qris')->count();
        $cancelledQrisTotal = (clone $cancelledOrdersQuery)->where('payment_method', 'qris')->sum('total_amount');

        // Ringkasan Pendapatan Bersih & Pendapatan Kotor
        $netRevenue = (float) $totalRevenue;
        $grossRevenue = $netRevenue + (float) $cancelledTotal;

        // Rincian Menu yang Berhasil Terjual Hari Ini
        $soldMenus = OrderDetail::select(
            'menu_id',
            DB::raw('SUM(quantity) as total_qty'),
            DB::raw('SUM(subtotal) as total_sales'),
            DB::raw('AVG(unit_price) as avg_price')
        )
            ->whereHas('order', function ($query) use ($todayStart, $todayEnd): void {
                $query->whereBetween('created_at', [$todayStart, $todayEnd])
                    ->where('payment_status', 'paid');
            })
            ->with(['menu.category'])
            ->groupBy('menu_id')
            ->orderByDesc('total_qty')
            ->get();

        // Daftar seluruh transaksi hari ini (untuk rekonsiliasi Excel)
        $todayOrders = Order::with(['user', 'cafeTable'])
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->orderBy('created_at', 'asc')
            ->orderBy('order_number', 'asc')
            ->get();

        // Informasi Toko
        $storeName = Setting::get('store_name', "d'nale caffe");
        $storeAddress = Setting::get('store_address', 'Jl. Merdeka No. 12, Bandung') ?: 'Jl. Merdeka No. 12, Bandung';
        $storePhone = Setting::get('store_phone', '0812-3456-7890') ?: '0812-3456-7890';

        return compact(
            'totalRevenue',
            'netRevenue',
            'grossRevenue',
            'totalPaidOrders',
            'totalItemsSold',
            'averageOrderValue',
            'cashTotal',
            'cashCount',
            'qrisTotal',
            'qrisCount',
            'cancelledCount',
            'cancelledTotal',
            'cancelledCashCount',
            'cancelledCashTotal',
            'cancelledQrisCount',
            'cancelledQrisTotal',
            'soldMenus',
            'todayOrders',
            'storeName',
            'storeAddress',
            'storePhone'
        );
    }
}
