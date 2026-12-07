@extends('layouts.app')

@section('title', 'Tutup Kasir (Settlement Shift)')

@section('page_title')
    <div class="flex items-center gap-2.5 flex-wrap">
        <span>Tutup Kasir (Settlement Shift)</span>
        <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-2xs">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
            Hari Ini
        </span>
    </div>
@endsection

@section('page_subtitle', 'Rekapitulasi setoran kasir dan rincian penjualan')

@section('header_actions')
    <div class="flex items-center gap-2.5 flex-wrap">
        {{-- Tombol Export Excel --}}
        <a href="{{ route('settlement.export') }}"
           class="inline-flex items-center gap-2 bg-[#D9A05B] hover:bg-[#C88A42] text-white px-4 py-2 rounded-xl text-xs font-semibold shadow-xs transition-all active:scale-95">
            <i class="fa-solid fa-file-excel"></i>
            <span>Export Excel</span>
        </a>

        @if(auth()->user()?->role === 'admin')
            {{-- Tombol Ke Laporan Penjualan --}}
            <a href="{{ route('reports.index') }}"
               class="inline-flex items-center gap-2 bg-white hover:bg-[#FAF6F0] text-[#3D231D] border border-[#EADBCE] hover:border-[#D9A05B] px-4 py-2 rounded-xl text-xs font-semibold shadow-xs transition-all active:scale-95">
                <i class="fa-solid fa-chart-line text-[#C88A42]"></i>
                <span>Ke Laporan Penjualan</span>
            </a>
        @endif
    </div>
@endsection

@section('content')
<div class="space-y-6 pt-1 pb-6">

    {{-- ─────────────────────────────────────────────── --}}
    {{-- 1. INFORMASI KASIR & TOKO (KARTU GELAP)         --}}
    {{-- ─────────────────────────────────────────────── --}}
    <div class="bg-gradient-to-r from-[#2A1713] via-[#3D231D] to-[#4A2E2B] rounded-2xl p-5 sm:p-6 text-white border border-[#5A3834] shadow-xl relative overflow-hidden">
        {{-- Background icon watermark --}}
        <div class="absolute -right-6 -bottom-6 text-white/[0.04] text-9xl pointer-events-none select-none">
            <i class="fa-solid fa-receipt"></i>
        </div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            {{-- Info Toko --}}
            <div class="space-y-2">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-[#C88A42] to-[#D9A05B] flex items-center justify-center text-white shadow-md">
                        <i class="fa-solid fa-mug-hot text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-extrabold tracking-wide text-white">{{ $storeName }}</h3>
                        <p class="text-xs text-[#D9A05B] font-medium tracking-wider uppercase">Artisan POS & Bar</p>
                    </div>
                </div>
                <div class="text-xs text-[#FAF6F0]/85 flex flex-wrap items-center gap-x-5 gap-y-1 pt-0.5">
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-location-dot text-[#D9A05B]"></i>
                        <span>{{ $storeAddress }}</span>
                    </span>
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-phone text-[#D9A05B]"></i>
                        <span>{{ $storePhone }}</span>
                    </span>
                </div>
            </div>

            {{-- Info Kasir Bertugas & Waktu --}}
            <div class="bg-white/10 backdrop-blur-xs rounded-xl p-4 border border-white/15 flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#D9A05B] text-white flex items-center justify-center font-bold text-base shadow-sm">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-[#D9A05B] font-bold uppercase tracking-wider">Kasir Bertugas:</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                Shift Bertugas
                            </span>
                        </div>
                        <p class="text-base font-extrabold text-white mt-0.5">{{ auth()->user()->name ?? 'Kasir Utama' }}</p>
                    </div>
                </div>

                <div class="sm:border-l sm:border-white/15 sm:pl-4 text-xs text-[#FAF6F0]/85">
                    <span class="block text-[11px] text-[#D9A05B] font-semibold">Waktu Settlement:</span>
                    <span class="font-bold text-white">{{ now()->translatedFormat('d F Y') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ─────────────────────────────────────────────── --}}
    {{-- 2. KARTU STATISTIK UTAMA (RINGKASAN)            --}}
    {{-- ─────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- Total Omset Lunas --}}
        <div class="bg-white rounded-2xl border border-[#EADBCE] p-5 shadow-xs hover:shadow-md transition-all flex items-center justify-between gap-3 h-full">
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-[#8A7A75] uppercase tracking-wide leading-snug">Total Omset Lunas</p>
                <h3 class="text-xl xl:text-2xl font-extrabold text-[#3D231D] mt-1 tracking-tight">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-emerald-600 font-semibold mt-1">
                    <i class="fa-solid fa-circle-check mr-0.5"></i> Uang masuk hari ini
                </p>
            </div>
            <div class="w-11 h-11 xl:w-12 xl:h-12 rounded-2xl bg-gradient-to-tr from-[#C88A42] to-[#D9A05B] text-white flex items-center justify-center text-lg xl:text-xl shadow-md shrink-0">
                <i class="fa-solid fa-money-bill-wave"></i>
            </div>
        </div>

        {{-- Total Transaksi --}}
        <div class="bg-white rounded-2xl border border-[#EADBCE] p-5 shadow-xs hover:shadow-md transition-all flex items-center justify-between gap-3 h-full">
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-[#8A7A75] uppercase tracking-wide leading-snug">Total Transaksi</p>
                <h3 class="text-xl xl:text-2xl font-extrabold text-[#3D231D] mt-1 tracking-tight">{{ number_format($totalPaidOrders) }}</h3>
                <p class="text-[11px] text-[#C88A42] font-semibold mt-1">
                    <i class="fa-solid fa-receipt mr-0.5"></i> Struk berhasil dibayar
                </p>
            </div>
            <div class="w-11 h-11 xl:w-12 xl:h-12 rounded-2xl bg-[#FDF6ED] border border-[#EADBCE] text-[#C88A42] flex items-center justify-center text-lg xl:text-xl shadow-2xs shrink-0">
                <i class="fa-solid fa-cart-shopping"></i>
            </div>
        </div>

        {{-- Produk Terjual --}}
        <div class="bg-white rounded-2xl border border-[#EADBCE] p-5 shadow-xs hover:shadow-md transition-all flex items-center justify-between gap-3 h-full">
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-[#8A7A75] uppercase tracking-wide leading-snug">Produk Terjual</p>
                <h3 class="text-xl xl:text-2xl font-extrabold text-[#3D231D] mt-1 tracking-tight">{{ number_format($totalItemsSold) }}</h3>
                <p class="text-[11px] text-amber-700 font-semibold mt-1">
                    <i class="fa-solid fa-boxes-stacked mr-0.5"></i> Total porsi/cup menu
                </p>
            </div>
            <div class="w-11 h-11 xl:w-12 xl:h-12 rounded-2xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center text-lg xl:text-xl shadow-2xs shrink-0">
                <i class="fa-solid fa-utensils"></i>
            </div>
        </div>

        {{-- Rata-Rata Transaksi --}}
        <div class="bg-white rounded-2xl border border-[#EADBCE] p-5 shadow-xs hover:shadow-md transition-all flex items-center justify-between gap-3 h-full">
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-[#8A7A75] uppercase tracking-wide leading-snug">Rata-Rata Transaksi</p>
                <h3 class="text-xl xl:text-2xl font-extrabold text-[#3D231D] mt-1 tracking-tight">Rp {{ number_format($averageOrderValue, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-blue-600 font-semibold mt-1">
                    <i class="fa-solid fa-scale-balanced mr-0.5"></i> Per pesanan pelanggan
                </p>
            </div>
            <div class="w-11 h-11 xl:w-12 xl:h-12 rounded-2xl bg-blue-50 border border-blue-200 text-blue-600 flex items-center justify-center text-lg xl:text-xl shadow-2xs shrink-0">
                <i class="fa-solid fa-calculator"></i>
            </div>
        </div>
    </div>

    {{-- ─────────────────────────────────────────────── --}}
    {{-- 2B. RINGKASAN PENDAPATAN KOTOR & BERSIH         --}}
    {{-- ─────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- Pendapatan Kotor --}}
        <div class="bg-white rounded-2xl border border-[#EADBCE] p-5 shadow-xs hover:shadow-md transition-all flex items-center justify-between gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <p class="text-xs font-bold text-[#8A7A75] uppercase tracking-wide">Pendapatan Kotor</p>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Gross</span>
                </div>
                <h3 class="text-2xl font-extrabold text-[#3D231D] mt-1.5 tracking-tight">Rp {{ number_format($grossRevenue, 0, ',', '.') }}</h3>
                <p class="text-xs text-[#8A7A75] font-medium mt-1">
                    Total nilai transaksi sebelum pembatalan
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center text-xl shadow-2xs shrink-0">
                <i class="fa-solid fa-sack-dollar"></i>
            </div>
        </div>

        {{-- Pendapatan Bersih --}}
        <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-xs hover:shadow-md transition-all flex items-center justify-between gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <p class="text-xs font-bold text-emerald-800 uppercase tracking-wide">Pendapatan Bersih</p>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Net</span>
                </div>
                <h3 class="text-2xl font-extrabold text-[#3D231D] mt-1.5 tracking-tight">Rp {{ number_format($netRevenue, 0, ',', '.') }}</h3>
                <p class="text-xs text-emerald-700 font-medium mt-1">
                    Omzet lunas setelah dikurangi pesanan dibatalkan
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center text-xl shadow-2xs shrink-0">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>
    </div>

    {{-- ─────────────────────────────────────────────── --}}
    {{-- 3. RINCIAN PENERIMAAN BERDASARKAN METODE BAYAR  --}}
    {{-- ─────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-[#EADBCE] p-5 sm:p-6 shadow-xs space-y-5">
        <div>
            <h4 class="text-base font-extrabold text-[#3D231D] flex items-center gap-2">
                <i class="fa-solid fa-cash-register text-[#C88A42]"></i>
                <span>Rincian Penerimaan Berdasarkan Metode Pembayaran</span>
            </h4>
            <p class="text-xs text-[#8A7A75] mt-1">
                Gunakan kolom Tunai untuk mencocokkan jumlah uang fisik di laci kasir (Cash Drawer).
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- 1. Tunai --}}
            <div class="p-5 rounded-xl bg-emerald-50/70 border border-emerald-200 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-bold text-emerald-800 flex items-center gap-1.5 uppercase tracking-wide whitespace-nowrap">
                            <i class="fa-solid fa-money-bill-1-wave text-emerald-600"></i> Tunai
                        </span>
                        <span class="text-[11px] font-bold text-emerald-700 bg-emerald-100 px-2.5 py-0.5 rounded-full whitespace-nowrap shrink-0">
                            {{ $cashCount }} Transaksi
                        </span>
                    </div>
                    <div class="text-2xl font-extrabold text-[#3D231D] mt-2.5 tracking-tight">
                        Rp {{ number_format($cashTotal, 0, ',', '.') }}
                    </div>
                </div>
                <div class="text-xs text-emerald-700 font-medium pt-3 border-t border-emerald-200/70 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-info text-[11px]"></i>
                    <span>Uang Fisik di Laci Kasir</span>
                </div>
            </div>

            {{-- 2. QRIS --}}
            <div class="p-5 rounded-xl bg-blue-50/70 border border-blue-200 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-bold text-blue-800 flex items-center gap-1.5 uppercase tracking-wide whitespace-nowrap">
                            <i class="fa-solid fa-qrcode text-blue-600"></i> QRIS
                        </span>
                        <span class="text-[11px] font-bold text-blue-700 bg-blue-100 px-2.5 py-0.5 rounded-full whitespace-nowrap shrink-0">
                            {{ $qrisCount }} Transaksi
                        </span>
                    </div>
                    <div class="text-2xl font-extrabold text-[#3D231D] mt-2.5 tracking-tight">
                        Rp {{ number_format($qrisTotal, 0, ',', '.') }}
                    </div>
                </div>
                <div class="text-xs text-blue-700 font-medium pt-3 border-t border-blue-200/70 flex items-center gap-1.5">
                    <i class="fa-solid fa-building-columns text-[11px]"></i>
                    <span>Masuk ke Rekening / E-Wallet</span>
                </div>
            </div>
        </div>

        {{-- Catatan Rekonsiliasi: Ringkasan Pesanan Dibatalkan --}}
        <div class="p-4 sm:p-5 rounded-xl bg-rose-50/70 border border-rose-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
            <div class="flex items-start gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-rose-100 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fa-solid fa-ban text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-[#3D231D]">
                        Pesanan Dibatalkan: {{ number_format($cancelledCount) }} transaksi &bull; Rp {{ number_format($cancelledTotal, 0, ',', '.') }}
                    </p>
                    <p class="text-[11px] text-rose-700 mt-0.5 leading-relaxed">
                        Nominal pesanan yang dibatalkan tidak dihitung ke dalam Total Omset Lunas maupun penerimaan kas di atas.
                    </p>
                </div>
            </div>
            @if($cancelledCount > 0)
                <div class="flex items-center gap-2.5 flex-wrap text-[11px] font-semibold shrink-0 lg:pr-1">
                    <span class="px-3 py-1.5 rounded-lg bg-white border border-rose-200 text-[#3D231D] shadow-2xs whitespace-nowrap">
                        Tunai: {{ $cancelledCashCount }}x &bull; Rp {{ number_format($cancelledCashTotal, 0, ',', '.') }}
                    </span>
                    <span class="px-3 py-1.5 rounded-lg bg-white border border-rose-200 text-[#3D231D] shadow-2xs whitespace-nowrap">
                        QRIS: {{ $cancelledQrisCount }}x &bull; Rp {{ number_format($cancelledQrisTotal, 0, ',', '.') }}
                    </span>
                </div>
            @endif
        </div>
    </div>

    {{-- ─────────────────────────────────────────────── --}}
    {{-- 4. RINCIAN MENU YANG BERHASIL TERJUAL HARI INI  --}}
    {{-- ─────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-[#F5EDE3] flex items-center justify-between flex-wrap gap-2">
            <div>
                <h4 class="text-base font-extrabold text-[#3D231D] flex items-center gap-2">
                    <i class="fa-solid fa-utensils text-[#C88A42]"></i>
                    <span>Rincian Menu yang Berhasil Terjual Hari Ini</span>
                </h4>
                <p class="text-xs text-[#8A7A75] mt-0.5">
                    Daftar item makanan dan minuman beserta kuantitas dan total nilai penjualan.
                </p>
            </div>
            <span class="text-xs font-semibold px-3 py-1 rounded-full bg-[#FAF6F0] text-[#3D231D] border border-[#EADBCE]">
                {{ $soldMenus->count() }} Jenis Menu
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#FAF6F0] text-[#8A7A75] font-bold uppercase text-[10px] tracking-wider border-b border-[#EADBCE]">
                    <tr>
                        <th class="py-3.5 px-4 w-12 text-center">#</th>
                        <th class="py-3.5 px-4">Nama Menu</th>
                        <th class="py-3.5 px-4">Kategori</th>
                        <th class="py-3.5 px-4 text-center">Qty Terjual</th>
                        <th class="py-3.5 px-4 text-right">Rata-Rata Harga</th>
                        <th class="py-3.5 px-4 text-right">Total Penjualan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F5EDE3]">
                    @forelse($soldMenus as $index => $item)
                        @php
                            $avgPrice = $item->total_qty > 0 ? ($item->total_sales / $item->total_qty) : $item->avg_price;
                        @endphp
                        <tr class="hover:bg-[#FAF6F0]/60 transition-colors">
                            <td class="py-3.5 px-4 text-center font-bold text-[#8A7A75]">
                                {{ $index + 1 }}
                            </td>
                            <td class="py-3.5 px-4 font-bold text-[#3D231D]">
                                {{ $item->menu->name ?? 'Menu Telah Dihapus' }}
                            </td>
                            <td class="py-3.5 px-4 text-[#8A7A75]">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#FAF6F0] border border-[#EADBCE] text-[#3D231D]">
                                    {{ $item->menu->category->name ?? 'Tanpa Kategori' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-flex items-center justify-center font-extrabold text-xs px-2.5 py-1 rounded-lg bg-amber-50 text-amber-900 border border-amber-200">
                                    {{ $item->total_qty }} porsi
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-medium text-[#8A7A75]">
                                Rp {{ number_format($avgPrice, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-extrabold text-[#3D231D]">
                                Rp {{ number_format($item->total_sales, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-[#8A7A75]">
                                <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-[#FAF6F0] border border-[#EADBCE] flex items-center justify-center text-[#D9A05B] text-2xl shadow-2xs">
                                    <i class="fa-solid fa-mug-saucer"></i>
                                </div>
                                <p class="text-xs font-bold text-[#3D231D]">Belum ada produk yang terjual hari ini.</p>
                                <p class="text-[11px] text-[#8A7A75] mt-1">Transaksi penjualan hari ini akan terdata secara otomatis setelah lunas.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@if($isPrint)
    @push('scripts')
    <script>
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 600);
        });
    </script>
    @endpush
@endif
@endsection

