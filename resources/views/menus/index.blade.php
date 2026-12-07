@extends('layouts.app')

@section('title', 'Daftar Menu')

@section('page_title', 'Daftar Produk')
@section('page_subtitle', auth()->user()?->role === 'admin' ? 'Kelola harga, stok, dan ketersediaan menu' : 'Pantau sisa stok dan status ketersediaan produk')

@section('header_actions')
    <div class="flex items-center gap-2.5">
        <button type="button"
                onclick="window.location.reload()"
                class="inline-flex items-center gap-2 bg-white hover:bg-[#FAF6F0] border border-[#EADBCE] hover:border-[#D9A05B] text-[#3D231D] px-4 py-2 rounded-xl text-xs font-semibold shadow-xs transition-all duration-200 cursor-pointer active:scale-95">
            <i class="fa-solid fa-rotate text-[#C88A42]"></i>
            <span>Muat Ulang</span>
        </button>
        @if(auth()->user()?->role === 'admin')
        <a href="{{ route('menus.create') }}"
           class="inline-flex items-center gap-2 bg-[#3D231D] hover:bg-[#2A1713] text-white px-4 py-2 rounded-xl text-sm font-semibold shadow-sm transition-all duration-200 active:scale-95">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Tambah Menu</span>
        </a>
        @endif
    </div>
@endsection

@section('content')

{{-- ─────────────────────────────────────────────── --}}
{{-- FILTER & PENCARIAN                              --}}
{{-- ─────────────────────────────────────────────── --}}
<div class="bg-white rounded-2xl shadow-[0_2px_12px_-2px_rgba(61,35,29,0.08)] border border-[#EADBCE] p-5 mb-6">
    <form method="GET" action="{{ route('menus.index') }}" id="filter-form">
        <div class="flex flex-col sm:flex-row gap-3 items-end">

            {{-- Cari Menu --}}
            <div class="flex-1 min-w-0">
                <label class="block text-xs font-semibold text-[#3D231D] mb-1.5 tracking-wide">Cari Menu</label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#C88A42]">
                        <i class="fa-solid fa-magnifying-glass text-sm"></i>
                    </span>
                    <input type="text" name="search" id="input-search"
                           value="{{ $search }}"
                           placeholder="Nama atau kode menu"
                           autocomplete="off"
                           class="w-full pl-9 pr-4 py-2.5 text-sm rounded-xl border border-[#EADBCE] bg-[#FAF6F0] text-[#2D2422] placeholder-[#B9A99A] focus:outline-none focus:ring-2 focus:ring-[#D9A05B]/40 focus:border-[#D9A05B] transition-all">
                </div>
            </div>

            {{-- Kategori --}}
            <div class="w-full sm:w-52">
                <label class="block text-xs font-semibold text-[#3D231D] mb-1.5 tracking-wide">Kategori</label>
                <div class="relative">
                    <select name="category_id" id="select-category"
                            onchange="document.getElementById('filter-form').submit()"
                            class="w-full appearance-none px-4 py-2.5 text-sm rounded-xl border border-[#EADBCE] bg-[#FAF6F0] text-[#2D2422] focus:outline-none focus:ring-2 focus:ring-[#D9A05B]/40 focus:border-[#D9A05B] transition-all pr-9 cursor-pointer">
                        <option value="">Semua kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}"
                                {{ $categoryId !== '' && (int)$categoryId === $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[#C88A42]">
                        <i class="fa-solid fa-chevron-down text-xs"></i>
                    </span>
                </div>
            </div>

            {{-- Ketersediaan --}}
            <div class="w-full sm:w-44">
                <label class="block text-xs font-semibold text-[#3D231D] mb-1.5 tracking-wide">Ketersediaan</label>
                <div class="relative">
                    <select name="available" id="select-available"
                            onchange="document.getElementById('filter-form').submit()"
                            class="w-full appearance-none px-4 py-2.5 text-sm rounded-xl border border-[#EADBCE] bg-[#FAF6F0] text-[#2D2422] focus:outline-none focus:ring-2 focus:ring-[#D9A05B]/40 focus:border-[#D9A05B] transition-all pr-9 cursor-pointer">
                        <option value="">Semua</option>
                        <option value="1" {{ $available === '1' ? 'selected' : '' }}>Tersedia</option>
                        <option value="0" {{ $available === '0' ? 'selected' : '' }}>Tidak Tersedia</option>
                    </select>
                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[#C88A42]">
                        <i class="fa-solid fa-chevron-down text-xs"></i>
                    </span>
                </div>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex gap-2 flex-shrink-0">
                <button type="submit"
                        class="inline-flex items-center gap-2 bg-[#3D231D] hover:bg-[#2A1713] text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-all duration-200 active:scale-95">
                    <i class="fa-solid fa-filter text-xs"></i>
                    Terapkan
                </button>
                <a href="{{ route('menus.index') }}"
                   class="inline-flex items-center gap-2 bg-white hover:bg-[#FAF6F0] border border-[#EADBCE] hover:border-[#D9A05B] text-[#3D231D] px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 active:scale-95">
                    <i class="fa-solid fa-rotate-left text-xs text-[#C88A42]"></i>
                    Reset
                </a>
            </div>
        </div>

        {{-- Indikator filter aktif --}}
        @if($categoryId !== '' || $search !== '' || $available !== '')
        <div class="flex items-center gap-2 mt-3 pt-3 border-t border-[#F5EDE3]">
            <span class="text-xs text-[#8A7A75]">Filter aktif:</span>
            @if($categoryId !== '')
                @php $activeCat = $categories->firstWhere('id', (int)$categoryId); @endphp
                <span class="inline-flex items-center gap-1 text-xs font-semibold bg-[#FDF6ED] text-[#C88A42] border border-[#EADBCE] px-2.5 py-1 rounded-full">
                    <i class="fa-solid fa-tags text-[10px]"></i>
                    {{ $activeCat?->name ?? 'Kategori' }}
                </span>
            @endif
            @if($search !== '')
                <span class="inline-flex items-center gap-1 text-xs font-semibold bg-[#FDF6ED] text-[#C88A42] border border-[#EADBCE] px-2.5 py-1 rounded-full">
                    <i class="fa-solid fa-magnifying-glass text-[10px]"></i>
                    "{{ $search }}"
                </span>
            @endif
            @if($available === '1')
                <span class="inline-flex items-center gap-1 text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-full">
                    <i class="fa-solid fa-circle text-[8px]"></i> Tersedia
                </span>
            @elseif($available === '0')
                <span class="inline-flex items-center gap-1 text-xs font-semibold bg-rose-50 text-rose-600 border border-rose-200 px-2.5 py-1 rounded-full">
                    <i class="fa-solid fa-circle text-[8px]"></i> Habis
                </span>
            @endif
        </div>
        @endif
    </form>
</div>

{{-- ─────────────────────────────────────────────── --}}
{{-- INFO ROW: Jumlah hasil + summary                --}}
{{-- ─────────────────────────────────────────────── --}}
<div class="flex items-center justify-between mb-4">
    <p class="text-sm text-[#8A7A75]">
        Menampilkan
        <span class="font-semibold text-[#3D231D]">{{ $menus->total() }}</span>
        produk
        @if($search || $categoryId)
            <span class="text-[#C88A42]">(difilter)</span>
        @endif
    </p>
    <div class="flex items-center gap-2 text-xs text-[#8A7A75]">
        <span class="flex items-center gap-1">
            <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-400"></span> Tersedia
        </span>
        <span class="flex items-center gap-1 ml-2">
            <span class="inline-block w-2.5 h-2.5 rounded-full bg-rose-400"></span> Habis
        </span>
    </div>
</div>

{{-- ─────────────────────────────────────────────── --}}
{{-- GRID KATALOG MENU                               --}}
{{-- ─────────────────────────────────────────────── --}}
@if($menus->isEmpty())
    <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-16 text-center">
        <div class="w-16 h-16 bg-[#FAF6F0] rounded-2xl flex items-center justify-center mx-auto mb-4">
            <i class="fa-solid fa-book-open text-[#D9A05B] text-2xl"></i>
        </div>
        <p class="text-[#3D231D] font-semibold text-base mb-1">Belum ada menu</p>
        <p class="text-[#8A7A75] text-sm mb-5">{{ auth()->user()?->role === 'admin' ? 'Tambahkan produk pertama ke katalog kafe.' : 'Belum ada produk yang terdaftar pada katalog kafe.' }}</p>
        @if(auth()->user()?->role === 'admin')
        <a href="{{ route('menus.create') }}"
           class="inline-flex items-center gap-2 bg-[#3D231D] hover:bg-[#2A1713] text-white px-5 py-2.5 rounded-xl text-sm font-semibold transition-all">
            <i class="fa-solid fa-plus text-xs"></i> Tambah Menu
        </a>
        @endif
    </div>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-5">
        @foreach($menus as $menu)
        @php
            $price      = (float) $menu->price;
            $modal      = round($price * 0.65, 0);
            $margin     = $price - $modal;
            $isFav      = false; // deteksi favorit via orderDetails tidak di-eager-load di halaman ini
            $codePrefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $menu->category?->name ?? 'PRD'), 0, 3));
            $codeSuffix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $menu->name), 0, 3));
            $code       = $codePrefix . '-' . $codeSuffix;
        @endphp

        <div class="bg-white rounded-2xl shadow-[0_2px_12px_-2px_rgba(61,35,29,0.08)] border border-[#EADBCE] overflow-hidden flex flex-col transition-all duration-200 hover:shadow-[0_6px_20px_-4px_rgba(61,35,29,0.14)] hover:-translate-y-0.5 group">

            {{-- ── BADGE ROW (TOP) ── --}}
            <div class="flex items-center gap-1.5 px-4 pt-3.5 pb-0 flex-wrap">
                {{-- Kode produk --}}
                <span class="text-[10px] font-bold tracking-widest uppercase px-2 py-0.5 rounded-full bg-[#FAF6F0] text-[#8A7A75] border border-[#EADBCE]">
                    {{ $code }}
                </span>
                {{-- Favorit --}}
                @if($isFav)
                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-[#3D231D] text-[#D9A05B]">
                    <i class="fa-solid fa-star text-[8px] mr-0.5"></i>Favorit
                </span>
                @endif
                {{-- Ketersediaan --}}
                @if($menu->is_available)
                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 ml-auto">
                    <i class="fa-solid fa-circle text-[7px] mr-0.5 text-emerald-500"></i>Tersedia
                </span>
                @else
                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-rose-50 text-rose-600 border border-rose-200 ml-auto">
                    <i class="fa-solid fa-circle text-[7px] mr-0.5 text-rose-400"></i>Habis
                </span>
                @endif
            </div>

            {{-- ── GAMBAR PRODUK ── --}}
            <div class="mx-4 mt-3 rounded-xl overflow-hidden bg-[#FAF6F0] border border-[#EADBCE] aspect-[4/3] flex items-center justify-center relative">
                @if($menu->image)
                    <img src="{{ asset($menu->image) }}"
                         alt="{{ $menu->name }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div style="display:none" class="w-full h-full flex flex-col items-center justify-center gap-2">
                        @php
                            $catSlug = $menu->category?->slug ?? '';
                            $placeholderIcon = match(true) {
                                $catSlug === 'coffee'      => ['fa-mug-hot',    'text-[#8A5A44]'],
                                $catSlug === 'non-coffee'  => ['fa-glass-water','text-teal-500'],
                                $catSlug === 'dessert'     => ['fa-cake-candles','text-pink-400'],
                                $catSlug === 'main-course' => ['fa-bowl-food',  'text-amber-700'],
                                $catSlug === 'snacks'      => ['fa-cookie-bite','text-orange-400'],
                                default                    => ['fa-utensils',   'text-[#D9A05B]'],
                            };
                        @endphp
                        <i class="fa-solid {{ $placeholderIcon[0] }} text-4xl {{ $placeholderIcon[1] }} opacity-50"></i>
                        <span class="text-[10px] font-medium text-[#B9A99A] uppercase tracking-wider">No Image</span>
                    </div>
                @else
                    {{-- Placeholder icon berdasarkan kategori --}}
                    @php
                        $catSlug = $menu->category?->slug ?? '';
                        $placeholderIcon = match(true) {
                            $catSlug === 'coffee'      => ['fa-mug-hot',    'text-[#8A5A44]'],
                            $catSlug === 'non-coffee'  => ['fa-glass-water','text-teal-500'],
                            $catSlug === 'dessert'     => ['fa-cake-candles','text-pink-400'],
                            $catSlug === 'main-course' => ['fa-bowl-food',  'text-amber-700'],
                            $catSlug === 'snacks'      => ['fa-cookie-bite','text-orange-400'],
                            default                    => ['fa-utensils',   'text-[#D9A05B]'],
                        };
                    @endphp
                    <div class="flex flex-col items-center gap-2">
                        <i class="fa-solid {{ $placeholderIcon[0] }} text-4xl {{ $placeholderIcon[1] }} opacity-50"></i>
                        <span class="text-[10px] font-medium text-[#B9A99A] uppercase tracking-wider">No Image</span>
                    </div>
                @endif
                {{-- Overlay toggle availability (Khusus Admin) --}}
                @if(auth()->user()?->role === 'admin' && $menu->stock > 0)
                <button type="button"
                        onclick="toggleAvail({{ $menu->id }}, this)"
                        title="{{ $menu->is_available ? 'Tandai Habis' : 'Tandai Tersedia' }}"
                        class="absolute top-2 right-2 w-7 h-7 rounded-lg {{ $menu->is_available ? 'bg-emerald-500 hover:bg-emerald-600' : 'bg-rose-400 hover:bg-rose-500' }} text-white flex items-center justify-center shadow transition-all duration-200 text-xs opacity-0 group-hover:opacity-100 cursor-pointer">
                    <i class="fa-solid {{ $menu->is_available ? 'fa-eye' : 'fa-eye-slash' }}"></i>
                </button>
                @endif
            </div>

            {{-- ── INFO PRODUK ── --}}
            @php
                $stockBadgeClass = $menu->stock <= 0
                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                    : ($menu->stock <= 5
                        ? 'bg-amber-50 text-amber-800 border-amber-200'
                        : 'bg-emerald-50 text-emerald-700 border-emerald-200');
            @endphp
            <div class="px-4 pt-3 {{ auth()->user()?->role === 'admin' ? 'pb-3' : 'pb-4' }}">
                <div class="flex items-center justify-between gap-2 mb-0.5">
                    <p class="text-[10px] font-bold tracking-widest uppercase text-[#C88A42] truncate">
                        {{ $menu->category?->name ?? 'Tanpa Kategori' }}
                    </p>
                    <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-0.5 rounded-full border shrink-0 {{ $stockBadgeClass }}">
                        <i class="fa-solid fa-boxes-stacked text-[9px]"></i>
                        <span>Stok: {{ $menu->stock }}</span>
                    </span>
                </div>
                <h3 class="text-[15px] font-bold text-[#2D2422] leading-tight mb-1">{{ $menu->name }}</h3>
                <p class="text-lg font-extrabold text-[#3D231D]">
                    Rp {{ number_format($price, 0, ',', '.') }}
                </p>
                <p class="text-[11px] text-[#8A7A75] mt-0.5">
                    Modal Rp {{ number_format($modal, 0, ',', '.') }}
                    <span class="text-[#C88A42]">·</span>
                    Margin Rp {{ number_format($margin, 0, ',', '.') }}
                </p>
            </div>

            {{-- ── TOMBOL AKSI (KHUSUS ADMIN) ── --}}
            @if(auth()->user()?->role === 'admin')
            <div class="mt-auto px-4 pb-4 pt-3 border-t border-[#F5EDE3] space-y-2">
                <button type="button"
                        onclick='openStockModal(@json(["id" => $menu->id, "name" => $menu->name, "stock" => (int) $menu->stock]))'
                        class="w-full inline-flex items-center justify-center gap-2 bg-gradient-to-r from-[#D9A05B] to-[#C88A42] hover:brightness-105 text-white px-3 py-2 rounded-xl text-xs font-bold transition-all duration-200 shadow-xs cursor-pointer active:scale-95">
                    <i class="fa-solid fa-boxes-packing text-[11px]"></i>
                    <span>Kelola Stok</span>
                </button>

                {{-- Ubah & Hapus (Khusus Admin) --}}
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('menus.edit', $menu) }}"
                       onclick='event.preventDefault(); openEditMenuConfirmModal(@json(["name" => $menu->name, "url" => route("menus.edit", $menu)]))'
                       class="inline-flex items-center justify-center gap-1.5 bg-[#FAF6F0] hover:bg-[#3D231D] hover:text-white border border-[#EADBCE] hover:border-[#3D231D] text-[#3D231D] px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-200 cursor-pointer">
                        <i class="fa-solid fa-pen text-[10px]"></i>
                        <span>Ubah</span>
                    </a>

                    <form id="delete-menu-form-{{ $menu->id }}" method="POST" action="{{ route('menus.destroy', $menu) }}">
                        @csrf
                        @method('DELETE')
                        <button type="button"
                                onclick='openDeleteMenuConfirmModal(@json(["id" => $menu->id, "name" => $menu->name]))'
                                class="w-full inline-flex items-center justify-center gap-1.5 bg-white hover:bg-rose-50 border border-[#EADBCE] hover:border-rose-200 text-rose-500 hover:text-rose-700 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-200 cursor-pointer">
                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
            @endif
        </div>
        @endforeach
    </div>

    {{-- ─────────────────────────────────────────────── --}}
    {{-- PAGINATION                                      --}}
    {{-- ─────────────────────────────────────────────── --}}
    @if($menus->hasPages())
    <div class="mt-8 flex justify-center">
        {{ $menus->links() }}
    </div>
    @endif
@endif

@if(auth()->user()?->role === 'admin')
{{-- ─── MODAL KELOLA STOK PRODUK (KHUSUS ADMIN) ─── --}}
<div id="modal-manage-stock"
     class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4"
     onclick="if (event.target === this) closeStockModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EADBCE] bg-[#FAF6F0] flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-amber-100 border border-amber-200 text-[#C88A42] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-boxes-packing"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-[#3D231D]">Kelola Stok Produk</h3>
                    <p id="stock-modal-menu-name" class="text-xs text-[#C88A42] font-semibold truncate"></p>
                </div>
            </div>
            <button type="button" onclick="closeStockModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between text-xs bg-[#FAF6F0] border border-[#EADBCE] rounded-xl px-4 py-3">
                <span class="text-[#8A7A75] font-semibold">Stok Saat Ini</span>
                <span id="stock-modal-current" class="text-sm font-black text-[#3D231D]">0</span>
            </div>

            <div>
                <label for="stock-modal-amount" class="block text-xs font-bold text-[#3D231D] mb-2">Atur Jumlah Stok</label>
                <div class="flex items-center gap-2.5">
                    <button type="button" id="btn-stock-minus" onclick="stepStock(-1)"
                            class="w-11 h-11 rounded-xl bg-[#FAF6F0] hover:bg-[#3D231D] text-[#3D231D] hover:text-white border border-[#EADBCE] text-base font-black flex items-center justify-center transition-colors shrink-0 cursor-pointer active:scale-95"
                            aria-label="Kurangi stok">
                        <i class="fa-solid fa-minus text-xs"></i>
                    </button>
                    <input type="number" id="stock-modal-amount" min="0" max="100000" value="0"
                           oninput="handleStockInput()" onblur="clampStockInput()"
                           class="flex-1 min-w-0 h-11 px-3 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-center text-base font-extrabold text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none">
                    <button type="button" id="btn-stock-plus" onclick="stepStock(1)"
                            class="w-11 h-11 rounded-xl bg-[#FAF6F0] hover:bg-[#3D231D] text-[#3D231D] hover:text-white border border-[#EADBCE] text-base font-black flex items-center justify-center transition-colors shrink-0 cursor-pointer active:scale-95"
                            aria-label="Tambah stok">
                        <i class="fa-solid fa-plus text-xs"></i>
                    </button>
                </div>
                <div class="flex items-center justify-between mt-2.5 px-1 text-xs">
                    <span class="text-[#8A7A75] font-medium">Stok Akhir:</span>
                    <span id="stock-modal-preview" class="font-extrabold text-emerald-700">0 (Tersedia)</span>
                </div>
            </div>
        </div>

        <div id="stock-modal-footer" class="px-6 py-4 border-t border-[#EADBCE] bg-[#FAF6F0] flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeStockModal()"
                    class="px-4 py-2 rounded-xl bg-white hover:bg-stone-100 border border-[#EADBCE] text-xs font-semibold text-[#3D231D] cursor-pointer">
                Batal
            </button>
            <button type="button" id="btn-confirm-save-stock" onclick="submitStockUpdate()"
                    class="px-5 py-2 rounded-xl bg-[#3D231D] hover:bg-[#2A1713] text-white text-xs font-bold shadow-xs cursor-pointer active:scale-95">
                Simpan Stok
            </button>
        </div>
    </div>
</div>

{{-- ─── MODAL KONFIRMASI UBAH MENU (KHUSUS ADMIN) ─── --}}
<div id="modal-confirm-edit-menu"
     class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4"
     onclick="if (event.target === this) closeEditMenuConfirmModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EADBCE] bg-[#FAF6F0] flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 border border-amber-200 text-[#C88A42] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-pen-to-square"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#3D231D]">Konfirmasi Ubah Menu</h3>
                    <p class="text-[11px] text-[#8A7A75]">Pastikan menu yang ingin diedit sudah benar</p>
                </div>
            </div>
            <button type="button" onclick="closeEditMenuConfirmModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="p-6">
            <p class="text-xs sm:text-sm text-[#2D2422] leading-relaxed">
                Lanjutkan mengubah menu <strong id="confirm-edit-menu-name" class="text-[#3D231D]"></strong>?
            </p>
        </div>

        <div class="px-6 py-4 border-t border-[#EADBCE] bg-[#FAF6F0] flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeEditMenuConfirmModal()"
                    class="px-4 py-2 rounded-xl bg-white hover:bg-stone-100 border border-[#EADBCE] text-xs font-semibold text-[#3D231D] cursor-pointer">
                Batal
            </button>
            <a id="btn-confirm-edit-menu" href="#"
               class="px-5 py-2 rounded-xl bg-[#3D231D] hover:bg-[#2A1713] text-white text-xs font-bold shadow-xs inline-flex items-center gap-1.5 transition-all active:scale-95">
                <i class="fa-solid fa-pen text-[11px] text-[#D9A05B]"></i>
                <span>Ya, Ubah</span>
            </a>
        </div>
    </div>
</div>

{{-- ─── MODAL KONFIRMASI HAPUS MENU (KHUSUS ADMIN) ─── --}}
<div id="modal-confirm-delete-menu"
     class="fixed inset-0 bg-black/65 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4"
     onclick="if (event.target === this) closeDeleteMenuConfirmModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EADBCE] bg-rose-50/70 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#3D231D]">Konfirmasi Hapus Menu</h3>
                    <p class="text-[11px] text-rose-700 font-medium">Tindakan ini tidak dapat dibatalkan</p>
                </div>
            </div>
            <button type="button" onclick="closeDeleteMenuConfirmModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="p-6">
            <p class="text-xs sm:text-sm text-[#2D2422] leading-relaxed">
                Apakah Anda yakin ingin menghapus menu <strong id="confirm-delete-menu-name" class="text-[#3D231D]"></strong>?
            </p>
        </div>

        <div class="px-6 py-4 border-t border-[#EADBCE] bg-[#FAF6F0] flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeDeleteMenuConfirmModal()"
                    class="px-4 py-2 rounded-xl bg-white hover:bg-stone-100 border border-[#EADBCE] text-xs font-semibold text-[#3D231D] cursor-pointer">
                Batal
            </button>
            <button type="button" id="btn-confirm-delete-menu" onclick="confirmDeleteMenu()"
                    class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs inline-flex items-center gap-1.5 cursor-pointer active:scale-95">
                <i class="fa-solid fa-trash-can text-[11px]"></i>
                <span>Ya, Hapus</span>
            </button>
        </div>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
    @if(auth()->user()?->role === 'admin')
    // Toggle availability via AJAX (dari tombol overlay gambar - Khusus Admin)
    async function toggleAvail(menuId, btn) {
        btn.disabled = true;
        try {
            const res = await fetch(`/menus/${menuId}/toggle`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (res.ok && data.success) {
                // Reload halaman untuk refleksi perubahan status
                window.location.reload();
            } else {
                btn.disabled = false;
                alert(data.message || 'Gagal memperbarui status.');
            }
        } catch (e) {
            btn.disabled = false;
        }
    }

    let activeStockMenu = null;

    function openStockModal(menu) {
        activeStockMenu = menu;
        const initialStock = Math.max(0, parseInt(menu.stock ?? 0, 10));
        document.getElementById('stock-modal-menu-name').textContent = menu.name;
        document.getElementById('stock-modal-current').textContent = initialStock;
        document.getElementById('stock-modal-amount').value = initialStock;
        updateStockPreview();
        document.getElementById('modal-manage-stock').classList.remove('hidden');
    }

    function closeStockModal() {
        activeStockMenu = null;
        document.getElementById('modal-manage-stock').classList.add('hidden');
    }

    function getParsedStockValue() {
        const raw = parseInt(document.getElementById('stock-modal-amount').value || '0', 10);
        if (isNaN(raw) || raw < 0) return 0;
        return Math.min(100000, raw);
    }

    function stepStock(delta) {
        const input = document.getElementById('stock-modal-amount');
        const next = Math.max(0, Math.min(100000, getParsedStockValue() + delta));
        input.value = next;
        updateStockPreview();
    }

    function handleStockInput() {
        const input = document.getElementById('stock-modal-amount');
        if (input.value !== '' && parseInt(input.value, 10) < 0) {
            input.value = 0;
        }
        updateStockPreview();
    }

    function clampStockInput() {
        const input = document.getElementById('stock-modal-amount');
        input.value = getParsedStockValue();
        updateStockPreview();
    }

    function updateStockPreview() {
        const nextStock = getParsedStockValue();
        const previewEl = document.getElementById('stock-modal-preview');
        const minusBtn = document.getElementById('btn-stock-minus');

        if (minusBtn) {
            minusBtn.disabled = nextStock <= 0;
            minusBtn.classList.toggle('opacity-40', nextStock <= 0);
            minusBtn.classList.toggle('cursor-not-allowed', nextStock <= 0);
        }

        previewEl.textContent = nextStock === 0 ? '0 (Habis)' : `${nextStock} (Tersedia)`;
        previewEl.className = nextStock === 0 ? 'font-extrabold text-rose-600' : 'font-extrabold text-emerald-700';
    }

    async function submitStockUpdate() {
        if (!activeStockMenu) return;
        const nextStock = getParsedStockValue();
        const btn = document.getElementById('btn-confirm-save-stock');
        const originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        try {
            const res = await fetch(`/menus/${activeStockMenu.id}/stock`, {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    action: 'set',
                    amount: nextStock,
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) {
                window.location.reload();
            } else {
                btn.disabled = false;
                btn.textContent = originalText;
                alert(data.message || 'Gagal memperbarui stok.');
            }
        } catch (e) {
            btn.disabled = false;
            btn.textContent = originalText;
            alert('Terjadi kesalahan jaringan.');
        }
    }

    let pendingDeleteMenuId = null;

    function openEditMenuConfirmModal(menu) {
        document.getElementById('confirm-edit-menu-name').textContent = menu.name;
        document.getElementById('btn-confirm-edit-menu').setAttribute('href', menu.url);
        document.getElementById('modal-confirm-edit-menu').classList.remove('hidden');
    }

    function closeEditMenuConfirmModal() {
        document.getElementById('modal-confirm-edit-menu').classList.add('hidden');
    }

    function openDeleteMenuConfirmModal(menu) {
        pendingDeleteMenuId = menu.id;
        document.getElementById('confirm-delete-menu-name').textContent = menu.name;
        document.getElementById('modal-confirm-delete-menu').classList.remove('hidden');
    }

    function closeDeleteMenuConfirmModal() {
        pendingDeleteMenuId = null;
        document.getElementById('modal-confirm-delete-menu').classList.add('hidden');
    }

    function confirmDeleteMenu() {
        if (!pendingDeleteMenuId) return;
        const form = document.getElementById(`delete-menu-form-${pendingDeleteMenuId}`);
        if (!form) return;
        const btn = document.getElementById('btn-confirm-delete-menu');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-[11px]"></i><span>Menghapus...</span>';
        }
        form.submit();
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeStockModal();
            closeEditMenuConfirmModal();
            closeDeleteMenuConfirmModal();
        }
    });
    @endif
</script>
@endpush
