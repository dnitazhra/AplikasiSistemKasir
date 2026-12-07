@extends('layouts.app')

@php
    $isAdmin = auth()->user()?->role === 'admin';
@endphp

@section('title', 'Meja dan Status Meja')
@section('page_title', 'Meja dan Status Meja')
@section('page_subtitle', $isAdmin ? 'Kelola data, kapasitas kursi, dan pantau status meja kafe' : 'Pantau dan perbarui status ketersediaan meja kafe secara langsung')

@section('header_actions')
    <div class="flex items-center gap-2.5">
        {{-- Tombol Muat Ulang di Pojok Kanan Atas --}}
        <button type="button" 
                onclick="refreshTablesPage(this)"
                id="btn-refresh-tables"
                class="inline-flex items-center gap-2 bg-white hover:bg-[#FAF6F0] border border-[#EADBCE] hover:border-[#D9A05B] text-[#3D231D] px-4 py-2 rounded-xl text-xs font-semibold shadow-xs transition-all duration-200 active:scale-95 group cursor-pointer"
                title="{{ $isAdmin ? 'Muat Ulang Denah Meja' : 'Muat Ulang Status Meja' }}">
            <i class="fa-solid fa-rotate text-[#C88A42] group-hover:rotate-180 transition-transform duration-500"></i>
            <span>Muat Ulang</span>
        </button>

        {{-- Tombol Tambah Meja Baru (Hanya Admin) --}}
        @if($isAdmin)
        <button type="button"
                onclick="document.getElementById('modal-add-table').classList.remove('hidden')"
                class="inline-flex items-center gap-2 bg-[#3D231D] hover:bg-[#2A1713] text-white px-4 py-2 rounded-xl text-xs font-semibold shadow-sm transition-all duration-200 active:scale-95 cursor-pointer">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Tambah Meja</span>
        </button>
        @endif
    </div>
@endsection

@section('content')
<div class="space-y-6">

    {{-- ─────────────────────────────────────────────── --}}
    {{-- 1. KARTU RINGKASAN STATUS (4 KOTAK)             --}}
    {{-- ─────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

        {{-- Kotak 1: Total Meja (Latar oranye muda) --}}
        <div class="bg-[#FFF7ED] rounded-2xl border border-[#FED7AA] p-5 shadow-xs flex items-center justify-between transition-all hover:shadow-md">
            <div>
                <p class="text-[11px] font-bold text-[#C2410C] uppercase tracking-wider">Total Meja</p>
                <h3 class="text-2xl font-extrabold text-[#9A3412] mt-1">{{ $stats['total'] ?? 0 }}</h3>
                <p class="text-[11px] text-[#EA580C] font-medium mt-0.5">Kapasitas terdaftar</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-white/80 border border-[#FED7AA] text-[#EA580C] flex items-center justify-center text-xl shadow-xs">
                <i class="fa-solid fa-table-cells-large"></i>
            </div>
        </div>

        {{-- Kotak 2: Tersedia (Latar hijau muda) --}}
        <div class="bg-[#ECFDF5] rounded-2xl border border-[#A7F3D0] p-5 shadow-xs flex items-center justify-between transition-all hover:shadow-md">
            <div>
                <p class="text-[11px] font-bold text-[#047857] uppercase tracking-wider">Tersedia</p>
                <h3 class="text-2xl font-extrabold text-[#065F46] mt-1">{{ $stats['available'] ?? 0 }}</h3>
                <p class="text-[11px] text-[#059669] font-medium mt-0.5">Siap ditempati pelanggan</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-white/80 border border-[#A7F3D0] text-[#059669] flex items-center justify-center text-xl shadow-xs">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        {{-- Kotak 3: Terisi (Latar kuning muda) --}}
        <div class="bg-[#FEFCE8] rounded-2xl border border-[#FEF08A] p-5 shadow-xs flex items-center justify-between transition-all hover:shadow-md">
            <div>
                <p class="text-[11px] font-bold text-[#A16207] uppercase tracking-wider">Terisi</p>
                <h3 class="text-2xl font-extrabold text-[#854D0E] mt-1">{{ $stats['occupied'] ?? 0 }}</h3>
                <p class="text-[11px] text-[#CA8A04] font-medium mt-0.5">Ada pelanggan aktif</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-white/80 border border-[#FEF08A] text-[#CA8A04] flex items-center justify-center text-xl shadow-xs">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        {{-- Kotak 4: Dipesan (Latar abu-abu kebiruan) --}}
        <div class="bg-[#F1F5F9] rounded-2xl border border-[#CBD5E1] p-5 shadow-xs flex items-center justify-between transition-all hover:shadow-md">
            <div>
                <p class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Dipesan</p>
                <h3 class="text-2xl font-extrabold text-[#1E293B] mt-1">{{ $stats['reserved'] ?? 0 }}</h3>
                <p class="text-[11px] text-[#64748B] font-medium mt-0.5">Reservasi mendatang</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-white/80 border border-[#CBD5E1] text-[#475569] flex items-center justify-center text-xl shadow-xs">
                <i class="fa-solid fa-bookmark"></i>
            </div>
        </div>

    </div>

    {{-- ─────────────────────────────────────────────── --}}
    {{-- 2. FILTER & KARTU MEJA PER AREA (INDOOR & OUTDOOR) --}}
    {{-- ─────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between flex-wrap gap-3 bg-white p-3.5 rounded-2xl border border-[#EADBCE] shadow-xs">
        <div class="flex items-center gap-2 overflow-x-auto text-xs">
            <span class="text-[#8A7A75] font-semibold text-xs mr-1 hidden sm:inline">Filter Area:</span>
            <button type="button" onclick="filterArea('all', this)"
                    class="area-filter-btn px-4 py-2 rounded-xl font-bold transition-all bg-[#D9A05B] text-white shadow-xs cursor-pointer">
                Semua Area ({{ $stats['total'] ?? 0 }})
            </button>
            <button type="button" onclick="filterArea('INDOOR', this)"
                    class="area-filter-btn px-4 py-2 rounded-xl font-bold transition-all bg-[#FAF6F0] text-[#3D231D] hover:bg-[#F0E6D8] border border-[#EADBCE] cursor-pointer">
                <i class="fa-solid fa-couch mr-1 text-[#C88A42]"></i> INDOOR ({{ $groupedTables->has('INDOOR') ? $groupedTables->get('INDOOR')->count() : 0 }})
            </button>
            <button type="button" onclick="filterArea('OUTDOOR', this)"
                    class="area-filter-btn px-4 py-2 rounded-xl font-bold transition-all bg-[#FAF6F0] text-[#3D231D] hover:bg-[#F0E6D8] border border-[#EADBCE] cursor-pointer">
                <i class="fa-solid fa-tree mr-1 text-emerald-600"></i> OUTDOOR ({{ $groupedTables->has('OUTDOOR') ? $groupedTables->get('OUTDOOR')->count() : 0 }})
            </button>
        </div>

        <div class="text-xs text-[#8A7A75] font-medium hidden md:block">
            Area Meja: <strong class="text-[#3D231D]">INDOOR</strong> &amp; <strong class="text-[#3D231D]">OUTDOOR</strong>
        </div>
    </div>

    @forelse($groupedTables as $areaName => $areaTables)
        <div id="area-section-{{ $areaName }}" class="area-group-section bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-6 space-y-5" data-area="{{ $areaName }}">
            {{-- Header Kategori Area --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-[#F5EDE3]">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl {{ $areaName === 'OUTDOOR' ? 'bg-emerald-100 text-emerald-800' : 'bg-[#FAF6F0] text-[#C88A42]' }} border border-[#EADBCE] flex items-center justify-center font-bold text-sm">
                        @if($areaName === 'OUTDOOR')
                            <i class="fa-solid fa-tree"></i>
                        @else
                            <i class="fa-solid fa-couch"></i>
                        @endif
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-extrabold text-[#3D231D] tracking-wide uppercase">{{ $areaName }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#FAF6F0] text-[#3D231D] border border-[#EADBCE]">
                                {{ $areaTables->count() }} Meja
                            </span>
                        </div>
                        <p class="text-xs text-[#8A7A75] mt-0.5">Zona meja area {{ strtolower($areaName) }} kafe</p>
                    </div>
                </div>

                {{-- Status Count Summary for Area --}}
                <div class="flex items-center gap-2 text-[11px] font-semibold text-[#8A7A75]">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        {{ $areaTables->where('status', 'available')->count() }} Tersedia
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        {{ $areaTables->where('status', 'occupied')->count() }} Terisi
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
                        <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                        {{ $areaTables->where('status', 'reserved')->count() }} Dipesan
                    </span>
                </div>
            </div>

            {{-- Grid Kartu Meja dalam Area Ini --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($areaTables as $table)
                    <div class="rounded-2xl border-2 p-4 flex flex-col justify-between transition-all duration-200 hover:shadow-md
                        {{ $table->status === 'available' ? 'bg-white border-emerald-200 hover:border-emerald-400' : '' }}
                        {{ $table->status === 'occupied' ? 'bg-white border-amber-200 hover:border-amber-400' : '' }}
                        {{ $table->status === 'reserved' ? 'bg-white border-slate-200 hover:border-slate-400' : '' }}">

                        {{-- Bagian Atas Kartu: Nomor Meja & Status di Pojok Kanan Atas --}}
                        <div>
                            <div class="flex items-start justify-between gap-2 mb-2">
                                <div>
                                    <h4 class="text-base font-extrabold text-[#3D231D] tracking-tight">
                                        {{ $table->table_number }}
                                    </h4>
                                    {{-- Kapasitas (misal: '2 orang') --}}
                                    <div class="flex items-center gap-1.5 text-xs text-[#8A7A75] mt-0.5">
                                        <i class="fa-solid fa-users text-[#C88A42] text-[11px]"></i>
                                        <span class="font-medium">{{ $table->capacity }} orang</span>
                                    </div>
                                </div>

                                {{-- Status di Pojok Kanan Atas --}}
                                <div>
                                    @if($table->status === 'available')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span>
                                            Tersedia
                                        </span>
                                    @elseif($table->status === 'occupied')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#FEFCE8] text-[#A16207] border border-[#FEF08A]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#CA8A04]"></span>
                                            Terisi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#F1F5F9] text-[#475569] border border-[#CBD5E1]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#64748B]"></span>
                                            Dipesan
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Informasi Order Aktif jika ada --}}
                            @if($table->currentOrder)
                                <div class="bg-[#FAF6F0] p-2.5 rounded-xl border border-[#EADBCE] text-[11px] my-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[#8A7A75]">Order Aktif:</span>
                                        <span class="font-mono font-bold text-[#3D231D]">#{{ $table->currentOrder->order_number }}</span>
                                    </div>
                                    <div class="flex items-center justify-between mt-0.5">
                                        <span class="text-[#8A7A75]">Total:</span>
                                        <span class="font-extrabold text-[#C88A42]">Rp {{ number_format($table->currentOrder->total_amount, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            @endif

                            {{-- Switch Cepat Status Meja (Khusus Kasir) --}}
                            @if(! $isAdmin)
                            <div class="mt-3 pt-2.5 border-t border-[#F5EDE3] space-y-2">
                                @php
                                    $activeOrderNumber = $table->currentOrder ? addslashes($table->currentOrder->order_number) : '';
                                    $activeOrderTotal = $table->currentOrder ? number_format($table->currentOrder->total_amount, 0, ',', '.') : '';
                                @endphp
                                @if($table->status === 'occupied')
                                    <button type="button" 
                                            onclick="requestEmptyTable({{ $table->id }}, '{{ addslashes($table->table_number) }}', '{{ $table->status }}', '{{ $activeOrderNumber }}', '{{ $activeOrderTotal }}')"
                                            class="w-full flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all shadow-xs hover:shadow active:scale-95 cursor-pointer">
                                        <i class="fa-solid fa-circle-check"></i>
                                        <span>Tandai Sudah Kosong (Tersedia)</span>
                                    </button>
                                @endif

                                <div>
                                    <span class="block text-[10px] text-[#8A7A75] font-semibold mb-1.5">Ubah Status Cepat:</span>
                                    <div class="grid grid-cols-3 gap-1">
                                        <button type="button" 
                                                onclick="requestEmptyTable({{ $table->id }}, '{{ addslashes($table->table_number) }}', '{{ $table->status }}', '{{ $activeOrderNumber }}', '{{ $activeOrderTotal }}')" 
                                                class="py-1 px-1.5 rounded-lg text-[10px] font-bold text-center transition-colors cursor-pointer {{ $table->status === 'available' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            Kosong
                                        </button>
                                        <button type="button" 
                                                onclick="changeTableStatus({{ $table->id }}, 'occupied')" 
                                                class="py-1 px-1.5 rounded-lg text-[10px] font-bold text-center transition-colors cursor-pointer {{ $table->status === 'occupied' ? 'bg-amber-600 text-white shadow-xs' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                                            Terisi
                                        </button>
                                        <button type="button" 
                                                onclick="changeTableStatus({{ $table->id }}, 'reserved')" 
                                                class="py-1 px-1.5 rounded-lg text-[10px] font-bold text-center transition-colors cursor-pointer {{ $table->status === 'reserved' ? 'bg-slate-700 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                            Reservasi
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>

                        {{-- Bagian Bawah: Tombol Ubah & Hapus Data Meja (Khusus Admin) --}}
                        @if($isAdmin)
                        @php
                            $editTablePayload = [
                                'id' => $table->id,
                                'table_number' => $table->table_number,
                                'capacity' => (int) $table->capacity,
                                'area' => $table->area ?: 'INDOOR',
                            ];
                            $deleteTablePayload = [
                                'id' => $table->id,
                                'table_number' => $table->table_number,
                                'status' => $table->status,
                                'area' => $table->area ?: 'INDOOR',
                            ];
                        @endphp
                        <div class="mt-4 pt-3 border-t border-[#F5EDE3] flex items-center justify-between gap-2">
                            {{-- Tombol Ubah (ikon pensil) --}}
                            <button type="button" 
                                    onclick='openEditTableConfirmModal(@json($editTablePayload))'
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FAF6F0] hover:bg-[#3D231D] text-[#3D231D] hover:text-white border border-[#EADBCE] text-xs font-semibold transition-all duration-200 cursor-pointer">
                                <i class="fa-solid fa-pen text-[11px] text-[#C88A42]"></i>
                                <span>Ubah</span>
                            </button>

                            {{-- Tombol Hapus (teks merah) --}}
                            <form id="delete-table-form-{{ $table->id }}" action="{{ route('tables.destroy', $table) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="button"
                                        onclick='openDeleteTableConfirmModal(@json($deleteTablePayload))'
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl hover:bg-rose-50 text-rose-600 hover:text-rose-700 text-xs font-semibold transition-all duration-200 cursor-pointer">
                                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                        @endif

                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-12 text-center text-[#8A7A75]">
            <i class="fa-solid fa-table-cells-large text-4xl mb-3 text-[#D9A05B]"></i>
            <h4 class="text-base font-bold text-[#3D231D]">Belum Ada Meja Terdaftar</h4>
            @if($isAdmin)
            <p class="text-xs text-[#8A7A75] mt-1 max-w-sm mx-auto">Klik tombol 'Tambah Meja' di kanan atas untuk mendaftarkan meja kafe Anda.</p>
            <button type="button" 
                    onclick="document.getElementById('modal-add-table').classList.remove('hidden')"
                    class="mt-4 inline-flex items-center gap-2 bg-[#3D231D] hover:bg-[#2A1713] text-white px-4 py-2 rounded-xl text-xs font-semibold shadow-xs">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Tambah Meja Sekarang</span>
            </button>
            @else
            <p class="text-xs text-[#8A7A75] mt-1 max-w-sm mx-auto">Belum ada data meja yang tersedia. Hubungi Admin untuk menambahkan daftar meja.</p>
            @endif
        </div>
    @endforelse

</div>

@if($isAdmin)
{{-- ─────────────────────────────────────────────── --}}
{{-- MODAL TAMBAH MEJA (KHUSUS ADMIN)                --}}
{{-- ─────────────────────────────────────────────── --}}
<div id="modal-add-table" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl p-6">
        <div class="flex items-center justify-between pb-3 border-b border-[#EADBCE] mb-4">
            <h3 class="text-base font-bold text-[#3D231D] flex items-center gap-2">
                <i class="fa-solid fa-plus-circle text-[#C88A42]"></i>
                <span>Tambah Meja Baru</span>
            </h3>
            <button type="button" onclick="document.getElementById('modal-add-table').classList.add('hidden')" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <form action="{{ route('tables.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Nomor / Nama Meja *</label>
                <input type="text" name="table_number" required placeholder="Contoh: Meja 09 atau Meja 10"
                       class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-bold text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Kapasitas (Orang) *</label>
                    <input type="number" name="capacity" value="2" min="1" max="50" required
                           class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-bold text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Kategori Area *</label>
                    <select name="area" required class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-semibold text-[#3D231D] outline-none">
                        <option value="INDOOR">INDOOR</option>
                        <option value="OUTDOOR">OUTDOOR</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Status Awal *</label>
                <select name="status" class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-semibold text-[#3D231D] outline-none">
                    <option value="available">Tersedia (Kosong)</option>
                    <option value="occupied">Terisi (Ada Pelanggan)</option>
                    <option value="reserved">Dipesan (Reservasi)</option>
                </select>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="document.getElementById('modal-add-table').classList.add('hidden')"
                        class="px-4 py-2.5 bg-[#FAF6F0] hover:bg-stone-200 text-[#3D231D] rounded-xl text-xs font-semibold transition-colors">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 bg-[#3D231D] hover:bg-[#2A1713] text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center gap-1.5">
                    <i class="fa-solid fa-check text-xs"></i>
                    <span>Simpan Meja</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ─────────────────────────────────────────────── --}}
{{-- MODAL EDIT MEJA                                 --}}
{{-- ─────────────────────────────────────────────── --}}
<div id="modal-edit-table" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl p-6">
        <div class="flex items-center justify-between pb-3 border-b border-[#EADBCE] mb-4">
            <h3 class="text-base font-bold text-[#3D231D] flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-[#C88A42]"></i>
                <span>Edit Data Meja</span>
            </h3>
            <button type="button" onclick="document.getElementById('modal-edit-table').classList.add('hidden')" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <form id="form-edit-table" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Nomor / Nama Meja *</label>
                <input type="text" id="edit-table-number" name="table_number" required
                       class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-bold text-[#3D231D] outline-none focus:ring-2 focus:ring-[#D9A05B]">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Kapasitas (Orang) *</label>
                    <input type="number" id="edit-table-capacity" name="capacity" min="1" max="50" required
                           class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-bold text-[#3D231D] outline-none focus:ring-2 focus:ring-[#D9A05B]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Kategori Area *</label>
                    <select id="edit-table-area" name="area" required class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-semibold text-[#3D231D] outline-none">
                        <option value="INDOOR">INDOOR</option>
                        <option value="OUTDOOR">OUTDOOR</option>
                    </select>
                </div>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="document.getElementById('modal-edit-table').classList.add('hidden')"
                        class="px-4 py-2.5 bg-[#FAF6F0] hover:bg-stone-200 text-[#3D231D] rounded-xl text-xs font-semibold transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="button" onclick="openSaveEditTableConfirmModal()"
                        class="px-5 py-2.5 bg-[#3D231D] hover:bg-[#2A1713] text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer active:scale-95">
                    <i class="fa-solid fa-floppy-disk text-xs"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ─────────────────────────────────────────────── --}}
{{-- MODAL KONFIRMASI UBAH MEJA (KHUSUS ADMIN)       --}}
{{-- ─────────────────────────────────────────────── --}}
<div id="modal-confirm-edit-table"
     class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4"
     onclick="if (event.target === this) closeEditTableConfirmModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl p-6 space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#EADBCE]">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-[#C88A42] flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-pen-to-square"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#3D231D]">Konfirmasi Ubah Data Meja</h3>
                    <p class="text-[11px] text-[#8A7A75]">Pastikan meja yang ingin diubah sudah benar</p>
                </div>
            </div>
            <button type="button" onclick="closeEditTableConfirmModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <p class="text-xs sm:text-sm text-[#2D2422] leading-relaxed">
            Lanjutkan mengubah data <strong id="confirm-edit-table-name" class="text-[#3D231D]"></strong>? Status ketersediaan meja tetap aman dan tidak berubah.
        </p>

        <div class="pt-2 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeEditTableConfirmModal()"
                    class="px-4 py-2.5 bg-[#FAF6F0] hover:bg-stone-200 text-[#3D231D] border border-[#EADBCE] rounded-xl text-xs font-semibold transition-colors cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="proceedToEditTableModal()"
                    class="px-5 py-2.5 bg-[#3D231D] hover:bg-[#2A1713] text-white rounded-xl text-xs font-bold shadow-xs flex items-center gap-1.5 cursor-pointer active:scale-95">
                <i class="fa-solid fa-pen text-xs text-[#D9A05B]"></i>
                <span>Ya, Lanjutkan</span>
            </button>
        </div>
    </div>
</div>

{{-- ─────────────────────────────────────────────── --}}
{{-- MODAL KONFIRMASI SIMPAN PERUBAHAN MEJA (ADMIN)  --}}
{{-- ─────────────────────────────────────────────── --}}
<div id="modal-confirm-save-table"
     class="fixed inset-0 bg-black/70 backdrop-blur-xs z-[60] hidden flex items-center justify-center p-4"
     onclick="if (event.target === this) closeSaveEditTableConfirmModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl p-6 space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#EADBCE]">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-[#C88A42] flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-floppy-disk"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#3D231D]">Konfirmasi Simpan Perubahan</h3>
                    <p class="text-[11px] text-[#8A7A75]">Periksa kembali nomor, area, dan kapasitas meja</p>
                </div>
            </div>
            <button type="button" onclick="closeSaveEditTableConfirmModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <p id="confirm-save-table-message" class="text-xs sm:text-sm text-[#2D2422] leading-relaxed"></p>

        <div class="pt-2 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeSaveEditTableConfirmModal()"
                    class="px-4 py-2.5 bg-[#FAF6F0] hover:bg-stone-200 text-[#3D231D] border border-[#EADBCE] rounded-xl text-xs font-semibold transition-colors cursor-pointer">
                Batal
            </button>
            <button type="button" id="btn-confirm-save-table" onclick="submitEditTableForm()"
                    class="px-5 py-2.5 bg-[#3D231D] hover:bg-[#2A1713] text-white rounded-xl text-xs font-bold shadow-xs flex items-center gap-1.5 cursor-pointer active:scale-95">
                <i class="fa-solid fa-check text-xs text-[#D9A05B]"></i>
                <span>Ya, Simpan</span>
            </button>
        </div>
    </div>
</div>

{{-- ─────────────────────────────────────────────── --}}
{{-- MODAL KONFIRMASI HAPUS MEJA (KHUSUS ADMIN)      --}}
{{-- ─────────────────────────────────────────────── --}}
<div id="modal-confirm-delete-table"
     class="fixed inset-0 bg-black/65 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4"
     onclick="if (event.target === this) closeDeleteTableConfirmModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl p-6 space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#EADBCE]">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#3D231D]">Konfirmasi Hapus Meja</h3>
                    <p class="text-[11px] text-rose-700 font-medium">Tindakan ini tidak dapat dibatalkan</p>
                </div>
            </div>
            <button type="button" onclick="closeDeleteTableConfirmModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="space-y-3">
            <div class="bg-[#FAF6F0] border border-[#EADBCE] rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                <span id="confirm-delete-table-label" class="font-bold text-[#3D231D]"></span>
                <span id="confirm-delete-table-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"></span>
            </div>

            <p class="text-xs sm:text-sm text-[#2D2422] leading-relaxed">
                Apakah Anda yakin ingin menghapus <strong id="confirm-delete-table-name" class="text-[#3D231D]"></strong>?
            </p>

            <div id="confirm-delete-table-active-warning" class="hidden bg-rose-50 border border-rose-200 rounded-xl p-3.5 text-xs text-rose-800 space-y-1">
                <div class="flex items-center gap-2 font-bold text-rose-700">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>Peringatan: Meja Sedang Aktif!</span>
                </div>
                <p id="confirm-delete-table-active-text" class="text-[11px] leading-relaxed"></p>
            </div>
        </div>

        <div class="pt-2 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeDeleteTableConfirmModal()"
                    class="px-4 py-2.5 bg-[#FAF6F0] hover:bg-stone-200 text-[#3D231D] border border-[#EADBCE] rounded-xl text-xs font-semibold transition-colors cursor-pointer">
                Batal
            </button>
            <button type="button" id="btn-confirm-delete-table" onclick="confirmDeleteTableAction()"
                    class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-xs flex items-center gap-1.5 cursor-pointer active:scale-95">
                <i class="fa-solid fa-trash-can text-xs"></i>
                <span>Ya, Hapus</span>
            </button>
        </div>
    </div>
</div>
@endif

@if(! $isAdmin)
{{-- ─────────────────────────────────────────────── --}}
{{-- MODAL KONFIRMASI MEJA KOSONG (KHUSUS KASIR)     --}}
{{-- ─────────────────────────────────────────────── --}}
<div id="modal-confirm-empty-table" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4" onclick="if (event.target === this) closeConfirmEmptyModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl p-6 space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#EADBCE]">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#3D231D]">Konfirmasi Meja Kosong</h3>
                    <p class="text-[11px] text-[#8A7A75]">Pastikan pelanggan sudah meninggalkan meja</p>
                </div>
            </div>
            <button type="button" onclick="closeConfirmEmptyModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="space-y-3">
            <p class="text-xs sm:text-sm text-[#2D2422] leading-relaxed">
                Apakah Anda yakin <strong id="confirm-empty-table-name" class="text-[#3D231D]">Meja</strong> benar-benar sudah kosong dan siap digunakan kembali?
            </p>

            {{-- Peringatan Tambahan Jika Masih Ada Bill Aktif --}}
            <div id="confirm-empty-bill-warning" class="hidden bg-rose-50 border border-rose-200 rounded-xl p-3.5 text-xs text-rose-800 space-y-1">
                <div class="flex items-center gap-2 font-bold text-rose-700">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>Peringatan: Meja Masih Memiliki Bill Aktif!</span>
                </div>
                <p class="text-[11px] leading-relaxed">
                    Pesanan <strong id="confirm-empty-order-number" class="font-mono"></strong> (Total: <strong id="confirm-empty-order-total"></strong>) tercatat belum lunas. Pastikan pembayaran sudah diselesaikan sebelum mengosongkan meja.
                </p>
            </div>
        </div>

        <div class="pt-2 flex items-center justify-end gap-2.5">
            <button type="button"
                    id="btn-cancel-empty-table"
                    onclick="closeConfirmEmptyModal()"
                    class="px-4 py-2.5 bg-[#FAF6F0] hover:bg-stone-200 text-[#3D231D] border border-[#EADBCE] rounded-xl text-xs font-semibold transition-colors cursor-pointer">
                Batal
            </button>
            <button type="button"
                    id="btn-confirm-empty-table"
                    onclick="confirmEmptyTableAction()"
                    class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95">
                <i class="fa-solid fa-check text-xs"></i>
                <span>Ya, Tandai Kosong</span>
            </button>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    // Fungsi Filter Tampilan Berdasarkan Kategori Area (INDOOR & OUTDOOR)
    function filterArea(area, btn) {
        document.querySelectorAll('.area-filter-btn').forEach(b => {
            b.classList.remove('bg-[#D9A05B]', 'text-white', 'shadow-xs');
            b.classList.add('bg-[#FAF6F0]', 'text-[#3D231D]', 'border', 'border-[#EADBCE]');
        });
        if (btn) {
            btn.classList.remove('bg-[#FAF6F0]', 'text-[#3D231D]', 'border', 'border-[#EADBCE]');
            btn.classList.add('bg-[#D9A05B]', 'text-white', 'shadow-xs');
        }

        document.querySelectorAll('.area-group-section').forEach(sec => {
            if (area === 'all' || sec.dataset.area === area) {
                sec.classList.remove('hidden');
            } else {
                sec.classList.add('hidden');
            }
        });
    }

    // Fungsi Muat Ulang Halaman Meja
    function refreshTablesPage(btn) {
        if (btn) {
            btn.classList.add('opacity-75', 'pointer-events-none');
            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.add('fa-spin');
            }
        }
        window.location.reload();
    }

    @if($isAdmin)
    let pendingEditTable = null;
    let pendingDeleteTableId = null;

    function openEditTableConfirmModal(table) {
        pendingEditTable = table;
        document.getElementById('confirm-edit-table-name').textContent = table.table_number;
        document.getElementById('modal-confirm-edit-table').classList.remove('hidden');
    }

    function closeEditTableConfirmModal() {
        pendingEditTable = null;
        document.getElementById('modal-confirm-edit-table').classList.add('hidden');
    }

    function proceedToEditTableModal() {
        if (!pendingEditTable) return;
        const table = pendingEditTable;
        closeEditTableConfirmModal();
        openEditTable(table.id, table.table_number, table.capacity, table.area);
    }

    // Buka Modal Edit Meja (Hanya INDOOR dan OUTDOOR - Khusus Admin, tanpa ubah status)
    function openEditTable(id, tableNumber, capacity, area) {
        document.getElementById('form-edit-table').action = `/tables/${id}`;
        document.getElementById('edit-table-number').value = tableNumber;
        document.getElementById('edit-table-capacity').value = capacity;
        document.getElementById('edit-table-area').value = (area === 'OUTDOOR') ? 'OUTDOOR' : 'INDOOR';
        document.getElementById('modal-edit-table').classList.remove('hidden');
    }

    function openSaveEditTableConfirmModal() {
        const form = document.getElementById('form-edit-table');
        if (form && !form.reportValidity()) {
            return;
        }
        const tableNum = document.getElementById('edit-table-number').value.trim();
        const cap = document.getElementById('edit-table-capacity').value;
        const area = document.getElementById('edit-table-area').value;
        document.getElementById('confirm-save-table-message').textContent =
            `Simpan perubahan data untuk ${tableNum} (Area ${area}, Kapasitas ${cap} orang)?`;
        document.getElementById('modal-confirm-save-table').classList.remove('hidden');
    }

    function closeSaveEditTableConfirmModal() {
        document.getElementById('modal-confirm-save-table').classList.add('hidden');
    }

    function submitEditTableForm() {
        const form = document.getElementById('form-edit-table');
        if (!form) return;
        const btn = document.getElementById('btn-confirm-save-table');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i><span>Menyimpan...</span>';
        }
        form.submit();
    }

    function openDeleteTableConfirmModal(table) {
        pendingDeleteTableId = table.id;
        document.getElementById('confirm-delete-table-label').textContent = `${table.table_number} (${table.area})`;
        document.getElementById('confirm-delete-table-name').textContent = table.table_number;

        const badgeEl = document.getElementById('confirm-delete-table-status-badge');
        const warningBox = document.getElementById('confirm-delete-table-active-warning');
        const warningText = document.getElementById('confirm-delete-table-active-text');

        if (table.status === 'occupied') {
            badgeEl.textContent = 'Terisi';
            badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#FEFCE8] text-[#A16207] border border-[#FEF08A]';
            warningText.textContent = 'Meja ini sedang berstatus Terisi (aktif digunakan pelanggan). Pastikan tidak ada pesanan berjalan sebelum menghapus meja.';
            warningBox.classList.remove('hidden');
        } else if (table.status === 'reserved') {
            badgeEl.textContent = 'Dipesan';
            badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F1F5F9] text-[#475569] border border-[#CBD5E1]';
            warningText.textContent = 'Meja ini sedang berstatus Dipesan (Reservasi). Pastikan reservasi sudah dipindahkan atau dibatalkan sebelum menghapus meja.';
            warningBox.classList.remove('hidden');
        } else {
            badgeEl.textContent = 'Tersedia';
            badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]';
            warningBox.classList.add('hidden');
        }

        document.getElementById('modal-confirm-delete-table').classList.remove('hidden');
    }

    function closeDeleteTableConfirmModal() {
        pendingDeleteTableId = null;
        document.getElementById('modal-confirm-delete-table').classList.add('hidden');
    }

    function confirmDeleteTableAction() {
        if (!pendingDeleteTableId) return;
        const form = document.getElementById(`delete-table-form-${pendingDeleteTableId}`);
        if (!form) return;
        const btn = document.getElementById('btn-confirm-delete-table');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i><span>Menghapus...</span>';
        }
        form.submit();
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeSaveEditTableConfirmModal();
            closeEditTableConfirmModal();
            closeDeleteTableConfirmModal();
        }
    });
    @endif

    @if(! $isAdmin)
    let pendingEmptyTableId = null;

    // Tampilkan Modal Konfirmasi Sebelum Mengubah Status Menjadi Kosong / Tersedia
    function requestEmptyTable(tableId, tableNumber, currentStatus, activeOrderNumber, activeOrderTotal) {
        if (currentStatus === 'available') {
            return;
        }

        pendingEmptyTableId = tableId;
        document.getElementById('confirm-empty-table-name').textContent = tableNumber;

        const warningBox = document.getElementById('confirm-empty-bill-warning');
        if (activeOrderNumber) {
            document.getElementById('confirm-empty-order-number').textContent = '#' + activeOrderNumber;
            document.getElementById('confirm-empty-order-total').textContent = 'Rp ' + activeOrderTotal;
            warningBox.classList.remove('hidden');
        } else {
            warningBox.classList.add('hidden');
        }

        document.getElementById('modal-confirm-empty-table').classList.remove('hidden');
    }

    function closeConfirmEmptyModal() {
        pendingEmptyTableId = null;
        document.getElementById('modal-confirm-empty-table').classList.add('hidden');
    }

    async function confirmEmptyTableAction() {
        if (!pendingEmptyTableId) {
            return;
        }

        const confirmBtn = document.getElementById('btn-confirm-empty-table');
        const originalHtml = confirmBtn.innerHTML;
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i><span>Memproses...</span>';

        const ok = await changeTableStatus(pendingEmptyTableId, 'available');
        if (!ok) {
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = originalHtml;
        }
    }

    // Ubah Status Meja Secara Cepat via AJAX
    async function changeTableStatus(tableId, newStatus) {
        try {
            const res = await fetch(`/tables/${tableId}/status`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ status: newStatus })
            });
            const data = await res.json();
            if (data.success) {
                window.location.reload();
                return true;
            }
            alert(data.message || 'Gagal mengubah status meja.');
            return false;
        } catch (err) {
            alert('Gagal mengubah status meja.');
            return false;
        }
    }
    @endif
</script>
@endpush
