@extends('layouts.app')

@section('title', 'Dapur & Bar')
@section('page_title', 'Dapur & Bar')
@section('page_subtitle', 'Pesanan yang sudah dibayar dan masih menunggu fulfillment.')

@section('header_actions')
    <button type="button"
            onclick="refreshKitchen(this)"
            class="inline-flex items-center gap-2 bg-white hover:bg-[#FAF6F0] border border-[#EADBCE] hover:border-[#D9A05B] text-[#3D231D] px-4 py-2 rounded-xl text-xs font-semibold shadow-sm transition-all duration-200 cursor-pointer group active:scale-95">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#C88A42] transition-transform duration-500 group-hover:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
            <path d="M3 3v5h5"/>
            <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/>
            <path d="M16 16h5v5"/>
        </svg>
        <span>Muat Ulang</span>
    </button>
@endsection

@section('content')
<div class="space-y-6">

    {{-- ─── COUNTER BADGE STRIP ─── --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-hourglass-start text-amber-500"></i>
            </div>
            <div>
                <p class="text-2xl font-black text-[#3D231D] leading-none">{{ $counts['pending'] }}</p>
                <p class="text-[11px] text-[#8A7A75] mt-0.5">Menunggu</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-fire-burner text-blue-500"></i>
            </div>
            <div>
                <p class="text-2xl font-black text-[#3D231D] leading-none">{{ $counts['cooking'] }}</p>
                <p class="text-[11px] text-[#8A7A75] mt-0.5">Diproses</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-bell-concierge text-emerald-500"></i>
            </div>
            <div>
                <p class="text-2xl font-black text-[#3D231D] leading-none">{{ $counts['ready'] }}</p>
                <p class="text-[11px] text-[#8A7A75] mt-0.5">Siap Antar</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-circle-check text-gray-400"></i>
            </div>
            <div>
                <p class="text-2xl font-black text-[#3D231D] leading-none">{{ $counts['served'] }}</p>
                <p class="text-[11px] text-[#8A7A75] mt-0.5">Selesai Hari Ini</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-ban text-rose-500"></i>
            </div>
            <div>
                <p class="text-2xl font-black text-[#3D231D] leading-none">{{ $counts['cancelled'] ?? 0 }}</p>
                <p class="text-[11px] text-[#8A7A75] mt-0.5">Dibatalkan</p>
            </div>
        </div>
    </div>

    {{-- ─── FILTER TAB ─── --}}
    <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm px-5 py-4">
        <div class="flex items-center gap-3 flex-wrap">
            <span class="text-xs font-semibold text-[#8A7A75]">Status :</span>
            <div class="flex items-center gap-2 flex-wrap">
                @foreach([
                    'active'    => 'Semua Aktif',
                    'pending'   => 'Menunggu',
                    'cooking'   => 'Diproses',
                    'ready'     => 'Siap Antar',
                    'served'    => 'Selesai',
                    'cancelled' => 'Dibatalkan',
                ] as $val => $label)
                    <a href="{{ route('kitchen.index', ['status' => $val]) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-xl text-xs font-semibold transition-all duration-150
                              {{ $statusFilter === $val
                                  ? 'bg-[#3D231D] text-white shadow-sm'
                                  : 'bg-[#FAF6F0] text-[#3D231D] border border-[#EADBCE] hover:bg-[#EADBCE]' }}">
                        <span>{{ $label }}</span>
                        @if($val === 'cancelled' && ($counts['cancelled'] ?? 0) > 0)
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $statusFilter === 'cancelled' ? 'bg-rose-500 text-white' : 'bg-rose-100 text-rose-700' }}">
                                {{ $counts['cancelled'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ─── AREA UTAMA ─── --}}
    @if($orders->isEmpty())
        @php
            $emptyTitle = match($statusFilter) {
                'cancelled' => 'Belum ada pesanan dibatalkan',
                'served'    => 'Belum ada pesanan selesai hari ini',
                default     => 'Belum ada pesanan menunggu',
            };
            $emptySubtitle = match($statusFilter) {
                'cancelled' => 'Pesanan yang dibatalkan oleh kasir akan tampil di tab ini.',
                'served'    => 'Pesanan yang sudah disajikan akan tercatat di tab ini.',
                default     => 'Pesanan akan muncul otomatis setelah kasir menyelesaikan pembayaran.',
            };
        @endphp
        {{-- Empty State --}}
        <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm flex flex-col items-center justify-center py-20 px-6 text-center">
            <div class="w-20 h-20 rounded-2xl bg-[#FDF6ED] border border-[#EADBCE] flex items-center justify-center mb-6">
                <i class="fa-solid {{ $statusFilter === 'cancelled' ? 'fa-ban text-rose-500' : 'fa-mug-hot text-[#D9A05B]' }} text-4xl"></i>
            </div>
            <h3 class="text-lg font-bold text-[#3D231D] mb-2">{{ $emptyTitle }}</h3>
            <p class="text-sm text-[#8A7A75] max-w-sm leading-relaxed">
                {{ $emptySubtitle }}
            </p>
        </div>
    @else
        {{-- ─── GRID KARTU PESANAN ─── --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($orders as $order)
                @php
                    $statusColor = match($order->kitchen_status) {
                        'pending'   => ['bg' => 'bg-amber-100',  'text' => 'text-amber-700',  'dot' => 'bg-amber-400'],
                        'cooking'   => ['bg' => 'bg-blue-100',   'text' => 'text-blue-700',   'dot' => 'bg-blue-400'],
                        'ready'     => ['bg' => 'bg-emerald-100','text' => 'text-emerald-700','dot' => 'bg-emerald-500'],
                        'served'    => ['bg' => 'bg-gray-100',   'text' => 'text-gray-500',   'dot' => 'bg-gray-400'],
                        'cancelled' => ['bg' => 'bg-rose-100',   'text' => 'text-rose-700',   'dot' => 'bg-rose-500'],
                        default     => ['bg' => 'bg-gray-100',   'text' => 'text-gray-500',   'dot' => 'bg-gray-400'],
                    };
                    $statusLabel = match($order->kitchen_status) {
                        'pending'   => 'Menunggu',
                        'cooking'   => 'Diproses',
                        'ready'     => 'Siap Antar',
                        'served'    => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        default     => ucfirst($order->kitchen_status),
                    };
                    $nextStatus = match($order->kitchen_status) {
                        'pending' => 'cooking',
                        'cooking' => 'ready',
                        'ready'   => 'served',
                        default   => null,
                    };
                    $nextLabel = match($order->kitchen_status) {
                        'pending' => 'Mulai Proses',
                        'cooking' => 'Tandai Siap',
                        'ready'   => 'Sudah Disajikan',
                        default   => null,
                    };
                    $totalQty = (int) $order->orderDetails->sum('quantity');
                    $hasNotes = $order->orderDetails->contains(fn ($d) => ! empty($d->notes));
                    $formattedOrderTime = $order->created_at->format('d/m/Y • H:i');
                    $orderInfoSummary = $order->order_type === 'dine_in'
                        ? ('Dine In'.($order->cafeTable ? ' • '.$order->cafeTable->table_number : ''))
                        : 'Take Away';
                    $statusConfirmPayload = [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'order_info' => $orderInfoSummary,
                        'current_status' => $order->kitchen_status,
                        'next_status' => $nextStatus,
                    ];
                    $detailPayload = [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'order_type' => $order->order_type === 'dine_in' ? 'Dine In' : 'Take Away',
                        'table_number' => $order->cafeTable?->table_number,
                        'cashier_name' => $order->user->name ?? '—',
                        'time' => $formattedOrderTime,
                        'status' => $order->kitchen_status,
                        'status_label' => $statusLabel,
                        'total_qty' => $totalQty,
                        'items' => $order->orderDetails->map(fn ($d) => [
                            'name' => $d->menu->name ?? '—',
                            'quantity' => $d->quantity,
                            'variants' => $d->variants->pluck('variant_option_name')->values()->toArray(),
                            'notes' => $d->notes,
                        ])->values()->toArray(),
                    ];
                @endphp

                <div class="bg-white rounded-2xl border shadow-sm hover:shadow-md transition-all flex flex-col h-full {{ $order->kitchen_status === 'cancelled' ? 'border-rose-200 bg-rose-50/20' : 'border-[#EADBCE]' }}"
                     id="order-card-{{ $order->id }}">

                    {{-- Card Header --}}
                    <div class="px-5 pt-5 pb-4 border-b border-[#EADBCE] flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="font-mono text-sm font-black text-[#3D231D] block truncate">{{ $order->order_number }}</span>
                            <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-md
                                    {{ $order->order_type === 'dine_in' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                                    <i class="fa-solid {{ $order->order_type === 'dine_in' ? 'fa-chair' : 'fa-bag-shopping' }} text-[9px]"></i>
                                    {{ $order->order_type === 'dine_in' ? 'Dine In' : 'Take Away' }}
                                </span>
                                @if($order->cafeTable)
                                    <span class="text-[11px] font-semibold text-[#C88A42]">
                                        <i class="fa-solid fa-table-cells-large text-[9px] mr-0.5"></i>
                                        {{ $order->cafeTable->table_number }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold {{ $statusColor['bg'] }} {{ $statusColor['text'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $statusColor['dot'] }} inline-block"></span>
                                {{ $statusLabel }}
                            </span>
                            <p class="text-[10px] text-[#8A7A75] mt-1.5 whitespace-nowrap">
                                {{ $formattedOrderTime }}
                            </p>
                        </div>
                    </div>

                    {{-- Ringkasan Item Pesanan & Tombol Detail --}}
                    <div class="px-5 py-4 flex-1 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#FDF6ED] border border-[#EADBCE] text-[#C88A42] flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-mug-hot text-sm"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-extrabold text-[#3D231D]">{{ $totalQty }} Item</p>
                                <p class="text-[11px] text-[#8A7A75] truncate">
                                    {{ $order->orderDetails->count() }} menu pesanan{{ $hasNotes ? ' • Ada catatan' : '' }}
                                </p>
                            </div>
                        </div>

                        <button type="button"
                                onclick='openOrderDetailModal(@json($detailPayload))'
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#FAF6F0] hover:bg-[#3D231D] text-[#3D231D] hover:text-white border border-[#EADBCE] hover:border-[#3D231D] text-xs font-bold transition-all duration-150 shrink-0 cursor-pointer active:scale-95">
                            <i class="fa-solid fa-list-ul text-[11px] text-[#C88A42]"></i>
                            <span>Detail</span>
                        </button>
                    </div>

                    {{-- Card Footer --}}
                    <div class="px-5 pb-5 pt-3 border-t border-[#EADBCE] flex items-center justify-between gap-2 mt-auto">
                        <span class="text-[11px] text-[#8A7A75] truncate">
                            <i class="fa-solid fa-user text-[9px] mr-0.5"></i>
                            {{ $order->user->name ?? '—' }}
                        </span>
                        @if($order->kitchen_status === 'cancelled')
                            <span class="text-[11px] text-rose-600 font-bold shrink-0 inline-flex items-center gap-1">
                                <i class="fa-solid fa-ban text-[10px]"></i> Dibatalkan
                            </span>
                        @elseif(auth()->user()->isBarista())
                            @if($nextStatus)
                                <button type="button"
                                        onclick='openKitchenStatusModal(@json($statusConfirmPayload))'
                                        class="px-4 py-2 rounded-xl text-[11px] font-bold transition-all duration-150 cursor-pointer shrink-0 active:scale-95
                                               {{ $order->kitchen_status === 'pending' ? 'bg-amber-500 hover:bg-amber-600 text-white' : '' }}
                                               {{ $order->kitchen_status === 'cooking' ? 'bg-blue-500 hover:bg-blue-600 text-white' : '' }}
                                               {{ $order->kitchen_status === 'ready'   ? 'bg-emerald-500 hover:bg-emerald-600 text-white' : '' }}">
                                    {{ $nextLabel }}
                                </button>
                            @else
                                <span class="text-[11px] text-emerald-600 font-semibold shrink-0">
                                    <i class="fa-solid fa-circle-check mr-0.5"></i> Selesai
                                </span>
                            @endif
                        @else
                            {{-- Kasir & Admin: read-only mode --}}
                            <span class="text-[11px] text-[#8A7A75] font-medium italic shrink-0">
                                <i class="fa-solid fa-eye text-[10px] mr-0.5"></i> Mode Pantau
                            </span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>

{{-- ─── MODAL DETAIL ITEM PESANAN ─── --}}
<div id="modal-order-detail"
     class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4"
     onclick="if (event.target === this) closeOrderDetailModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EADBCE] bg-[#FAF6F0] flex items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 id="detail-order-number" class="font-mono text-base font-black text-[#3D231D]">#ORDER</h3>
                    <span id="detail-status-badge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700"></span>
                </div>
                <p id="detail-order-meta" class="text-xs text-[#8A7A75] mt-1"></p>
            </div>
            <button type="button" onclick="closeOrderDetailModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer p-1">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div id="detail-items-list" class="p-6 max-h-[60vh] overflow-y-auto space-y-3 divide-y divide-[#F5EDE3]">
        </div>

        <div class="px-6 py-4 border-t border-[#EADBCE] bg-[#FAF6F0] flex items-center justify-between gap-2 flex-wrap">
            <span id="detail-total-qty" class="text-xs font-bold text-[#3D231D]"></span>
            <div class="flex items-center gap-2 ml-auto">
                @if(auth()->user()->isCashier())
                    <button type="button"
                            id="btn-cancel-order-modal"
                            onclick="openConfirmCancelModal()"
                            class="hidden px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer inline-flex items-center gap-1.5 active:scale-95">
                        <i class="fa-solid fa-ban text-[11px]"></i>
                        <span>Batalkan Pesanan</span>
                    </button>
                @endif
                <button type="button" onclick="closeOrderDetailModal()"
                        class="px-5 py-2 bg-[#3D231D] hover:bg-[#2A1713] text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->isBarista())
{{-- ─── MODAL KONFIRMASI PERUBAHAN STATUS PESANAN (KHUSUS BARISTA) ─── --}}
<div id="modal-confirm-kitchen-status"
     class="fixed inset-0 bg-black/65 backdrop-blur-xs z-[60] hidden flex items-center justify-center p-4"
     onclick="if (event.target === this) closeKitchenStatusModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl p-6 space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#EADBCE]">
            <div class="flex items-center gap-3">
                <div id="confirm-status-icon-box" class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center text-lg shrink-0">
                    <i id="confirm-status-icon" class="fa-solid fa-fire-burner"></i>
                </div>
                <div>
                    <h3 id="confirm-status-title" class="text-base font-bold text-[#3D231D]">Konfirmasi Status Pesanan</h3>
                    <p id="confirm-status-subtitle" class="text-[11px] text-[#8A7A75]"></p>
                </div>
            </div>
            <button type="button" onclick="closeKitchenStatusModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="space-y-2.5">
            <div class="bg-[#FAF6F0] border border-[#EADBCE] rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                <span id="confirm-status-order-number" class="font-mono font-black text-[#3D231D]"></span>
                <span id="confirm-status-order-info" class="font-semibold text-[#C88A42]"></span>
            </div>
            <p id="confirm-status-message" class="text-xs sm:text-sm text-[#2D2422] leading-relaxed"></p>
        </div>

        <div class="pt-2 flex items-center justify-end gap-2.5">
            <button type="button"
                    onclick="closeKitchenStatusModal()"
                    class="px-4 py-2.5 bg-[#FAF6F0] hover:bg-stone-200 text-[#3D231D] border border-[#EADBCE] rounded-xl text-xs font-semibold transition-colors cursor-pointer">
                Batal
            </button>
            <button type="button"
                    id="btn-confirm-kitchen-status"
                    onclick="confirmKitchenStatusChange()"
                    class="px-5 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95">
                <i class="fa-solid fa-check text-xs"></i>
                <span id="confirm-status-btn-label">Ya, Lanjutkan</span>
            </button>
        </div>
    </div>
</div>
@endif

@if(auth()->user()->isCashier())
{{-- ─── MODAL KONFIRMASI BATALKAN PESANAN (KHUSUS KASIR) ─── --}}
<div id="modal-confirm-cancel-order"
     class="fixed inset-0 bg-black/70 backdrop-blur-xs z-[60] hidden flex items-center justify-center p-4"
     onclick="if (event.target === this) closeConfirmCancelModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl p-6 space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#EADBCE]">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#3D231D]">Konfirmasi Pembatalan Pesanan</h3>
                    <p class="text-[11px] text-[#8A7A75]">Tindakan ini tidak dapat dikembalikan</p>
                </div>
            </div>
            <button type="button" onclick="closeConfirmCancelModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <p class="text-xs sm:text-sm text-[#2D2422] leading-relaxed">
            Apakah Anda yakin ingin membatalkan pesanan <strong id="confirm-cancel-order-number" class="font-mono text-[#3D231D]"></strong>? Status pesanan akan diubah menjadi <strong>Dibatalkan</strong> serta omzet dan status meja akan disesuaikan otomatis.
        </p>

        <div class="pt-2 flex items-center justify-end gap-2.5">
            <button type="button"
                    onclick="closeConfirmCancelModal()"
                    class="px-4 py-2.5 bg-[#FAF6F0] hover:bg-stone-200 text-[#3D231D] border border-[#EADBCE] rounded-xl text-xs font-semibold transition-colors cursor-pointer">
                Tidak, Kembali
            </button>
            <button type="button"
                    id="btn-confirm-cancel-order"
                    onclick="confirmCancelOrder()"
                    class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95">
                <i class="fa-solid fa-ban text-xs"></i>
                <span>Ya, Batalkan Pesanan</span>
            </button>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    let currentDetailOrder = null;

    function openOrderDetailModal(order) {
        currentDetailOrder = order;
        document.getElementById('detail-order-number').textContent = order.order_number;

        const badge = document.getElementById('detail-status-badge');
        badge.textContent = order.status_label;
        badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold ' + (
            order.status === 'pending' ? 'bg-amber-100 text-amber-700' :
            order.status === 'cooking' ? 'bg-blue-100 text-blue-700' :
            order.status === 'ready' ? 'bg-emerald-100 text-emerald-700' :
            order.status === 'cancelled' ? 'bg-rose-100 text-rose-700' :
            'bg-gray-100 text-gray-600'
        );

        const cancelBtn = document.getElementById('btn-cancel-order-modal');
        if (cancelBtn) {
            if (order.status === 'cancelled') {
                cancelBtn.classList.add('hidden');
            } else {
                cancelBtn.classList.remove('hidden');
            }
        }

        const tableInfo = order.table_number ? ` • ${order.table_number}` : '';
        document.getElementById('detail-order-meta').textContent =
            `${order.order_type}${tableInfo} • ${order.time} • Kasir: ${order.cashier_name}`;

        document.getElementById('detail-total-qty').textContent = `Total: ${order.total_qty} Item`;

        const list = document.getElementById('detail-items-list');
        list.innerHTML = '';

        (order.items || []).forEach((item, index) => {
            const row = document.createElement('div');
            row.className = index === 0 ? 'flex items-start gap-3' : 'flex items-start gap-3 pt-3';

            const qtyBadge = document.createElement('span');
            qtyBadge.className = 'w-7 h-7 rounded-lg bg-[#FDF6ED] border border-[#EADBCE] flex items-center justify-center text-xs font-black text-[#C88A42] shrink-0 mt-0.5';
            qtyBadge.textContent = item.quantity;

            const infoDiv = document.createElement('div');
            infoDiv.className = 'min-w-0 flex-1';

            const nameEl = document.createElement('p');
            nameEl.className = 'text-xs font-bold text-[#3D231D] leading-snug';
            nameEl.textContent = item.name;
            infoDiv.appendChild(nameEl);

            if (item.variants && item.variants.length > 0) {
                const varEl = document.createElement('p');
                varEl.className = 'text-[11px] text-[#8A7A75] mt-0.5';
                varEl.textContent = item.variants.join(', ');
                infoDiv.appendChild(varEl);
            }

            if (item.notes) {
                const noteEl = document.createElement('p');
                noteEl.className = 'text-[11px] text-amber-700 mt-1 italic flex items-center gap-1';
                const icon = document.createElement('i');
                icon.className = 'fa-solid fa-note-sticky text-[10px]';
                noteEl.appendChild(icon);
                noteEl.appendChild(document.createTextNode(' ' + item.notes));
                infoDiv.appendChild(noteEl);
            }

            row.appendChild(qtyBadge);
            row.appendChild(infoDiv);
            list.appendChild(row);
        });

        document.getElementById('modal-order-detail').classList.remove('hidden');
    }

    function closeOrderDetailModal() {
        document.getElementById('modal-order-detail').classList.add('hidden');
    }

    @if(auth()->user()->isCashier())
    function openConfirmCancelModal() {
        if (!currentDetailOrder || currentDetailOrder.status === 'cancelled') {
            return;
        }
        document.getElementById('confirm-cancel-order-number').textContent = currentDetailOrder.order_number;
        document.getElementById('modal-confirm-cancel-order').classList.remove('hidden');
    }

    function closeConfirmCancelModal() {
        document.getElementById('modal-confirm-cancel-order').classList.add('hidden');
    }

    function confirmCancelOrder() {
        if (!currentDetailOrder) {
            return;
        }

        const btn = document.getElementById('btn-confirm-cancel-order');
        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i><span>Membatalkan...</span>';

        fetch(`/kitchen/${currentDetailOrder.id}/cancel`, {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            }
        })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Gagal membatalkan pesanan.');
            }
            return data;
        })
        .then(() => {
            window.location.reload();
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            alert(err.message || 'Terjadi kesalahan jaringan.');
        });
    }
    @endif

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            @if(auth()->user()->isBarista())
            const statusModal = document.getElementById('modal-confirm-kitchen-status');
            if (statusModal && !statusModal.classList.contains('hidden')) {
                closeKitchenStatusModal();
                return;
            }
            @endif
            @if(auth()->user()->isCashier())
            const confirmModal = document.getElementById('modal-confirm-cancel-order');
            if (confirmModal && !confirmModal.classList.contains('hidden')) {
                closeConfirmCancelModal();
                return;
            }
            @endif
            closeOrderDetailModal();
        }
    });
    function refreshKitchen(btn) {
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-75');
            const svg = btn.querySelector('svg');
            if (svg) svg.classList.add('animate-spin');
        }
        window.location.reload();
    }

    @if(auth()->user()->isBarista())
    let pendingStatusOrder = null;

    const statusTransitionConfigs = {
        cooking: {
            title: 'Konfirmasi Mulai Proses',
            subtitle: 'Menunggu → Diproses',
            message: (order) => `Apakah Anda yakin ingin mulai memproses pesanan ${order.order_number} (${order.order_info})? Status pesanan akan berubah dari Menunggu menjadi Diproses.`,
            btnLabel: 'Ya, Mulai Proses',
            iconBoxClass: 'w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center text-lg shrink-0',
            iconClass: 'fa-solid fa-fire-burner',
            btnClass: 'px-5 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95',
        },
        ready: {
            title: 'Konfirmasi Siap Antar',
            subtitle: 'Diproses → Siap Antar',
            message: (order) => `Apakah pesanan ${order.order_number} (${order.order_info}) sudah selesai dibuat dan siap untuk diantar? Status pesanan akan berubah dari Diproses menjadi Siap Antar.`,
            btnLabel: 'Ya, Tandai Siap Antar',
            iconBoxClass: 'w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 text-blue-600 flex items-center justify-center text-lg shrink-0',
            iconClass: 'fa-solid fa-bell-concierge',
            btnClass: 'px-5 py-2.5 bg-blue-500 hover:bg-blue-600 text-white rounded-xl text-xs font-bold shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95',
        },
        served: {
            title: 'Konfirmasi Pesanan Selesai',
            subtitle: 'Siap Antar → Selesai',
            message: (order) => `Apakah pesanan ${order.order_number} (${order.order_info}) sudah diserahkan kepada pelanggan? Status pesanan akan berubah dari Siap Antar menjadi Selesai.`,
            btnLabel: 'Ya, Tandai Selesai',
            iconBoxClass: 'w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center text-lg shrink-0',
            iconClass: 'fa-solid fa-circle-check',
            btnClass: 'px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95',
        },
    };

    function openKitchenStatusModal(order) {
        const config = statusTransitionConfigs[order.next_status];
        if (!config) {
            return;
        }

        pendingStatusOrder = order;

        document.getElementById('confirm-status-icon-box').className = config.iconBoxClass;
        document.getElementById('confirm-status-icon').className = config.iconClass;
        document.getElementById('confirm-status-title').textContent = config.title;
        document.getElementById('confirm-status-subtitle').textContent = config.subtitle;
        document.getElementById('confirm-status-order-number').textContent = order.order_number;
        document.getElementById('confirm-status-order-info').textContent = order.order_info;
        document.getElementById('confirm-status-message').textContent = config.message(order);

        const confirmBtn = document.getElementById('btn-confirm-kitchen-status');
        confirmBtn.className = config.btnClass;
        confirmBtn.disabled = false;
        document.getElementById('confirm-status-btn-label').textContent = config.btnLabel;

        document.getElementById('modal-confirm-kitchen-status').classList.remove('hidden');
    }

    function closeKitchenStatusModal() {
        pendingStatusOrder = null;
        document.getElementById('modal-confirm-kitchen-status').classList.add('hidden');
    }

    function confirmKitchenStatusChange() {
        if (!pendingStatusOrder) {
            return;
        }

        const orderId = pendingStatusOrder.id;
        const newStatus = pendingStatusOrder.next_status;
        const confirmBtn = document.getElementById('btn-confirm-kitchen-status');
        const labelEl = document.getElementById('confirm-status-btn-label');
        const originalLabel = labelEl.textContent;

        confirmBtn.disabled = true;
        labelEl.textContent = 'Memproses...';

        fetch(`/kitchen/${orderId}/status`, {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ kitchen_status: newStatus })
        })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Gagal memperbarui status.');
            }
            return data;
        })
        .then(() => {
            window.location.reload();
        })
        .catch(err => {
            confirmBtn.disabled = false;
            labelEl.textContent = originalLabel;
            alert(err.message || 'Terjadi kesalahan jaringan.');
        });
    }
    @endif
</script>
@endpush
