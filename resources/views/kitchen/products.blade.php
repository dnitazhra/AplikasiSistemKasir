<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Produk — d'nale caffe</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
                    colors: {
                        sidebar: '#3D231D',
                        sidebarHover: '#4A2E2B',
                        sidebarActive: '#5A3830',
                        accent: '#D9A05B',
                        accentHover: '#C88A42',
                        cream: '#FAF6F0',
                        border: '#EADBCE',
                        muted: '#8A7A75',
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: #F1ECE4; }
        ::-webkit-scrollbar-thumb { background: #D9A05B; border-radius: 9999px; }
        #sidebar::-webkit-scrollbar-track { background: #2A1713; }
        #sidebar::-webkit-scrollbar-thumb { background: #4A2E2B; }
    </style>
</head>
<body class="bg-[#FAF6F0] text-[#2D2422] antialiased h-screen overflow-hidden flex">

{{-- ══════════════════════════════════════════════════════ --}}
{{-- SIDEBAR KIRI                                          --}}
{{-- ══════════════════════════════════════════════════════ --}}
<aside id="sidebar" class="w-72 h-screen bg-[#3D231D] flex flex-col flex-shrink-0 shadow-2xl">

    {{-- ── Brand ── --}}
    <div class="p-6 border-b border-[#4A2E2B] flex-shrink-0">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-[#C88A42] to-[#D9A05B] flex items-center justify-center text-white shadow-lg flex-shrink-0">
                <i class="fa-solid fa-mug-hot text-xl"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-white">
                    d'nale <span class="text-[#D9A05B] font-light">caffe</span>
                </h1>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span class="text-xs text-[#D9A05B]/80 font-medium tracking-wider uppercase">POS Kasir</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Nav ── --}}
    <nav class="p-4 flex-1 overflow-y-auto">
        <p class="px-3 py-1.5 text-[11px] font-semibold tracking-wider text-[#D9A05B]/70 uppercase mb-1">Menu</p>
        <div class="space-y-1">

        {{-- Daftar Produk --}}
        <a href="{{ route('kitchen.products') }}"
           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('kitchen.products') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
            <i class="fa-solid fa-book-open text-base w-5 text-center {{ request()->routeIs('kitchen.products') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
            <span>Daftar Produk</span>
        </a>

        {{-- Order List --}}
        <a href="{{ route('kitchen.index') }}"
           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('kitchen.index') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
            <i class="fa-solid fa-list-check text-base w-5 text-center {{ request()->routeIs('kitchen.index') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
            <span>Order List</span>
        </a>

        </div>
    </nav>

    {{-- ── User Footer ── --}}
    <div class="p-4 border-t border-[#4A2E2B] bg-[#2A1713]/80 flex-shrink-0">
        <div class="flex items-center justify-between mb-3 px-2">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#C88A42] to-[#D9A05B] border border-[#D9A05B]/40 flex items-center justify-center text-white font-extrabold text-sm shadow-md flex-shrink-0">
                    {{ strtoupper(substr(auth()->user()->name ?? 'B', 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-white leading-tight truncate w-32" title="{{ auth()->user()->name ?? 'Barista' }}">
                        {{ auth()->user()->name ?? 'Barista' }}
                    </p>
                    <span class="inline-block text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full mt-1 bg-amber-500/20 text-amber-300 border border-amber-500/30">
                        {{ auth()->user()->role ?? 'barista' }}
                    </span>
                </div>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit"
                    class="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-bold rounded-xl text-white bg-rose-700/80 hover:bg-rose-600 transition-all duration-200 shadow-sm hover:shadow active:scale-95 cursor-pointer">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout dari Sistem</span>
            </button>
        </form>
    </div>
</aside>

{{-- ══════════════════════════════════════════════════════ --}}
{{-- KONTEN UTAMA                                          --}}
{{-- ══════════════════════════════════════════════════════ --}}
<div class="flex-1 flex flex-col h-screen overflow-hidden min-w-0">

    {{-- ── Topbar ── --}}
    <header class="bg-white border-b border-[#EADBCE] px-6 py-4 flex items-center justify-between flex-shrink-0 shadow-sm">
        <div>
            <h2 class="text-xl font-bold text-[#3D231D]">Daftar Produk</h2>
            <p class="text-xs text-[#8A7A75] mt-0.5">Pantau sisa stok, lakukan restock/koreksi stok, dan atur ketersediaan menu.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <button type="button"
                    onclick="window.location.reload()"
                    class="inline-flex items-center gap-2 bg-white hover:bg-[#FAF6F0] border border-[#EADBCE] hover:border-[#D9A05B] text-[#3D231D] px-4 py-2 rounded-xl text-xs font-semibold shadow-xs transition-all cursor-pointer active:scale-95">
                <i class="fa-solid fa-rotate text-[#C88A42]"></i>
                <span>Muat Ulang</span>
            </button>
            <a href="{{ route('kitchen.index') }}"
               class="inline-flex items-center gap-2 bg-[#3D231D] hover:bg-[#2A1713] text-white px-4 py-2 rounded-xl text-xs font-semibold shadow-sm transition-all active:scale-95">
                <i class="fa-solid fa-list-check text-xs"></i>
                <span>Ke Order List</span>
            </a>
        </div>
    </header>

    {{-- ── Main scroll area ── --}}
    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">

        {{-- ─── RINGKASAN STOK ─── --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm px-5 py-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-[#FDF6ED] border border-[#EADBCE] flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-utensils text-[#C88A42] text-lg"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#8A7A75]">Total Menu</p>
                    <p class="text-2xl font-black text-[#3D231D] leading-none mt-0.5">{{ $totalMenus }}</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm px-5 py-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#8A7A75]">Menu Tersedia</p>
                    <p class="text-2xl font-black text-emerald-600 leading-none mt-0.5">{{ $totalAvailable }}</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm px-5 py-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-circle-xmark text-rose-400 text-lg"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#8A7A75]">Stok Habis</p>
                    <p class="text-2xl font-black text-rose-500 leading-none mt-0.5">{{ $totalHabis }}</p>
                </div>
            </div>
        </div>

        {{-- ─── FILTER & PENCARIAN ─── --}}
        <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm px-5 py-4">
            <form method="GET" action="{{ route('kitchen.products') }}" id="filter-form">
                <div class="flex flex-col sm:flex-row gap-3 items-end">

                    {{-- Search --}}
                    <div class="flex-1 min-w-0">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#8A7A75] text-sm"></i>
                            <input type="text" name="search" id="input-search"
                                   value="{{ $search }}"
                                   placeholder="Cari nama produk / kode produk..."
                                   autocomplete="off"
                                   class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-[#EADBCE] bg-[#FAF6F0] text-[#2D2422] placeholder-[#B9A99A] focus:outline-none focus:ring-2 focus:ring-[#D9A05B]/40 focus:border-[#D9A05B] transition-all">
                        </div>
                    </div>

                    {{-- Kategori --}}
                    <div class="w-full sm:w-48">
                        <div class="relative">
                            <select name="category_id"
                                    onchange="document.getElementById('filter-form').submit()"
                                    class="w-full appearance-none px-4 py-2.5 text-sm rounded-xl border border-[#EADBCE] bg-[#FAF6F0] text-[#2D2422] focus:outline-none focus:ring-2 focus:ring-[#D9A05B]/40 focus:border-[#D9A05B] transition-all pr-9 cursor-pointer">
                                <option value="">Semua Kategori</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ $categoryId !== '' && (int)$categoryId === $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[#C88A42] text-xs"></i>
                        </div>
                    </div>

                    {{-- Status --}}
                    <div class="w-full sm:w-40">
                        <div class="relative">
                            <select name="available"
                                    onchange="document.getElementById('filter-form').submit()"
                                    class="w-full appearance-none px-4 py-2.5 text-sm rounded-xl border border-[#EADBCE] bg-[#FAF6F0] text-[#2D2422] focus:outline-none focus:ring-2 focus:ring-[#D9A05B]/40 focus:border-[#D9A05B] transition-all pr-9 cursor-pointer">
                                <option value="">Semua Status</option>
                                <option value="1" {{ $available === '1' ? 'selected' : '' }}>Tersedia</option>
                                <option value="0" {{ $available === '0' ? 'selected' : '' }}>Habis</option>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[#C88A42] text-xs"></i>
                        </div>
                    </div>

                    {{-- Tombol --}}
                    <div class="flex gap-2 flex-shrink-0">
                        <button type="submit"
                                class="inline-flex items-center gap-2 bg-[#3D231D] hover:bg-[#2A1713] text-white px-4 py-2.5 rounded-xl text-sm font-semibold transition-all active:scale-95">
                            <i class="fa-solid fa-filter text-xs"></i> Filter
                        </button>
                        <a href="{{ route('kitchen.products') }}"
                           class="inline-flex items-center gap-2 bg-white hover:bg-[#FAF6F0] border border-[#EADBCE] text-[#3D231D] px-4 py-2.5 rounded-xl text-sm font-semibold transition-all active:scale-95">
                            <i class="fa-solid fa-rotate-left text-xs text-[#C88A42]"></i> Reset
                        </a>
                    </div>
                </div>

                {{-- Badge filter aktif --}}
                @if($search !== '' || $categoryId !== '' || $available !== '')
                <div class="flex items-center gap-2 mt-3 pt-3 border-t border-[#F5EDE3] flex-wrap">
                    <span class="text-xs text-[#8A7A75]">Filter aktif:</span>
                    @if($categoryId !== '')
                        @php $activeCat = $categories->firstWhere('id', (int)$categoryId); @endphp
                        <span class="inline-flex items-center gap-1 text-xs font-semibold bg-[#FDF6ED] text-[#C88A42] border border-[#EADBCE] px-2.5 py-0.5 rounded-full">
                            <i class="fa-solid fa-tags text-[9px]"></i> {{ $activeCat?->name ?? '-' }}
                        </span>
                    @endif
                    @if($search !== '')
                        <span class="inline-flex items-center gap-1 text-xs font-semibold bg-[#FDF6ED] text-[#C88A42] border border-[#EADBCE] px-2.5 py-0.5 rounded-full">
                            <i class="fa-solid fa-magnifying-glass text-[9px]"></i> "{{ $search }}"
                        </span>
                    @endif
                    @if($available === '1')
                        <span class="inline-flex items-center gap-1 text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                            <i class="fa-solid fa-circle text-[8px]"></i> Tersedia
                        </span>
                    @elseif($available === '0')
                        <span class="inline-flex items-center gap-1 text-xs font-semibold bg-rose-50 text-rose-600 border border-rose-200 px-2.5 py-0.5 rounded-full">
                            <i class="fa-solid fa-circle text-[8px]"></i> Habis
                        </span>
                    @endif
                </div>
                @endif
            </form>
        </div>

        {{-- ─── TABEL PRODUK ─── --}}
        <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm overflow-hidden">

            {{-- Table Header strip --}}
            <div class="px-5 py-3.5 border-b border-[#EADBCE] flex items-center justify-between bg-[#FAF6F0]/60">
                <p class="text-xs text-[#8A7A75]">
                    Menampilkan <span class="font-bold text-[#3D231D]">{{ $menus->count() }}</span> produk
                    @if($search !== '' || $categoryId !== '' || $available !== '')
                        <span class="text-[#C88A42]">(difilter)</span>
                    @endif
                </p>
                <span class="text-xs text-[#8A7A75]">Klik <span class="font-semibold text-[#C88A42]">toggle stok</span> untuk ubah ketersediaan</span>
            </div>

            @if($menus->isEmpty())
                <div class="py-16 text-center">
                    <i class="fa-solid fa-mug-saucer text-4xl text-[#D9A05B]/40 mb-3"></i>
                    <p class="text-sm font-semibold text-[#3D231D]">Tidak ada produk ditemukan</p>
                    <p class="text-xs text-[#8A7A75] mt-1">Coba ubah filter atau kata kunci pencarian</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-[#FAF6F0] border-b border-[#EADBCE]">
                                <th class="text-left px-5 py-3 text-[11px] font-bold tracking-widest uppercase text-[#3D231D]">Produk</th>
                                <th class="text-left px-4 py-3 text-[11px] font-bold tracking-widest uppercase text-[#3D231D] hidden sm:table-cell">Kode</th>
                                <th class="text-left px-4 py-3 text-[11px] font-bold tracking-widest uppercase text-[#3D231D] hidden md:table-cell">Kategori</th>
                                <th class="text-right px-4 py-3 text-[11px] font-bold tracking-widest uppercase text-[#3D231D]">Harga Jual</th>
                                <th class="text-center px-4 py-3 text-[11px] font-bold tracking-widest uppercase text-[#3D231D]">Sisa Stok</th>
                                <th class="text-center px-4 py-3 text-[11px] font-bold tracking-widest uppercase text-[#3D231D]">Status Stok</th>
                                @if(in_array(auth()->user()?->role, ['admin', 'barista'], true))
                                <th class="text-center px-4 py-3 text-[11px] font-bold tracking-widest uppercase text-[#3D231D]">Aksi Cepat</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F5EDE3]">
                            @foreach($menus as $menu)
                            @php
                                $catSlug    = $menu->category?->slug ?? '';
                                $catIcons   = ['coffee' => 'fa-mug-hot', 'non-coffee' => 'fa-glass-water', 'dessert' => 'fa-cake-candles', 'main-course' => 'fa-bowl-food', 'snacks' => 'fa-cookie-bite'];
                                $catIcon    = $catIcons[$catSlug] ?? 'fa-utensils';
                                $codePrefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $menu->category?->name ?? 'PRD'), 0, 3));
                                $codeSuffix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $menu->name), 0, 3));
                                $code       = $codePrefix . '-' . $codeSuffix;
                                $stockBadgeClass = $menu->stock <= 0
                                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                                    : ($menu->stock <= 5
                                        ? 'bg-amber-50 text-amber-800 border-amber-200'
                                        : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                            @endphp
                            <tr class="hover:bg-[#FAF6F0]/60 transition-colors duration-100" id="row-{{ $menu->id }}">

                                {{-- Produk --}}
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-[#FDF6ED] border border-[#EADBCE] flex items-center justify-center flex-shrink-0">
                                            <i class="fa-solid {{ $catIcon }} text-sm text-[#C88A42]"></i>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-[#2D2422] text-sm leading-tight">{{ $menu->name }}</p>
                                            @if($menu->category)
                                                <p class="text-[11px] text-[#8A7A75] sm:hidden mt-0.5">{{ $menu->category->name }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- Kode --}}
                                <td class="px-4 py-3.5 hidden sm:table-cell">
                                    <span class="font-mono text-[11px] font-bold text-[#8A7A75] bg-[#FAF6F0] border border-[#EADBCE] px-2 py-0.5 rounded-lg tracking-widest">
                                        {{ $code }}
                                    </span>
                                </td>

                                {{-- Kategori --}}
                                <td class="px-4 py-3.5 hidden md:table-cell">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#C88A42] bg-[#FDF6ED] border border-[#EADBCE] px-2.5 py-1 rounded-lg">
                                        <i class="fa-solid {{ $catIcon }} text-[10px]"></i>
                                        {{ $menu->category?->name ?? '—' }}
                                    </span>
                                </td>

                                {{-- Harga --}}
                                <td class="px-4 py-3.5 text-right">
                                    <span class="font-bold text-[#3D231D] text-sm">
                                        Rp {{ number_format($menu->price, 0, ',', '.') }}
                                    </span>
                                </td>

                                {{-- Sisa Stok --}}
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center gap-1 text-xs font-extrabold px-2.5 py-1 rounded-full border {{ $stockBadgeClass }}">
                                        <i class="fa-solid fa-boxes-stacked text-[10px]"></i>
                                        <span>Stok: {{ $menu->stock }}</span>
                                    </span>
                                </td>

                                {{-- Status Stok --}}
                                <td class="px-4 py-3.5 text-center">
                                    <span id="badge-{{ $menu->id }}"
                                          class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1 rounded-full
                                                 {{ $menu->is_available
                                                     ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                     : 'bg-rose-50 text-rose-600 border border-rose-200' }}">
                                        <span class="w-1.5 h-1.5 rounded-full inline-block {{ $menu->is_available ? 'bg-emerald-500' : 'bg-rose-400' }}"></span>
                                        {{ $menu->is_available ? 'Tersedia' : 'Habis' }}
                                    </span>
                                </td>

                                {{-- Aksi Cepat (Admin & Barista) --}}
                                @if(in_array(auth()->user()?->role, ['admin', 'barista'], true))
                                <td class="px-4 py-3.5 text-center">
                                    <div class="inline-flex items-center justify-center gap-2 flex-wrap">
                                        <button type="button"
                                                onclick='openStockModal(@json(["id" => $menu->id, "name" => $menu->name, "stock" => (int) $menu->stock]))'
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#FAF6F0] hover:bg-[#3D231D] text-[#3D231D] hover:text-white border border-[#EADBCE] hover:border-[#3D231D] transition-all cursor-pointer active:scale-95">
                                            <i class="fa-solid fa-boxes-packing text-[10px] text-[#C88A42]"></i>
                                            <span>Kelola Stok</span>
                                        </button>

                                        @if($menu->stock <= 0)
                                            <button type="button" disabled
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed">
                                                <i class="fa-solid fa-box-open text-[10px]"></i>
                                                <span>Stok 0</span>
                                            </button>
                                        @else
                                            <button type="button"
                                                    id="btn-toggle-{{ $menu->id }}"
                                                    onclick="toggleStock({{ $menu->id }}, this)"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition-all active:scale-95 cursor-pointer
                                                           {{ $menu->is_available
                                                               ? 'bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-600'
                                                               : 'bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700' }}">
                                                <i class="fa-solid {{ $menu->is_available ? 'fa-eye-slash' : 'fa-eye' }} text-[10px]"></i>
                                                <span id="btn-label-{{ $menu->id }}">
                                                    {{ $menu->is_available ? 'Tandai Habis' : 'Aktifkan' }}
                                                </span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                @endif
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Table footer --}}
                <div class="px-5 py-3 border-t border-[#EADBCE] bg-[#FAF6F0]/50 flex items-center justify-between">
                    <p class="text-xs text-[#8A7A75]">
                        <span class="font-semibold text-emerald-600">{{ $menus->where('is_available', true)->count() }}</span> tersedia
                        · <span class="font-semibold text-rose-500">{{ $menus->where('is_available', false)->count() }}</span> habis
                    </p>
                    <p class="text-xs text-[#8A7A75]">
                        Update terakhir: <span class="font-medium text-[#3D231D]">{{ now()->format('H:i:s') }}</span>
                    </p>
                </div>
            @endif
        </div>

    </div>{{-- /main scroll --}}
</div>{{-- /konten utama --}}

@if(in_array(auth()->user()?->role, ['admin', 'barista'], true))
{{-- ─── MODAL KELOLA STOK PRODUK (BARISTA & ADMIN) ─── --}}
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

<script>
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

    async function toggleStock(menuId, btn) {
        btn.disabled = true;
        const label = document.getElementById('btn-label-' + menuId);
        const badge = document.getElementById('badge-' + menuId);
        const prevLabel = label.textContent.trim();
        label.textContent = '...';

        try {
            const res = await fetch(`/kitchen/products/${menuId}/toggle`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                }
            });

            const data = await res.json();

            if (data.success) {
                const isAvailable = data.is_available;

                // Update badge status
                badge.className = `inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1 rounded-full ${
                    isAvailable
                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                        : 'bg-rose-50 text-rose-600 border border-rose-200'
                }`;
                badge.innerHTML = `
                    <span class="w-1.5 h-1.5 rounded-full inline-block ${isAvailable ? 'bg-emerald-500' : 'bg-rose-400'}"></span>
                    ${isAvailable ? 'Tersedia' : 'Habis'}
                `;

                // Update tombol toggle
                btn.className = `inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition-all active:scale-95 ${
                    isAvailable
                        ? 'bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-600'
                        : 'bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700'
                }`;
                btn.querySelector('i').className = `fa-solid ${isAvailable ? 'fa-eye-slash' : 'fa-eye'} text-[10px]`;
                label.textContent = isAvailable ? 'Tandai Habis' : 'Aktifkan';

                // Flash row
                const row = document.getElementById('row-' + menuId);
                row.classList.add('bg-[#FDF6ED]');
                setTimeout(() => row.classList.remove('bg-[#FDF6ED]'), 800);

            } else {
                label.textContent = prevLabel;
                alert(data.message || 'Gagal mengubah status.');
            }
        } catch (e) {
            label.textContent = prevLabel;
            alert('Terjadi kesalahan jaringan.');
        } finally {
            btn.disabled = false;
        }
    }
</script>
@endif

</body>
</html>
