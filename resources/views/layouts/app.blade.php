<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — d'nale caffe POS</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Tailwind CSS (CDN fallback + fast responsive rendering) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        dnale: {
                            sidebar: '#3D231D',
                            sidebarDark: '#2A1713',
                            sidebarHover: '#4A2E2B',
                            primary: '#3D231D',
                            primaryLight: '#4A2E2B',
                            cream: '#FAF6F0',
                            creamCard: '#FFFFFF',
                            accent: '#D9A05B',
                            accentHover: '#C88A42',
                            accentLight: '#FDF6ED',
                            border: '#EADBCE',
                            muted: '#8A7A75',
                        }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                    },
                    boxShadow: {
                        'dnale': '0 4px 20px -2px rgba(61, 35, 29, 0.06), 0 2px 6px -1px rgba(61, 35, 29, 0.04)',
                        'dnale-lg': '0 10px 25px -4px rgba(61, 35, 29, 0.12), 0 4px 10px -2px rgba(61, 35, 29, 0.06)',
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #FAF6F0;
        }

        /* Custom scrollbars */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #F1ECE4;
        }
        ::-webkit-scrollbar-thumb {
            background: #D9A05B;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #C88A42;
        }

        /* Sidebar Dark Scrollbar */
        #nav-menu::-webkit-scrollbar-track {
            background: #2A1713;
        }
        #nav-menu::-webkit-scrollbar-thumb {
            background: #4A2E2B;
            border-radius: 9999px;
        }
        #nav-menu::-webkit-scrollbar-thumb:hover {
            background: #D9A05B;
        }
        
        @keyframes pulseSlow {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.85; transform: scale(1.03); }
        }
        .animate-pulse-slow {
            animation: pulseSlow 3s infinite ease-in-out;
        }
    </style>

    @stack('styles')
</head>
<body class="h-screen overflow-hidden bg-[#FAF6F0] text-[#2D2422] antialiased flex flex-col md:flex-row">

    <!-- 1. NAVBAR / SIDEBAR KIRI (STICKY / FIXED HEIGHT h-screen) -->
    <aside id="sidebar" class="w-full md:w-72 md:h-screen bg-[#3D231D] text-[#FAF6F0] shrink-0 overflow-hidden shadow-2xl z-30 transition-all duration-300 ease-in-out">
        <div class="w-full md:w-72 h-full flex flex-col justify-between">
        <div class="flex flex-col flex-1 min-h-0">
            <!-- BRAND LOGO HEADER (FIXED TOP) -->
            <div class="p-6 border-b border-[#4A2E2B] flex items-center justify-between flex-shrink-0">
                <a href="{{ match(auth()->user()?->role) { 'cashier' => route('pos.index'), 'barista' => route('kitchen.index'), default => route('dashboard') } }}" class="flex items-center gap-3.5 group">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-[#C88A42] to-[#D9A05B] flex items-center justify-center text-white shadow-lg group-hover:scale-105 transition-transform duration-200">
                        <i class="fa-solid fa-mug-hot text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-white flex items-center gap-1.5">
                            d'nale <span class="text-[#D9A05B] font-light">caffe</span>
                        </h1>
                        <p class="text-xs text-[#D9A05B]/80 font-medium tracking-wider uppercase">Artisan POS & Bar</p>
                    </div>
                </a>

                <!-- Mobile Menu Button -->
                <button id="mobile-toggle" class="md:hidden text-[#FAF6F0] p-2 hover:bg-[#4A2E2B] rounded-lg">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
            </div>

            <!-- NAVIGATION MENU (INDEPENDENT INTERNAL SCROLL) -->
            <nav id="nav-menu" class="p-4 flex-1 overflow-y-auto hidden md:block">

                @php 
                    $userRole = auth()->user()?->role; 
                    $activeBillsCount = \App\Models\Order::where('payment_status', 'pending')->count();
                @endphp

                {{-- ─── KASIR: Navigasi Lengkap Kasir (Tetap Sama Seperti Kemarin, Tanpa Dashboard) ─── --}}
                @if($userRole === 'cashier')
                    <p class="px-3 py-1.5 text-[11px] font-semibold tracking-wider text-[#D9A05B]/70 uppercase mb-1">Navigasi Utama</p>
                    <div class="space-y-1 mb-4">
                        {{-- 1. Terminal Kasir --}}
                        <a href="{{ route('pos.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('pos.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-cash-register text-base w-5 text-center {{ request()->routeIs('pos.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Terminal Kasir</span>
                        </a>

                        {{-- 2. Meja dan Status Meja --}}
                        <a href="{{ route('tables.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('tables.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-table-cells-large text-base w-5 text-center {{ request()->routeIs('tables.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Meja dan Status Meja</span>
                        </a>

                        {{-- 3. Daftar Produk --}}
                        <a href="{{ route('menus.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('menus.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-boxes-stacked text-base w-5 text-center {{ request()->routeIs('menus.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Daftar Produk</span>
                        </a>

                        {{-- 4. Order List --}}
                        <a href="{{ route('kitchen.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('kitchen.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-clipboard-list text-base w-5 text-center {{ request()->routeIs('kitchen.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Order List</span>
                        </a>

                        {{-- 5. Bills / Bill Aktif (dengan badge notifikasi) --}}
                        <a href="{{ route('bills.index') }}"
                           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('bills.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <div class="flex items-center gap-3.5">
                                <i class="fa-solid fa-file-invoice text-base w-5 text-center {{ request()->routeIs('bills.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                                <span>Bills / Bill Aktif</span>
                            </div>
                            @if($activeBillsCount > 0)
                                <span class="px-2 py-0.5 text-[10px] font-extrabold rounded-full bg-rose-500 text-white shadow-xs">
                                    {{ $activeBillsCount }}
                                </span>
                            @endif
                        </a>

                        {{-- 6. History --}}
                        <a href="{{ route('history.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('history.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-clock-rotate-left text-base w-5 text-center {{ request()->routeIs('history.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>History</span>
                        </a>

                        {{-- 7. Settlement --}}
                        <a href="{{ route('settlement.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('settlement.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-hand-holding-dollar text-base w-5 text-center {{ request()->routeIs('settlement.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Settlement</span>
                        </a>
                    </div>
                @endif

                {{-- ─── BARISTA: Hanya tampil untuk barista ─── --}}
                @if($userRole === 'barista')
                    <p class="px-3 py-1.5 text-[11px] font-semibold tracking-wider text-[#D9A05B]/70 uppercase mb-1">Dapur &amp; Bar</p>
                    <div class="space-y-1 mb-4">
                        <a href="{{ route('kitchen.products') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('kitchen.products') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-book-open text-base w-5 text-center {{ request()->routeIs('kitchen.products') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Daftar Produk</span>
                        </a>
                        <a href="{{ route('kitchen.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('kitchen.index') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-list-check text-base w-5 text-center {{ request()->routeIs('kitchen.index') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Order List</span>
                        </a>
                    </div>
                @endif

                {{-- ─── ADMIN: Menu lengkap untuk admin (Termasuk Dashboard) ─── --}}
                @if($userRole === 'admin')
                    <p class="px-3 py-1.5 text-[11px] font-semibold tracking-wider text-[#D9A05B]/70 uppercase mb-1">Menu Utama</p>
                    <div class="space-y-1 mb-4">
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-chart-pie text-base w-5 text-center {{ request()->routeIs('dashboard') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>

                    <p class="px-3 py-1.5 text-[11px] font-semibold tracking-wider text-[#D9A05B]/70 uppercase mb-1">Pemantauan &amp; Laporan</p>
                    <div class="space-y-1 mb-4">
                        <a href="{{ route('menus.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('menus.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-boxes-stacked text-base w-5 text-center {{ request()->routeIs('menus.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Daftar Produk</span>
                        </a>
                        <a href="{{ route('kitchen.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('kitchen.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-clipboard-list text-base w-5 text-center {{ request()->routeIs('kitchen.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Order List</span>
                        </a>
                        <a href="{{ route('reports.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('reports.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-chart-line text-base w-5 text-center {{ request()->routeIs('reports.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Laporan Penjualan</span>
                        </a>
                    </div>

                    <p class="px-3 py-1.5 text-[11px] font-semibold tracking-wider text-[#D9A05B]/70 uppercase mb-1">Manajemen Data</p>
                    <div class="space-y-1 mb-4">
                        <a href="{{ route('categories.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('categories.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-tags text-base w-5 text-center {{ request()->routeIs('categories.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Kategori Produk</span>
                        </a>
                        <a href="{{ route('tables.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('tables.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-table-cells-large text-base w-5 text-center {{ request()->routeIs('tables.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Meja dan Status Meja</span>
                        </a>
                        <a href="{{ route('users.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('users.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-users text-base w-5 text-center {{ request()->routeIs('users.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Kelola Karyawan</span>
                        </a>
                        <a href="{{ route('settings.index') }}"
                           class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-200 {{ request()->routeIs('settings.*') ? 'bg-[#D9A05B] text-white shadow-md font-semibold' : 'text-[#FAF6F0]/80 hover:bg-[#4A2E2B] hover:text-white' }}">
                            <i class="fa-solid fa-gear text-base w-5 text-center {{ request()->routeIs('settings.*') ? 'text-white' : 'text-[#D9A05B]' }}"></i>
                            <span>Pengaturan Kafe</span>
                        </a>
                    </div>
                @endif

            </nav>
        </div>

        <!-- USER PROFILE FOOTER & LOGOUT (FIXED BOTTOM) -->
        <div class="p-4 border-t border-[#4A2E2B] bg-[#2A1713]/80 flex-shrink-0">
            <div class="flex items-center justify-between mb-3 px-2">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#C88A42] to-[#D9A05B] border border-[#D9A05B]/40 flex items-center justify-center text-white font-extrabold text-sm shadow-md">
                        {{ strtoupper(substr(auth()->user()->name ?? 'S', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-white leading-tight truncate w-32" title="{{ auth()->user()->name ?? 'Siti Kasir' }}">
                            {{ auth()->user()->name ?? 'Siti Kasir' }}
                        </p>
                        <span class="inline-block text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full mt-1 bg-amber-500/20 text-amber-300 border border-amber-500/30">
                            {{ auth()->user()->role ?? 'CASHIER' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Logout Form (Merah Bata) -->
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-bold rounded-xl text-white bg-rose-700/80 hover:bg-rose-600 transition-all duration-200 shadow-sm hover:shadow active:scale-95 cursor-pointer">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout dari Sistem</span>
                </button>
            </form>
        </div>
        </div>
    </aside>

    <!-- 2. TAMPILAN KONTEN UTAMA (KANAN - INDEPENDENT SCROLL AREA) -->
    <div id="main-content-scroll" class="flex-1 flex flex-col h-screen {{ request()->routeIs('pos.*') ? 'lg:overflow-hidden overflow-y-auto' : 'overflow-y-auto' }} min-w-0 bg-[#FAF6F0] transition-all duration-300 ease-in-out">

        <!-- TOPBAR HEADER (PINNED / STICKY AT TOP) -->
        <header class="bg-white border-b border-[#EADBCE] sticky top-0 z-20 shadow-sm {{ request()->routeIs('pos.*') ? 'px-4 sm:px-6 py-3' : 'px-6 py-4' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <!-- Tombol Toggle Sidebar (Sembunyikan / Tampilkan Panel Navigasi Kiri) -->
                <button type="button"
                        id="sidebar-toggle"
                        onclick="toggleSidebar()"
                        aria-expanded="true"
                        aria-controls="sidebar"
                        title="Sembunyikan Sidebar"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#FAF6F0] hover:bg-[#3D231D] text-[#3D231D] hover:text-white border border-[#EADBCE] hover:border-[#3D231D] shadow-2xs transition-all duration-200 cursor-pointer shrink-0 active:scale-95">
                    <i id="sidebar-toggle-icon" class="fa-solid fa-bars text-sm"></i>
                </button>

                <div class="min-w-0">
                    <h2 class="text-xl font-bold text-[#3D231D] tracking-tight truncate">@yield('page_title', 'Dashboard Ringkasan')</h2>
                    <div class="flex items-center gap-2 text-xs text-[#8A7A75] mt-0.5">
                        <span>d'nale caffe</span>
                        <span>/</span>
                        <span class="text-[#C88A42] font-medium truncate">@yield('page_subtitle', 'Sistem Kasir & Manajemen')</span>
                    </div>
                </div>
            </div>

            <!-- Topbar status widgets / actions -->
            <div class="flex items-center gap-3 flex-wrap">
                @hasSection('header_actions')
                    @yield('header_actions')
                @else
                    @if(request()->routeIs('dashboard'))
                        <!-- Tombol Muat Ulang Dashboard (Clean Minimalist Header) -->
                        <button type="button" 
                                onclick="refreshDashboard(this)" 
                                id="btn-refresh-dashboard"
                                class="inline-flex items-center gap-2 bg-[#FAF6F0] hover:bg-white border border-[#EADBCE] hover:border-[#D9A05B] text-[#3D231D] px-4 py-2 rounded-xl text-xs font-semibold shadow-xs hover:shadow-sm transition-all duration-200 cursor-pointer group active:scale-95"
                                title="Muat Ulang Data Dashboard">
                            <!-- Lucide Refresh-CW / Rotate Icon -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#C88A42] transition-transform duration-500 group-hover:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                <path d="M3 3v5h5"/>
                                <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/>
                                <path d="M16 16h5v5"/>
                            </svg>
                            <span>Muat Ulang</span>
                        </button>
                    @else
                        <!-- Quick POS Shortcut (Admin & Kasir, kecuali Kelola Karyawan & Pengaturan Kafe) -->
                        @if(in_array(auth()->user()?->role, ['admin', 'cashier']) && ! request()->routeIs('users.*', 'settings.*'))
                            <a href="{{ route('pos.index') }}" class="inline-flex items-center gap-2 bg-gradient-to-r from-[#D9A05B] to-[#C88A42] hover:brightness-105 text-white px-4 py-2 rounded-xl text-xs font-semibold shadow-sm transition-all duration-200">
                                <i class="fa-solid fa-plus-circle"></i>
                                <span>Order Baru</span>
                            </a>
                        @endif
                    @endif
                @endif
            </div>
        </header>

        <!-- FLASH NOTIFICATIONS -->
        @if(session('success') || session('error'))
            <div class="{{ request()->routeIs('pos.*') ? 'px-4 sm:px-6 pt-3' : 'px-6 pt-5' }}">
                @if(session('success'))
                    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-3 sm:p-4 rounded-xl shadow-sm flex items-center justify-between mb-3">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-circle-check text-emerald-500 text-base sm:text-lg"></i>
                            <span class="text-xs sm:text-sm font-medium">{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-800 p-3 sm:p-4 rounded-xl shadow-sm flex items-center justify-between mb-3">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-circle-exclamation text-rose-500 text-base sm:text-lg"></i>
                            <span class="text-xs sm:text-sm font-medium">{{ session('error') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        <!-- MAIN PAGE CONTENT -->
        <main class="flex-1 {{ request()->routeIs('pos.*') ? 'p-3 sm:p-4 lg:p-5 lg:overflow-hidden flex flex-col min-h-0' : 'p-6' }}">
            @yield('content')
        </main>

        @if(!request()->routeIs('pos.*'))
        <!-- FOOTER -->
        <footer class="px-6 py-4 border-t border-[#EADBCE] text-center text-xs text-[#8A7A75] bg-white flex-shrink-0">
            <p>&copy; {{ date('Y') }} <strong>d'nale caffe</strong> — Sistem Kasir & Manajemen Kafe Modern. Built with Laravel & Tailwind CSS.</p>
        </footer>
        @endif
    </div>

    <!-- Scripts -->
    <script>
        // Global refresh function for dashboard / header button
        function refreshDashboard(btn) {
            if (btn) {
                btn.classList.add('opacity-75', 'pointer-events-none');
                const svg = btn.querySelector('svg') || btn.querySelector('i');
                if (svg) {
                    svg.classList.add('animate-spin');
                }
            }
            window.location.reload();
        }

        // Mobile sidebar toggle
        const toggleBtn = document.getElementById('mobile-toggle');
        const navMenu = document.getElementById('nav-menu');
        if (toggleBtn && navMenu) {
            toggleBtn.addEventListener('click', () => {
                navMenu.classList.toggle('hidden');
            });
        }

        // Desktop & Responsive Sidebar Toggle (Sembunyikan / Tampilkan)
        function applySidebarState(isCollapsed) {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggleBtn = document.getElementById('sidebar-toggle');
            const sidebarToggleIcon = document.getElementById('sidebar-toggle-icon');
            if (!sidebar || !sidebarToggleBtn) return;

            if (isCollapsed) {
                sidebar.classList.remove('md:w-72', 'md:opacity-100');
                sidebar.classList.add('max-md:hidden', 'md:w-0', 'md:opacity-0', 'md:pointer-events-none');
                sidebarToggleBtn.setAttribute('aria-expanded', 'false');
                sidebarToggleBtn.setAttribute('title', 'Tampilkan Sidebar');
                if (sidebarToggleIcon) {
                    sidebarToggleIcon.classList.remove('fa-bars');
                    sidebarToggleIcon.classList.add('fa-angles-right');
                }
            } else {
                sidebar.classList.remove('max-md:hidden', 'md:w-0', 'md:opacity-0', 'md:pointer-events-none');
                sidebar.classList.add('md:w-72', 'md:opacity-100');
                sidebarToggleBtn.setAttribute('aria-expanded', 'true');
                sidebarToggleBtn.setAttribute('title', 'Sembunyikan Sidebar');
                if (sidebarToggleIcon) {
                    sidebarToggleIcon.classList.remove('fa-angles-right');
                    sidebarToggleIcon.classList.add('fa-bars');
                }
            }
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (!sidebar) return;
            const currentlyCollapsed = sidebar.classList.contains('md:w-0');
            const nextCollapsed = !currentlyCollapsed;
            applySidebarState(nextCollapsed);
            try {
                localStorage.setItem('dnale_sidebar_collapsed', nextCollapsed ? '1' : '0');
            } catch (e) {}
        }

        // Pulihkan preferensi sidebar saat halaman dimuat
        document.addEventListener('DOMContentLoaded', () => {
            try {
                if (localStorage.getItem('dnale_sidebar_collapsed') === '1') {
                    applySidebarState(true);
                }
            } catch (e) {}
        });
    </script>
    @include('partials.receipt-print-helper')
    @stack('scripts')
</body>
</html>
