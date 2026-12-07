@extends('layouts.app')

@section('title', 'Terminal POS')
@section('page_title', 'Terminal Kasir (POS)')
@section('page_subtitle', 'Pencatatan Pesanan & Pembayaran Cepat')

@section('header_actions')
    <!-- Tombol Muat Ulang -->
    <div class="flex items-center gap-2.5">
        <button type="button" onclick="window.location.reload()" 
                class="inline-flex items-center gap-2 bg-[#FAF6F0] hover:bg-white border border-[#EADBCE] hover:border-[#D9A05B] text-[#3D231D] px-3.5 py-1.5 rounded-xl text-xs font-semibold shadow-xs hover:shadow-sm transition-all duration-200 cursor-pointer active:scale-95 group"
                title="Muat Ulang Halaman POS">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-[#C88A42] transition-transform duration-500 group-hover:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                <path d="M3 3v5h5"/>
                <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/>
                <path d="M16 16h5v5"/>
            </svg>
            <span>Muat Ulang</span>
        </button>
    </div>
@endsection

@section('content')
<div class="h-full flex-1 flex flex-col lg:flex-row gap-4 lg:gap-5 min-h-0 lg:overflow-hidden">

    <!-- KOLOM 2: KATALOG MENU (PENCARIAN, FILTER KATEGORI, GRID KARTU PRODUK) -->
    <div class="flex-1 min-w-0 h-full flex flex-col bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-4 sm:p-5 overflow-hidden">
        
        <!-- PENCARIAN & HEADER KATALOG (SHRINK-0) -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pb-3.5 border-b border-[#EADBCE] shrink-0">
            <div>
                <h3 class="text-sm font-bold text-[#3D231D] flex items-center gap-2">
                    <i class="fa-solid fa-mug-hot text-[#C88A42]"></i>
                    <span>Katalog Menu &amp; Produk</span>
                </h3>
                <p class="text-[11px] text-[#8A7A75]">Pilih menu untuk ditambahkan ke keranjang pesanan</p>
            </div>

            <!-- Live Search Input -->
            <div class="relative w-full sm:w-72">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-[#8A7A75]"></i>
                <input type="text" id="pos-search" oninput="filterMenus()"
                       placeholder="Cari kopi, pastry, snack..." 
                       class="w-full pl-9 pr-3.5 py-2 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none transition-all placeholder:text-[#8A7A75]/70">
            </div>
        </div>

        <!-- FILTER KATEGORI PILL (SHRINK-0) -->
        <div class="py-2.5 flex items-center gap-2 overflow-x-auto no-scrollbar border-b border-[#EADBCE] shrink-0">
            <button type="button" onclick="filterCategory('all', this)"
                    class="cat-pill active flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all bg-[#D9A05B] text-white shadow-xs">
                <i class="fa-solid fa-border-all text-[10px]"></i>
                Semua ({{ $menus->count() }})
            </button>
            @foreach($categories as $cat)
                @php
                    $catIcons = [
                        'coffee'      => 'fa-mug-hot',
                        'non coffee'  => 'fa-glass-water',
                        'non-coffee'  => 'fa-glass-water',
                        'snacks'      => 'fa-cookie-bite',
                        'dessert'     => 'fa-cake-candles',
                        'main course' => 'fa-bowl-food',
                        'main-course' => 'fa-bowl-food',
                    ];
                    $icon = $catIcons[strtolower($cat->name)] ?? $catIcons[$cat->slug] ?? 'fa-tag';
                @endphp
                <button type="button" onclick="filterCategory('{{ $cat->id }}', this)"
                        class="cat-pill flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition-all bg-[#FAF6F0] text-[#3D231D] hover:bg-[#EADBCE]">
                    <i class="fa-solid {{ $icon }} text-[10px] text-[#C88A42]"></i>
                    {{ $cat->name }} ({{ $cat->menus_count }})
                </button>
            @endforeach
        </div>

        <!-- GRID KARTU PRODUK DENGAN TOMBOL (+) (INTERNAL SCROLL, INDEPENDENT) -->
        <div class="flex-1 min-h-0 overflow-y-auto pt-3.5 pr-1.5">
            <div id="menus-container" class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-3 2xl:grid-cols-4 gap-3.5">
                @foreach($menus as $menu)
                    <div id="pos-menu-card-{{ $menu->id }}"
                         class="menu-card bg-white hover:bg-[#FAF6F0]/40 border border-[#EADBCE] hover:border-[#D9A05B] rounded-2xl p-3 sm:p-3.5 flex flex-col justify-between transition-all duration-200 hover:shadow-md cursor-pointer group h-full"
                         data-category="{{ $menu->category_id }}"
                         data-name="{{ strtolower($menu->name) }}"
                         data-stock="{{ (int) $menu->stock }}"
                         onclick="openMenuModal({{ $menu->id }})">
                        
                        <div class="flex flex-col flex-1">
                            <!-- Header Item: Category & Stock Badge -->
                            <div class="flex items-center justify-between gap-1.5 mb-2 shrink-0">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-[#FAF6F0] border border-[#EADBCE] text-[#8A7A75] uppercase tracking-wider truncate max-w-[110px]">
                                    {{ $menu->category->name ?? 'Menu' }}
                                </span>
                                <span id="pos-menu-stock-{{ $menu->id }}"
                                      class="text-[10px] font-bold px-2 py-0.5 rounded-md border shrink-0 {{ $menu->stock <= 5 ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-emerald-50 border-emerald-200 text-emerald-700' }}">
                                    Stok: {{ (int) $menu->stock }}
                                </span>
                            </div>

                            <!-- Visual Thumbnail (Fixed height, object-cover) -->
                            <div class="w-full h-28 sm:h-32 rounded-xl bg-[#FAF6F0] border border-[#EADBCE]/60 flex items-center justify-center text-[#D9A05B] group-hover:scale-[1.02] transition-transform duration-200 mb-2.5 shadow-2xs overflow-hidden shrink-0">
                                @if($menu->image)
                                    <img src="{{ asset($menu->image) }}"
                                         alt="{{ $menu->name }}"
                                         class="w-full h-full object-cover"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <span class="hidden w-full h-full items-center justify-center">
                                        @php
                                            $slug = $menu->category?->slug ?? '';
                                            [$pIcon, $pColor] = match(true) {
                                                $slug === 'coffee'      => ['fa-mug-hot',    'text-[#8A5A44]'],
                                                $slug === 'non-coffee'  => ['fa-glass-water','text-teal-500'],
                                                $slug === 'dessert'     => ['fa-cake-candles','text-pink-400'],
                                                $slug === 'main-course' => ['fa-bowl-food',  'text-amber-700'],
                                                $slug === 'snacks'      => ['fa-cookie-bite','text-orange-400'],
                                                default                 => ['fa-utensils',   'text-[#D9A05B]'],
                                            };
                                        @endphp
                                        <i class="fa-solid {{ $pIcon }} text-3xl {{ $pColor }} opacity-50"></i>
                                    </span>
                                @else
                                    @php
                                        $slug = $menu->category?->slug ?? '';
                                        [$pIcon, $pColor] = match(true) {
                                            $slug === 'coffee'      => ['fa-mug-hot',    'text-[#8A5A44]'],
                                            $slug === 'non-coffee'  => ['fa-glass-water','text-teal-500'],
                                            $slug === 'dessert'     => ['fa-cake-candles','text-pink-400'],
                                            $slug === 'main-course' => ['fa-bowl-food',  'text-amber-700'],
                                            $slug === 'snacks'      => ['fa-cookie-bite','text-orange-400'],
                                            default                 => ['fa-utensils',   'text-[#D9A05B]'],
                                        };
                                    @endphp
                                    <i class="fa-solid {{ $pIcon }} text-3xl {{ $pColor }} opacity-50"></i>
                                @endif
                            </div>

                            <!-- Menu Title & Description -->
                            <div class="flex-1 flex flex-col justify-start">
                                <h4 class="text-xs sm:text-sm font-bold text-[#3D231D] leading-snug line-clamp-1 group-hover:text-[#C88A42] transition-colors" title="{{ $menu->name }}">
                                    {{ $menu->name }}
                                </h4>
                                <p class="text-[11px] text-[#8A7A75] line-clamp-2 mt-1 leading-snug">
                                    {{ $menu->description ?? 'Pilihan favorit racikan barista d\'nale caffe.' }}
                                </p>
                            </div>
                        </div>

                        <!-- Bottom Price & Quick Add Button (+) -->
                        <div class="mt-3 pt-2.5 border-t border-[#EADBCE]/70 flex items-center justify-between shrink-0">
                            <span class="text-xs sm:text-sm font-extrabold text-[#3D231D] tracking-tight">{{ $menu->formatted_price }}</span>
                            <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-[#3D231D] group-hover:bg-[#D9A05B] text-white flex items-center justify-center text-xs shadow-xs transition-colors shrink-0" title="Tambahkan Pesanan">
                                <i class="fa-solid fa-plus"></i>
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
            
            <div id="no-menus-message" class="hidden text-center py-12 text-[#8A7A75]">
                <i class="fa-solid fa-mug-saucer text-3xl mb-2 text-[#D9A05B]"></i>
                <p class="text-xs font-semibold">Tidak ditemukan menu yang sesuai pencarian.</p>
            </div>
        </div>
    </div>

    <!-- KOLOM 3: KERANJANG PESANAN & PANEL PEMBAYARAN / CHECKOUT -->
    <div class="w-full lg:w-[380px] xl:w-[420px] shrink-0 flex flex-col bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-4 sm:p-5 overflow-hidden h-full min-h-0">
        
        <!-- CART HEADER (PINNED TOP) -->
        <div class="flex items-center justify-between pb-3 border-b border-[#EADBCE] shrink-0">
            <div>
                <h3 class="text-sm font-bold text-[#3D231D] flex items-center gap-2">
                    <i class="fa-solid fa-cart-shopping text-[#C88A42]"></i>
                    <span>Keranjang Pesanan</span>
                </h3>
                <span id="cart-item-count" class="text-[11px] text-[#8A7A75] font-medium">0 item dipilih</span>
            </div>

            <button type="button" onclick="clearCart()" class="text-xs text-rose-500 hover:text-rose-700 font-semibold flex items-center gap-1.5 px-2.5 py-1 rounded-lg hover:bg-rose-50 transition-colors">
                <i class="fa-solid fa-trash-can text-xs"></i>
                <span>Reset</span>
            </button>
        </div>

        <!-- TIPE ORDER, NAMA PELANGGAN & PILIH MEJA -->
        <div class="py-2.5 border-b border-[#EADBCE] space-y-2 shrink-0">
            <!-- Order Type Switcher -->
            <div class="grid grid-cols-2 p-1 bg-[#FAF6F0] rounded-xl border border-[#EADBCE]">
                <button type="button" id="btn-type-dine-in" onclick="setOrderType('dine_in')"
                        class="py-1.5 px-3 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 bg-[#3D231D] text-white shadow-xs">
                    <i class="fa-solid fa-utensils text-[11px]"></i>
                    <span>Dine In</span>
                </button>
                <button type="button" id="btn-type-take-away" onclick="setOrderType('take_away')"
                        class="py-1.5 px-3 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 text-[#8A7A75] hover:text-[#3D231D]">
                    <i class="fa-solid fa-bag-shopping text-[11px]"></i>
                    <span>Take Away</span>
                </button>
            </div>

            <!-- Customer Name Input -->
            <div>
                <div class="flex items-center gap-2">
                    <label for="input-customer-name" class="text-xs font-semibold text-[#8A7A75] whitespace-nowrap">
                        <i class="fa-solid fa-user text-[#C88A42] mr-1"></i>Pelanggan:
                    </label>
                    <input type="text"
                           id="input-customer-name"
                           maxlength="100"
                           oninput="if (this.value.trim() !== '') hideCustomerNameWarning();"
                           placeholder="Masukkan nama pelanggan"
                           class="flex-1 min-w-0 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl px-3 py-1.5 text-xs font-semibold text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none transition-all placeholder:text-[#8A7A75]/70">
                </div>
                <p id="customer-name-warning" class="hidden text-[11px] text-amber-700 font-semibold mt-1.5 flex items-center gap-1.5 pl-1">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                    <span>Nama pelanggan belum diisi. Silakan isi terlebih dahulu.</span>
                </p>
            </div>

            <!-- Table Selector (Visible if Dine In) -->
            <div id="table-select-wrapper" class="flex items-center gap-2">
                <span class="text-xs font-semibold text-[#8A7A75] whitespace-nowrap">
                    <i class="fa-solid fa-chair text-[#C88A42] mr-1"></i>Pilih Meja:
                </span>
                <select id="select-table" class="flex-1 min-w-0 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl px-3 py-1.5 text-xs font-bold text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none transition-all">
                    <option value="">-- Pilih Nomor Meja --</option>
                    @foreach($tables as $table)
                        @php
                            $isTableAvailable = $table->status === 'available';
                            $statusLabel = $isTableAvailable ? 'Tersedia' : ($table->status === 'occupied' ? 'Terisi' : 'Dipesan');
                        @endphp
                        <option value="{{ $table->id }}"
                                data-status="{{ $table->status }}"
                                data-table-number="{{ $table->table_number }}"
                                data-capacity="{{ $table->capacity }}"
                                {{ ($isTableAvailable && request('table') == $table->id) ? 'selected' : '' }}
                                @disabled(! $isTableAvailable)
                                class="{{ ! $isTableAvailable ? 'text-slate-400 bg-slate-100' : '' }}">
                            {{ $table->table_number }} (Kapasitas: {{ $table->capacity }}) - {{ $statusLabel }}
                        </option>
                    @endforeach
                </select>
                <a href="{{ route('tables.index') }}" 
                   title="Lihat Meja & Status Meja" 
                   class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-[#FAF6F0] hover:bg-[#3D231D] text-[#C88A42] hover:text-white border border-[#EADBCE] transition-all shadow-2xs shrink-0 cursor-pointer">
                    <i class="fa-solid fa-table-cells-large text-xs"></i>
                </a>
            </div>
        </div>

        <!-- CART ITEMS LIST (SCROLLABLE IN MIDDLE) -->
        <div id="cart-list" class="flex-1 min-h-0 overflow-y-auto py-3 space-y-2.5 pr-1.5">
            <!-- Empty state -->
            <div id="cart-empty" class="text-center py-12 text-[#8A7A75]">
                <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-[#FAF6F0] border border-[#EADBCE] flex items-center justify-center text-[#D9A05B] text-2xl shadow-2xs">
                    <i class="fa-solid fa-basket-shopping"></i>
                </div>
                <p class="text-xs font-bold text-[#3D231D]">Keranjang Masih Kosong</p>
                <p class="text-[11px] text-[#8A7A75] mt-1 max-w-[200px] mx-auto leading-relaxed">Pilih menu di katalog sebelah kiri untuk menambahkan pesanan.</p>
            </div>
            <!-- Cart items container (isolated so #cart-empty is never removed from DOM) -->
            <div id="cart-items-container" class="space-y-2.5 hidden"></div>
        </div>

        <!-- RINGKASAN PEMBAYARAN & TOMBOL CHECKOUT (PINNED BOTTOM) -->
        <div class="pt-3 border-t border-[#EADBCE] space-y-3 shrink-0">
            <!-- Price Breakdown (Subtotal & Total Pembayaran) -->
            <div class="bg-[#FAF6F0] p-3.5 rounded-xl border border-[#EADBCE] space-y-2 text-xs">
                <div class="flex justify-between text-[#8A7A75]">
                    <span class="font-medium">Subtotal</span>
                    <span id="calc-subtotal" class="font-bold text-[#3D231D]">Rp 0</span>
                </div>
                <div class="flex justify-between text-[#8A7A75] border-t border-[#EADBCE]/60 pt-2">
                    <span class="text-xs font-bold text-[#3D231D]">Total Pembayaran</span>
                    <span id="calc-total" class="text-base font-extrabold text-[#3D231D]">Rp 0</span>
                </div>
            </div>

            <!-- ACTION BUTTONS: TUNAI & QRIS (STABLE FIXED BOTTOM POSITION) -->
            <div class="grid grid-cols-2 gap-2 pt-0.5">
                <button type="button" onclick="processCheckout('cash')" id="btn-pay-cash"
                        class="py-3 px-3 rounded-xl bg-[#3D231D] hover:bg-[#2A1713] text-white font-bold text-xs shadow-sm flex items-center justify-center gap-2 transition-all active:scale-[0.98]">
                    <i class="fa-solid fa-money-bill-wave text-amber-400"></i>
                    <span>Tunai (Cash)</span>
                </button>

                <button type="button" onclick="processCheckout('qris')" id="btn-pay-qris"
                        class="py-3 px-3 rounded-xl bg-gradient-to-r from-[#D9A05B] to-[#C88A42] hover:brightness-105 text-white font-bold text-xs shadow-sm flex items-center justify-center gap-2 transition-all active:scale-[0.98]">
                    <i class="fa-solid fa-qrcode"></i>
                    <span>Bayar QRIS</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL 1: CUSTOMIZE MENU VARIANTS & NOTES       -->
<!-- ============================================== -->
<div id="modal-menu" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        
        <div class="p-5 border-b border-[#EADBCE] flex items-center justify-between bg-[#FAF6F0]">
            <div>
                <h3 id="modal-menu-name" class="text-base font-bold text-[#3D231D]">Nama Menu</h3>
                <span id="modal-menu-price" class="text-xs font-extrabold text-[#C88A42]">Rp 0</span>
            </div>
            <button type="button" onclick="closeMenuModal()" class="w-8 h-8 rounded-full bg-white text-[#8A7A75] hover:text-[#3D231D] flex items-center justify-center border border-[#EADBCE]">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="p-5 max-h-[60vh] overflow-y-auto space-y-4">
            <!-- Dynamic Variants Container -->
            <div id="modal-variants-container" class="space-y-4"></div>

            <!-- Notes -->
            <div>
                <label class="block text-xs font-bold text-[#3D231D] mb-1">Catatan Tambahan (Opsional):</label>
                <input type="text" id="modal-menu-notes" placeholder="Contoh: Less ice, jangan pakai sedotan..."
                       class="w-full px-3.5 py-2 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs text-[#3D231D] outline-none focus:ring-2 focus:ring-[#D9A05B]">
            </div>

            <!-- Quantity Selector -->
            <div class="flex items-center justify-between pt-2">
                <span class="text-xs font-bold text-[#3D231D]">Jumlah Pesanan:</span>
                <div class="flex items-center gap-3">
                    <button type="button" onclick="modalChangeQty(-1)" class="w-8 h-8 rounded-lg bg-[#FAF6F0] border border-[#EADBCE] font-bold text-[#3D231D] hover:bg-[#D9A05B] hover:text-white flex items-center justify-center">-</button>
                    <span id="modal-qty" class="text-sm font-extrabold text-[#3D231D] w-6 text-center">1</span>
                    <button type="button" onclick="modalChangeQty(1)" class="w-8 h-8 rounded-lg bg-[#FAF6F0] border border-[#EADBCE] font-bold text-[#3D231D] hover:bg-[#D9A05B] hover:text-white flex items-center justify-center">+</button>
                </div>
            </div>
        </div>

        <div class="p-4 border-t border-[#EADBCE] bg-[#FAF6F0] flex items-center justify-between">
            <div>
                <span class="text-[10px] text-[#8A7A75] block">Subtotal Item:</span>
                <span id="modal-item-total" class="text-sm font-extrabold text-[#3D231D]">Rp 0</span>
            </div>
            <button type="button" onclick="confirmAddToCart()" 
                    class="px-5 py-2.5 bg-[#3D231D] hover:bg-[#2A1713] text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-2">
                <i class="fa-solid fa-cart-plus"></i>
                <span>Tambahkan ke Keranjang</span>
            </button>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL 2: CASH CHECKOUT / CALCULATOR            -->
<!-- ============================================== -->
<div id="modal-cash" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl p-6">
        <div class="flex items-center justify-between pb-3 border-b border-[#EADBCE] mb-4">
            <h3 class="text-base font-bold text-[#3D231D] flex items-center gap-2">
                <i class="fa-solid fa-money-bill-wave text-emerald-600"></i>
                <span>Pembayaran Tunai (Cash)</span>
            </h3>
            <button type="button" onclick="document.getElementById('modal-cash').classList.add('hidden')" class="text-[#8A7A75] hover:text-[#3D231D]">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="space-y-4">
            <div class="bg-[#FAF6F0] p-4 rounded-xl text-center border border-[#EADBCE]">
                <span class="text-xs text-[#8A7A75]">Total Tagihan:</span>
                <h4 id="cash-modal-total" class="text-2xl font-extrabold text-[#3D231D] mt-0.5">Rp 0</h4>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#3D231D] mb-1">Uang Diterima dari Pelanggan:</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-[#8A7A75]">Rp</span>
                    <input type="number" id="input-cash-given" oninput="calculateChange()" placeholder="0"
                           class="w-full pl-10 pr-4 py-2.5 bg-white border border-[#EADBCE] rounded-xl text-base font-bold text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none">
                </div>
            </div>

            <!-- Quick Nominal Buttons -->
            <div>
                <span class="text-[11px] text-[#8A7A75] font-semibold block mb-1.5">Pilihan Cepat Uang Pas:</span>
                <div class="grid grid-cols-4 gap-2">
                    <button type="button" onclick="setCashPreset('exact')" class="px-2 py-1.5 bg-[#FAF6F0] hover:bg-[#D9A05B] hover:text-white border border-[#EADBCE] rounded-lg text-xs font-bold text-[#3D231D] transition-colors">Uang Pas</button>
                    <button type="button" onclick="setCashPreset(50000)" class="px-2 py-1.5 bg-[#FAF6F0] hover:bg-[#D9A05B] hover:text-white border border-[#EADBCE] rounded-lg text-xs font-bold text-[#3D231D] transition-colors">50.000</button>
                    <button type="button" onclick="setCashPreset(100000)" class="px-2 py-1.5 bg-[#FAF6F0] hover:bg-[#D9A05B] hover:text-white border border-[#EADBCE] rounded-lg text-xs font-bold text-[#3D231D] transition-colors">100.000</button>
                    <button type="button" onclick="setCashPreset(200000)" class="px-2 py-1.5 bg-[#FAF6F0] hover:bg-[#D9A05B] hover:text-white border border-[#EADBCE] rounded-lg text-xs font-bold text-[#3D231D] transition-colors">200.000</button>
                </div>
            </div>

            <!-- Kembalian Display -->
            <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between">
                <span class="text-xs font-bold text-emerald-800">Kembalian:</span>
                <span id="cash-modal-change" class="text-lg font-black text-emerald-700">Rp 0</span>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" onclick="document.getElementById('modal-cash').classList.add('hidden')"
                        class="py-3 px-3 rounded-xl border border-[#EADBCE] bg-white hover:bg-[#FAF6F0] text-[#3D231D] text-xs font-bold shadow-xs flex items-center justify-center gap-2 transition-all active:scale-95">
                    <i class="fa-solid fa-xmark text-[#8A7A75]"></i>
                    <span>Batal</span>
                </button>

                <button type="button" onclick="submitOrder('cash')" id="btn-confirm-cash"
                        class="py-3 px-3 bg-[#3D231D] hover:bg-[#2A1713] text-white text-xs font-bold rounded-xl shadow-md flex items-center justify-center gap-2 transition-all active:scale-95">
                    <i class="fa-solid fa-check-circle"></i>
                    <span>Selesaikan & Cetak Struk</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL 3: QRIS CHECKOUT DYNAMIC DISPLAY         -->
<!-- ============================================== -->
<div id="modal-qris" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full border border-[#EADBCE] shadow-2xl p-6 text-center">
        <div class="flex items-center justify-between pb-3 border-b border-[#EADBCE] mb-4">
            <h3 class="text-base font-bold text-[#3D231D] flex items-center gap-2">
                <i class="fa-solid fa-qrcode text-[#C88A42]"></i>
                <span>QRIS d'nale caffe</span>
            </h3>
            <button type="button" onclick="document.getElementById('modal-qris').classList.add('hidden')" class="text-[#8A7A75] hover:text-[#3D231D]">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="space-y-4">
            <div class="bg-[#FAF6F0] p-3 rounded-xl border border-[#EADBCE]">
                <span class="text-xs text-[#8A7A75]">Total yang Harus Dibayar:</span>
                <h4 id="qris-modal-total" class="text-2xl font-black text-[#3D231D] mt-0.5">Rp 0</h4>
            </div>

            <!-- QR Code Simulation Graphic -->
            <div class="p-4 bg-white border-2 border-dashed border-[#D9A05B] rounded-2xl inline-block shadow-sm">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=DNALE-CAFFE-ORDER-PAYMENT" 
                     alt="QRIS Code" class="w-44 h-44 mx-auto rounded-lg">
                <p class="text-[10px] text-[#8A7A75] font-semibold mt-2">NMID: ID1020260089201 • GoPay, OVO, BCA, Dana</p>
            </div>

            <p class="text-xs text-[#8A7A75]">Minta pelanggan memindai QRIS di atas melalui aplikasi e-wallet atau mobile banking.</p>

            <button type="button" onclick="submitOrder('qris')" id="btn-confirm-qris"
                    class="w-full py-3 bg-gradient-to-r from-[#D9A05B] to-[#C88A42] text-white text-xs font-bold rounded-xl shadow-md flex items-center justify-center gap-2 transition-all active:scale-95">
                <i class="fa-solid fa-circle-check"></i>
                <span>Konfirmasi Pembayaran QRIS Lunas</span>
            </button>

            <button type="button" onclick="document.getElementById('modal-qris').classList.add('hidden')"
                    class="w-full py-2.5 rounded-xl border border-[#EADBCE] bg-white hover:bg-[#FAF6F0] text-[#3D231D] text-xs font-bold flex items-center justify-center gap-2 transition-all active:scale-95">
                <i class="fa-solid fa-xmark text-[#8A7A75]"></i>
                <span>Batal</span>
            </button>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL: WARNING EMPTY CUSTOMER NAME             -->
<!-- ============================================== -->
<div id="modal-customer-warning" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl overflow-hidden">
        <div class="p-5 border-b border-[#EADBCE] bg-amber-50/70 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-triangle-exclamation text-base"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#3D231D]">Nama Pelanggan Belum Diisi</h3>
                    <p class="text-[11px] text-amber-800 font-medium">Periksa kembali data pesanan sebelum membayar</p>
                </div>
            </div>
            <button type="button" onclick="closeCustomerWarningModal()" class="w-8 h-8 rounded-full bg-white text-[#8A7A75] hover:text-[#3D231D] flex items-center justify-center border border-[#EADBCE] cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="p-5 space-y-4">
            <p class="text-xs text-[#3D231D] leading-relaxed">
                Field <span class="font-bold">Nama Pelanggan</span> pada keranjang pesanan masih kosong. Mohon isi nama pelanggan agar pesanan lebih mudah dikenali di Order List, Barista, dan struk pembayaran.
            </p>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-2">
                <button type="button" onclick="proceedWithoutCustomerName()" id="btn-proceed-without-customer"
                        class="px-4 py-2.5 rounded-xl border border-[#EADBCE] bg-white hover:bg-[#FAF6F0] text-[#8A7A75] hover:text-[#3D231D] text-xs font-bold transition-colors cursor-pointer">
                    Lanjut Tanpa Nama
                </button>
                <button type="button" onclick="focusCustomerNameInput()" id="btn-fill-customer-name"
                        class="px-4 py-2.5 rounded-xl bg-[#3D231D] hover:bg-[#2A1713] text-white text-xs font-bold shadow-sm flex items-center justify-center gap-2 transition-colors cursor-pointer">
                    <i class="fa-solid fa-pen-to-square text-[#D9A05B]"></i>
                    <span>Isi Nama Pelanggan</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL 4: THERMAL RECEIPT MODAL (PRINT READY)   -->
<!-- ============================================== -->
<div id="modal-receipt" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full border border-[#EADBCE] shadow-2xl p-6">
        
        <div class="flex items-center justify-between pb-3 border-b border-[#EADBCE] mb-4">
            <span class="text-xs font-bold text-emerald-600 flex items-center gap-1.5">
                <i class="fa-solid fa-circle-check"></i>
                <span>Transaksi Sukses!</span>
            </span>
            <button type="button" onclick="closeReceiptModal()" class="text-[#8A7A75] hover:text-[#3D231D]">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <!-- Printable Receipt Area -->
        <div id="printable-receipt" class="max-w-[320px] mx-auto bg-white p-3.5 rounded-xl border border-[#EADBCE] font-mono text-[11px] leading-snug text-[#111]">
            <div class="text-center pb-2 border-b border-dashed border-[#8A7A75]">
                <h4 class="font-extrabold text-sm uppercase tracking-wider text-[#111]">d'nale caffe</h4>
                <p class="text-[10px] text-[#555]">Jl. Boulevard Kopi No. 8, Jakarta</p>
                <p class="text-[10px] text-[#555]">Telp: +62 812-3456-7890</p>
            </div>

            <div class="py-2 border-b border-dashed border-[#8A7A75] text-[10px] space-y-0.5">
                <div class="flex justify-between items-baseline gap-3"><span>No</span><span id="rcp-order-number" class="font-bold text-right">-</span></div>
                <div class="flex justify-between items-baseline gap-3"><span>Waktu</span><span id="rcp-date" class="text-right">-</span></div>
                <div class="flex justify-between items-baseline gap-3"><span>Kasir</span><span id="rcp-cashier" class="text-right">-</span></div>
                <div class="flex justify-between items-baseline gap-3"><span>Pelanggan</span><span id="rcp-customer" class="font-semibold text-right">-</span></div>
                <div class="flex justify-between items-baseline gap-3"><span>Tipe</span><span id="rcp-type" class="font-bold text-right">-</span></div>
                <div class="flex justify-between items-baseline gap-3"><span>Meja</span><span id="rcp-table" class="text-right">-</span></div>
            </div>

            <div id="rcp-items" class="py-2 border-b border-dashed border-[#8A7A75] space-y-1 text-[11px]">
                <!-- Items populated via JS -->
            </div>

            <div class="py-2 space-y-1 border-b border-dashed border-[#8A7A75] text-[10px]">
                <div class="flex justify-between items-baseline gap-3"><span>Subtotal</span><span id="rcp-subtotal" class="text-right tabular-nums">Rp 0</span></div>
                <div class="receipt-total-row flex justify-between items-baseline gap-3 font-extrabold text-xs pt-1.5 mt-1 border-t border-dashed border-[#8A7A75]"><span>TOTAL</span><span id="rcp-total" class="text-right tabular-nums">Rp 0</span></div>
                <div class="flex justify-between items-baseline gap-3 pt-0.5"><span>Metode</span><span id="rcp-payment-method" class="font-bold text-right uppercase">CASH</span></div>
                <div id="rcp-row-cash" class="flex justify-between items-baseline gap-3"><span>Tunai</span><span id="rcp-cash" class="text-right tabular-nums">Rp 0</span></div>
                <div id="rcp-row-change" class="flex justify-between items-baseline gap-3 font-bold"><span>Kembali</span><span id="rcp-change" class="text-right tabular-nums">Rp 0</span></div>
            </div>

            <div class="receipt-footer text-center pt-2 text-[10px] text-[#555] space-y-0.5">
                <p class="font-semibold text-[#111]">Terima kasih atas kunjungan Anda!</p>
                <p>Follow IG: @dnalecaffe</p>
            </div>
        </div>

        <!-- Buttons -->
        <div class="grid grid-cols-2 gap-2 mt-4">
            <button type="button" onclick="printReceipt()" class="py-2.5 bg-[#FAF6F0] hover:bg-[#D9A05B] hover:text-white border border-[#EADBCE] text-xs font-bold rounded-xl text-[#3D231D] flex items-center justify-center gap-1.5 transition-colors">
                <i class="fa-solid fa-print"></i>
                <span>Cetak Struk</span>
            </button>
            <button type="button" onclick="closeReceiptModal()" class="py-2.5 bg-[#3D231D] hover:bg-[#2A1713] text-white text-xs font-bold rounded-xl flex items-center justify-center gap-1.5 transition-colors">
                <i class="fa-solid fa-plus"></i>
                <span>Order Baru</span>
            </button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // State management for POS
    const menusData = @json($menus);
    let orderType = 'dine_in';
    let cart = [];
    let currentModalMenu = null;
    let modalSelectedVariants = [];
    let modalQuantity = 1;

    // Set Order Type (Dine In / Take Away)
    function setOrderType(type) {
        orderType = type;
        const btnDine = document.getElementById('btn-type-dine-in');
        const btnTake = document.getElementById('btn-type-take-away');
        const tableWrapper = document.getElementById('table-select-wrapper');

        if (type === 'dine_in') {
            btnDine.className = 'py-1.5 px-3 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 bg-[#3D231D] text-white shadow-xs';
            btnTake.className = 'py-1.5 px-3 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 text-[#8A7A75] hover:text-[#3D231D]';
            tableWrapper.style.display = 'flex';
        } else {
            btnTake.className = 'py-1.5 px-3 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 bg-[#3D231D] text-white shadow-xs';
            btnDine.className = 'py-1.5 px-3 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-1.5 text-[#8A7A75] hover:text-[#3D231D]';
            tableWrapper.style.display = 'none';
        }
    }

    // ── State filter aktif ──────────────────────────────────────────────
    let activeCategoryId = 'all';

    // Filter Menus by Category
    function filterCategory(catId, button) {
        activeCategoryId = catId;

        // Reset semua pill ke style non-aktif, pertahankan icon di dalam
        document.querySelectorAll('.cat-pill').forEach(btn => {
            btn.classList.remove('bg-[#D9A05B]', 'text-white', 'shadow-xs', 'font-bold', 'active');
            btn.classList.add('bg-[#FAF6F0]', 'text-[#3D231D]', 'font-semibold');
            // Kembalikan warna icon ke amber
            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.remove('text-white');
                icon.classList.add('text-[#C88A42]');
            }
        });

        // Aktifkan pill yang diklik
        button.classList.remove('bg-[#FAF6F0]', 'text-[#3D231D]', 'font-semibold');
        button.classList.add('bg-[#D9A05B]', 'text-white', 'shadow-xs', 'font-bold', 'active');
        const activeIcon = button.querySelector('i');
        if (activeIcon) {
            activeIcon.classList.remove('text-[#C88A42]');
            activeIcon.classList.add('text-white');
        }

        applyFilters();
    }

    // Filter Menus by Search
    function filterMenus() {
        applyFilters();
    }

    // ── Fungsi filter terpadu: kategori + pencarian ─────────────────────
    function applyFilters() {
        const searchVal = document.getElementById('pos-search').value.toLowerCase().trim();
        const cards     = document.querySelectorAll('.menu-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const matchesCat    = activeCategoryId === 'all' || card.dataset.category === String(activeCategoryId);
            const matchesSearch = searchVal === '' || card.dataset.name.includes(searchVal);

            if (matchesCat && matchesSearch) {
                card.style.display = '';   // kembalikan ke default (flex dari class Tailwind)
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        document.getElementById('no-menus-message').classList.toggle('hidden', visibleCount > 0);
    }

    // Open Menu Customize Modal
    function getCartQtyForMenu(menuId) {
        return cart
            .filter(item => item.menu_id === menuId)
            .reduce((sum, item) => sum + item.quantity, 0);
    }

    function openMenuModal(menuId) {
        const menu = menusData.find(m => m.id === menuId);
        if (!menu) return;

        const remainingForCart = Number(menu.stock || 0) - getCartQtyForMenu(menu.id);
        if (remainingForCart <= 0) {
            alert(`Stok ${menu.name} tidak mencukupi atau sudah mencapai batas stok tersisa (${menu.stock}).`);
            return;
        }

        currentModalMenu = menu;
        modalQuantity = 1;
        modalSelectedVariants = [];

        document.getElementById('modal-menu-name').textContent = menu.name;
        document.getElementById('modal-menu-price').textContent = 'Rp ' + Number(menu.price).toLocaleString('id-ID') + ` • Stok: ${remainingForCart}`;
        document.getElementById('modal-menu-notes').value = '';
        document.getElementById('modal-qty').textContent = '1';

        const variantsContainer = document.getElementById('modal-variants-container');
        variantsContainer.innerHTML = '';

        if (menu.variants && menu.variants.length > 0) {
            menu.variants.forEach((v, vIdx) => {
                const group = document.createElement('div');
                group.className = 'space-y-1.5';
                
                let optionsHtml = '';
                v.options.forEach((opt, oIdx) => {
                    const extraPrice = Number(opt.additional_price);
                    const extraText = extraPrice > 0 ? ` (+Rp ${extraPrice.toLocaleString('id-ID')})` : '';
                    const isChecked = oIdx === 0 ? 'checked' : '';

                    optionsHtml += `
                        <label class="flex items-center justify-between p-2.5 bg-[#FAF6F0] rounded-xl border border-[#EADBCE] cursor-pointer hover:border-[#D9A05B]">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="variant_${vIdx}" value="${opt.name}" data-price="${extraPrice}" ${isChecked} onchange="recalculateModalPrice()" class="text-[#D9A05B] focus:ring-[#D9A05B]">
                                <span class="text-xs font-semibold text-[#3D231D]">${opt.name}</span>
                            </div>
                            <span class="text-[11px] font-bold text-[#C88A42]">${extraText}</span>
                        </label>
                    `;
                });

                group.innerHTML = `
                    <label class="block text-xs font-bold text-[#3D231D]">${v.name}:</label>
                    <div class="space-y-1.5">${optionsHtml}</div>
                `;
                variantsContainer.appendChild(group);
            });
        }

        recalculateModalPrice();
        document.getElementById('modal-menu').classList.remove('hidden');
    }

    function closeMenuModal() {
        document.getElementById('modal-menu').classList.add('hidden');
    }

    function modalChangeQty(delta) {
        if (!currentModalMenu) return;
        const maxQty = Math.max(1, Number(currentModalMenu.stock || 0) - getCartQtyForMenu(currentModalMenu.id));
        const nextQty = modalQuantity + delta;
        if (nextQty > maxQty) {
            alert(`Jumlah melebihi sisa stok ${currentModalMenu.name} (tersisa ${maxQty}).`);
            return;
        }
        modalQuantity = Math.max(1, nextQty);
        document.getElementById('modal-qty').textContent = modalQuantity;
        recalculateModalPrice();
    }

    function recalculateModalPrice() {
        if (!currentModalMenu) return;
        let basePrice = Number(currentModalMenu.price);
        let extraTotal = 0;

        document.querySelectorAll('#modal-variants-container input[type="radio"]:checked').forEach(radio => {
            extraTotal += Number(radio.dataset.price || 0);
        });

        const totalPerUnit = basePrice + extraTotal;
        const grandTotal = totalPerUnit * modalQuantity;
        document.getElementById('modal-item-total').textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
    }

    function confirmAddToCart() {
        if (!currentModalMenu) return;

        const selectedVariants = [];
        document.querySelectorAll('#modal-variants-container input[type="radio"]:checked').forEach(radio => {
            selectedVariants.push({
                name: radio.value,
                additional_price: Number(radio.dataset.price || 0)
            });
        });

        const notes = document.getElementById('modal-menu-notes').value.trim();

        // Calculate unit price including variants
        const variantsExtra = selectedVariants.reduce((sum, v) => sum + v.additional_price, 0);
        const unitPrice = Number(currentModalMenu.price) + variantsExtra;

        // Generate cart item unique key based on menu and variants
        const variantKey = selectedVariants.map(v => v.name).sort().join('|');
        const existingIdx = cart.findIndex(c => c.menu_id === currentModalMenu.id && c.variantKey === variantKey && c.notes === notes);

        if (existingIdx > -1) {
            cart[existingIdx].quantity += modalQuantity;
            cart[existingIdx].subtotal = cart[existingIdx].quantity * unitPrice;
        } else {
            cart.push({
                menu_id: currentModalMenu.id,
                name: currentModalMenu.name,
                unit_price: unitPrice,
                quantity: modalQuantity,
                subtotal: unitPrice * modalQuantity,
                notes: notes,
                variants: selectedVariants,
                variantKey: variantKey,
            });
        }

        closeMenuModal();
        renderCart();
    }

    // Render Cart HTML
    function renderCart() {
        const itemsContainer = document.getElementById('cart-items-container');
        const emptyState = document.getElementById('cart-empty');
        const countEl = document.getElementById('cart-item-count');

        if (cart.length === 0) {
            itemsContainer.innerHTML = '';
            itemsContainer.classList.add('hidden');
            emptyState.classList.remove('hidden');
            countEl.textContent = '0 item dipilih';
            updateTotals();
            return;
        }

        emptyState.classList.add('hidden');
        itemsContainer.classList.remove('hidden');
        itemsContainer.innerHTML = '';
        let totalItems = 0;

        cart.forEach((item, idx) => {
            totalItems += item.quantity;
            const itemRow = document.createElement('div');
            itemRow.className = 'p-3 bg-[#FAF6F0]/80 hover:bg-[#FAF6F0] rounded-xl border border-[#EADBCE] flex flex-col gap-2 transition-all hover:border-[#D9A05B]/60';

            let variantBadges = '';
            if (item.variants && item.variants.length > 0) {
                variantBadges = item.variants.map(v => `<span class="inline-block text-[9px] font-bold bg-white border border-[#EADBCE] text-[#8A7A75] px-1.5 py-0.5 rounded-md mr-1">${v.name}</span>`).join('');
            }

            let notesHtml = item.notes ? `<div class="text-[10px] text-[#C88A42] italic mt-0.5">"${item.notes}"</div>` : '';

            itemRow.innerHTML = `
                <div class="flex items-start justify-between gap-2">
                    <div class="flex-1 min-w-0">
                        <h5 class="text-xs font-bold text-[#3D231D] leading-tight truncate">${item.name}</h5>
                        <div class="mt-1">${variantBadges}</div>
                        ${notesHtml}
                    </div>
                    <span class="text-xs font-extrabold text-[#3D231D] whitespace-nowrap">Rp ${item.subtotal.toLocaleString('id-ID')}</span>
                </div>
                <div class="flex items-center justify-between pt-1.5 border-t border-[#EADBCE]/50">
                    <span class="text-[10px] font-medium text-[#8A7A75]">@ Rp ${item.unit_price.toLocaleString('id-ID')}</span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="updateCartItemQty(${idx}, -1)" class="w-7 h-7 rounded-lg bg-white border border-[#EADBCE] text-[#3D231D] hover:bg-rose-500 hover:text-white hover:border-rose-500 flex items-center justify-center font-bold text-xs shadow-2xs transition-all active:scale-90">-</button>
                        <span class="text-xs font-extrabold text-[#3D231D] w-5 text-center">${item.quantity}</span>
                        <button type="button" onclick="updateCartItemQty(${idx}, 1)" class="w-7 h-7 rounded-lg bg-white border border-[#EADBCE] text-[#3D231D] hover:bg-[#D9A05B] hover:text-white hover:border-[#D9A05B] flex items-center justify-center font-bold text-xs shadow-2xs transition-all active:scale-90">+</button>
                        <button type="button" onclick="removeCartItem(${idx})" class="w-7 h-7 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 ml-1 flex items-center justify-center transition-colors" title="Hapus Item">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </div>
                </div>
            `;
            itemsContainer.appendChild(itemRow);
        });

        countEl.textContent = `${totalItems} item dipilih`;
        updateTotals();
    }

    function updateCartItemQty(index, delta) {
        if (!cart[index]) return;
        if (delta > 0) {
            const item = cart[index];
            const menu = menusData.find(m => m.id === item.menu_id);
            const currentMenuQty = getCartQtyForMenu(item.menu_id);
            if (menu && currentMenuQty + delta > Number(menu.stock || 0)) {
                alert(`Stok ${menu.name} hanya tersisa ${menu.stock}.`);
                return;
            }
        }
        cart[index].quantity += delta;
        if (cart[index].quantity <= 0) {
            cart.splice(index, 1);
        } else {
            cart[index].subtotal = cart[index].quantity * cart[index].unit_price;
        }
        renderCart();
    }

    function removeCartItem(index) {
        cart.splice(index, 1);
        renderCart();
    }

    function resetTransactionState() {
        cart = [];
        pendingCheckoutMethod = null;

        const tableSelect = document.getElementById('select-table');
        if (tableSelect) {
            tableSelect.value = '';
        }

        const customerInput = document.getElementById('input-customer-name');
        if (customerInput) {
            customerInput.value = '';
        }
        document.getElementById('modal-customer-warning')?.classList.add('hidden');
        hideCustomerNameWarning();

        const modalNotes = document.getElementById('modal-menu-notes');
        if (modalNotes) {
            modalNotes.value = '';
        }

        setOrderType('dine_in');
        renderCart();
    }

    function clearCart() {
        const tableVal = document.getElementById('select-table')?.value || '';
        const customerVal = (document.getElementById('input-customer-name')?.value || '').trim();
        const hasActiveState = cart.length > 0 || tableVal !== '' || customerVal !== '' || orderType !== 'dine_in';

        if (!hasActiveState) return;
        if (!confirm('Apakah Anda yakin ingin mereset seluruh keranjang, nama pelanggan, dan pilihan meja?')) return;

        resetTransactionState();
    }

    // Calculate Subtotal & Grand Total
    function updateTotals() {
        const subtotal = cart.reduce((sum, item) => sum + item.subtotal, 0);
        const total = subtotal;

        document.getElementById('calc-subtotal').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
        document.getElementById('calc-total').textContent = 'Rp ' + total.toLocaleString('id-ID');
    }

    let pendingCheckoutMethod = null;

    function showCustomerNameWarning() {
        const customerInput = document.getElementById('input-customer-name');
        const warningText = document.getElementById('customer-name-warning');
        if (customerInput) {
            customerInput.classList.remove('border-[#EADBCE]');
            customerInput.classList.add('border-amber-500', 'ring-2', 'ring-amber-400/50', 'bg-amber-50/40');
        }
        if (warningText) {
            warningText.classList.remove('hidden');
        }
    }

    function hideCustomerNameWarning() {
        const customerInput = document.getElementById('input-customer-name');
        const warningText = document.getElementById('customer-name-warning');
        if (customerInput) {
            customerInput.classList.remove('border-amber-500', 'ring-2', 'ring-amber-400/50', 'bg-amber-50/40');
            customerInput.classList.add('border-[#EADBCE]');
        }
        if (warningText) {
            warningText.classList.add('hidden');
        }
    }

    function closeCustomerWarningModal() {
        pendingCheckoutMethod = null;
        document.getElementById('modal-customer-warning')?.classList.add('hidden');
    }

    function focusCustomerNameInput() {
        pendingCheckoutMethod = null;
        document.getElementById('modal-customer-warning')?.classList.add('hidden');
        showCustomerNameWarning();
        const customerInput = document.getElementById('input-customer-name');
        if (customerInput) {
            customerInput.focus();
        }
    }

    function proceedWithoutCustomerName() {
        const method = pendingCheckoutMethod;
        pendingCheckoutMethod = null;
        document.getElementById('modal-customer-warning')?.classList.add('hidden');
        if (method) {
            openPaymentModal(method);
        }
    }

    function openPaymentModal(method) {
        const total = cart.reduce((sum, item) => sum + item.subtotal, 0);

        if (method === 'cash') {
            document.getElementById('cash-modal-total').textContent = 'Rp ' + total.toLocaleString('id-ID');
            document.getElementById('input-cash-given').value = total;
            calculateChange();
            document.getElementById('modal-cash').classList.remove('hidden');
        } else if (method === 'qris') {
            document.getElementById('qris-modal-total').textContent = 'Rp ' + total.toLocaleString('id-ID');
            document.getElementById('modal-qris').classList.remove('hidden');
        }
    }

    // Checkout Flow (Cash or QRIS)
    function processCheckout(method) {
        if (cart.length === 0) {
            alert('Keranjang masih kosong. Silakan pilih menu.');
            return;
        }

        if (orderType === 'dine_in') {
            const tableSelect = document.getElementById('select-table');
            const tableVal = tableSelect.value;
            if (!tableVal) {
                alert('Silakan pilih nomor meja untuk pesanan Dine In.');
                tableSelect.focus();
                return;
            }
            const selectedOption = tableSelect.options[tableSelect.selectedIndex];
            if (selectedOption && (selectedOption.disabled || selectedOption.dataset.status !== 'available')) {
                const statusLabel = selectedOption.dataset.status === 'occupied' ? 'Terisi' : 'Dipesan';
                alert('Meja yang dipilih sedang berstatus ' + statusLabel + ' dan tidak dapat dipilih untuk pesanan baru.');
                tableSelect.value = '';
                tableSelect.focus();
                return;
            }
        }

        const customerName = (document.getElementById('input-customer-name')?.value || '').trim();
        if (customerName === '') {
            pendingCheckoutMethod = method;
            showCustomerNameWarning();
            document.getElementById('modal-customer-warning')?.classList.remove('hidden');
            return;
        }

        openPaymentModal(method);
    }

    function calculateChange() {
        const total = cart.reduce((sum, item) => sum + item.subtotal, 0);
        const given = Number(document.getElementById('input-cash-given').value || 0);
        const change = Math.max(0, given - total);

        document.getElementById('cash-modal-change').textContent = 'Rp ' + change.toLocaleString('id-ID');
    }

    function setCashPreset(val) {
        const total = cart.reduce((sum, item) => sum + item.subtotal, 0);

        if (val === 'exact') {
            document.getElementById('input-cash-given').value = total;
        } else {
            document.getElementById('input-cash-given').value = val;
        }
        calculateChange();
    }

    // Submit Order to Server API
    function submitOrder(method) {
        const tableId = orderType === 'dine_in' ? document.getElementById('select-table').value : null;
        const customerName = (document.getElementById('input-customer-name')?.value || '').trim();
        const cashGiven = method === 'cash' ? Number(document.getElementById('input-cash-given').value || 0) : null;

        const payload = {
            order_type: orderType,
            cafe_table_id: tableId,
            customer_name: customerName !== '' ? customerName : null,
            payment_method: method,
            payment_status: 'paid',
            cash_given: cashGiven,
            items: cart.map(item => ({
                menu_id: item.menu_id,
                quantity: item.quantity,
                notes: item.notes,
                variants: item.variants,
            }))
        };

        const btn = method === 'cash' ? document.getElementById('btn-confirm-cash') : document.getElementById('btn-confirm-qris');
        const originalBtnHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses Transaksi...';

        fetch('{{ route("pos.order") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload)
        })
        .then(async res => {
            const responseData = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(responseData.message || 'Server returned status ' + res.status);
            }
            return responseData;
        })
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalBtnHtml;

            if (data.success) {
                if (Array.isArray(data.updated_menus)) {
                    data.updated_menus.forEach(updated => {
                        const localMenu = menusData.find(m => m.id === updated.id);
                        if (localMenu) {
                            localMenu.stock = updated.stock;
                            localMenu.is_available = updated.is_available;
                        }
                        const stockBadge = document.getElementById(`pos-menu-stock-${updated.id}`);
                        if (stockBadge) {
                            stockBadge.textContent = `Stok: ${updated.stock}`;
                            stockBadge.className = updated.stock <= 5
                                ? 'text-[10px] font-bold px-2 py-0.5 rounded-md border shrink-0 bg-amber-50 border-amber-200 text-amber-800'
                                : 'text-[10px] font-bold px-2 py-0.5 rounded-md border shrink-0 bg-emerald-50 border-emerald-200 text-emerald-700';
                        }
                        const cardEl = document.getElementById(`pos-menu-card-${updated.id}`);
                        if (cardEl && (!updated.is_available || updated.stock <= 0)) {
                            cardEl.remove();
                        }
                    });
                }

                if (orderType === 'dine_in' && tableId) {
                    const tableSelect = document.getElementById('select-table');
                    const usedOption = tableSelect?.querySelector(`option[value="${tableId}"]`);
                    if (usedOption) {
                        usedOption.disabled = true;
                        usedOption.dataset.status = 'occupied';
                        usedOption.className = 'text-slate-400 bg-slate-100';
                        const tblNum = usedOption.dataset.tableNumber || '';
                        const tblCap = usedOption.dataset.capacity || '';
                        if (tblNum !== '') {
                            usedOption.textContent = `${tblNum} (Kapasitas: ${tblCap}) - Terisi`;
                        }
                    }
                }

                // Close checkout modals
                document.getElementById('modal-cash').classList.add('hidden');
                document.getElementById('modal-qris').classList.add('hidden');

                // Reset entire transaction state (cart, table selection, customer name, order type)
                resetTransactionState();

                // Show receipt modal
                try {
                    showReceipt(data.receipt);
                } catch (receiptErr) {
                    console.error('Receipt rendering error:', receiptErr);
                    alert('Transaksi berhasil! Namun terjadi kesalahan saat menampilkan struk.');
                }
            } else {
                alert(data.message || 'Gagal menyimpan pesanan.');
            }
        })
        .catch(err => {
            console.error('Order submission error:', err);
            btn.disabled = false;
            btn.innerHTML = originalBtnHtml;
            alert(err.message || 'Terjadi kesalahan saat memproses transaksi.');
        });
    }

    // Show Receipt Modal
    function showReceipt(rcp) {
        document.getElementById('rcp-order-number').textContent = rcp.order_number;
        document.getElementById('rcp-date').textContent = rcp.date;
        document.getElementById('rcp-cashier').textContent = rcp.cashier;
        document.getElementById('rcp-customer').textContent = rcp.customer_name || 'Pelanggan Umum';
        document.getElementById('rcp-type').textContent = rcp.order_type;
        document.getElementById('rcp-table').textContent = rcp.table_number;

        const itemsContainer = document.getElementById('rcp-items');
        itemsContainer.innerHTML = '';
        rcp.items.forEach(it => {
            const vText = it.variants && it.variants.length > 0 ? ` (${it.variants.join(', ')})` : '';
            const row = document.createElement('div');
            row.className = 'flex justify-between items-start gap-2';
            row.innerHTML = `
                <span class="flex-1 text-left">${it.quantity}x ${it.name}${vText}</span>
                <span class="shrink-0 text-right font-semibold tabular-nums">${it.formatted_subtotal}</span>
            `;
            itemsContainer.appendChild(row);
        });

        document.getElementById('rcp-subtotal').textContent = rcp.formatted_subtotal;
        document.getElementById('rcp-total').textContent = rcp.formatted_total;
        document.getElementById('rcp-payment-method').textContent = rcp.payment_method;

        if (rcp.cash_given) {
            document.getElementById('rcp-row-cash').classList.remove('hidden');
            document.getElementById('rcp-row-change').classList.remove('hidden');
            document.getElementById('rcp-cash').textContent = rcp.formatted_cash_given;
            document.getElementById('rcp-change').textContent = rcp.formatted_change;
        } else {
            document.getElementById('rcp-row-cash').classList.add('hidden');
            document.getElementById('rcp-row-change').classList.add('hidden');
        }

        document.getElementById('modal-receipt').classList.remove('hidden');
    }

    function closeReceiptModal() {
        document.getElementById('modal-receipt').classList.add('hidden');
    }

    function printReceipt() {
        openMonochromeReceiptPrintWindow('printable-receipt', "Struk Pembayaran - d'nale caffe");
    }
</script>
@endpush
