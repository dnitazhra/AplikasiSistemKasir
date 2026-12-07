@extends('layouts.app')

@section('title', 'Edit Menu')
@section('page_title', 'Perbarui Menu')
@section('page_subtitle', 'Edit Rincian Menu: ' . $menu->name)

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-[#EADBCE] shadow-sm p-6 sm:p-8">
        
        <form id="form-edit-menu" action="{{ route('menus.update', $menu) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- BASIC INFO -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                
                <!-- Category -->
                <div>
                    <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Kategori Menu *</label>
                    <select name="category_id" required class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-semibold text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (old('category_id', $menu->category_id) == $cat->id) ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Price -->
                <div>
                    <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Harga Dasar (Rp) *</label>
                    <input type="number" name="price" value="{{ old('price', (int)$menu->price) }}" required min="0" step="500"
                           class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-bold text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none">
                    @error('price')
                        <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Name & Stock -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Nama Menu *</label>
                    <input type="text" name="name" value="{{ old('name', $menu->name) }}" required
                           class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-bold text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none">
                    @error('name')
                        <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Jumlah Stok *</label>
                    <input type="number" name="stock" value="{{ old('stock', (int)$menu->stock) }}" required min="0" step="1"
                           class="w-full px-3.5 py-2.5 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs font-bold text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none">
                    <p class="text-[10px] text-[#8A7A75] mt-1">Stok 0 otomatis berstatus Habis.</p>
                    @error('stock')
                        <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Image Upload with Live Preview -->
            <div>
                <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Foto Produk Menu (Opsional)</label>
                <div class="flex items-center gap-4 p-4 bg-[#FAF6F0] rounded-xl border border-[#EADBCE]">
                    <div id="image-preview-container" class="w-16 h-16 rounded-xl bg-white border border-[#EADBCE] flex items-center justify-center text-[#D9A05B] overflow-hidden flex-shrink-0">
                        @if($menu->image)
                            <img id="image-preview" src="{{ asset($menu->image) }}" alt="{{ $menu->name }}" class="w-full h-full object-cover"
                                 onerror="this.style.display='none'; document.getElementById('preview-placeholder').style.display='block';">
                            <i class="fa-solid fa-image text-2xl text-[#C88A42] hidden" id="preview-placeholder"></i>
                        @else
                            <i class="fa-solid fa-image text-2xl text-[#C88A42]" id="preview-placeholder"></i>
                            <img id="image-preview" src="" alt="Preview" class="w-full h-full object-cover hidden">
                        @endif
                    </div>
                    <div class="flex-1">
                        <input type="file" name="image" id="menu-image" accept="image/*" onchange="previewMenuImage(this)"
                               class="text-xs text-[#8A7A75] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#3D231D] file:text-white hover:file:bg-[#2A1713] cursor-pointer">
                        <p class="text-[11px] text-[#8A7A75] mt-1">Format: JPG, PNG, WEBP (Maksimal 2MB). Kosongkan jika tidak ingin mengubah foto.</p>
                    </div>
                </div>
                @error('image')
                    <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Description -->
            <div>
                <label class="block text-xs font-bold text-[#3D231D] mb-1.5 uppercase tracking-wider">Deskripsi Menu</label>
                <textarea name="description" rows="3"
                          class="w-full px-3.5 py-2 bg-[#FAF6F0] border border-[#EADBCE] rounded-xl text-xs text-[#3D231D] focus:ring-2 focus:ring-[#D9A05B] outline-none">{{ old('description', $menu->description) }}</textarea>
                @error('description')
                    <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Availability Switch -->
            <div class="flex items-center gap-3 p-3.5 bg-[#FAF6F0] rounded-xl border border-[#EADBCE]">
                <input type="checkbox" name="is_available" id="is_available" value="1" {{ old('is_available', $menu->is_available) ? 'checked' : '' }} class="w-4 h-4 rounded text-[#D9A05B] border-[#EADBCE] focus:ring-[#D9A05B]">
                <label for="is_available" class="text-xs font-bold text-[#3D231D] cursor-pointer">
                    Menu Tersedia untuk Dijual (Aktif di POS)
                </label>
            </div>

            <!-- BUTTONS -->
            <div class="flex items-center justify-end gap-3 pt-5 border-t border-[#EADBCE]">
                <a href="{{ route('menus.index') }}" class="px-4 py-2.5 bg-[#FAF6F0] hover:bg-[#EADBCE] text-[#3D231D] font-bold text-xs rounded-xl transition-colors">
                    Batal
                </a>
                <button type="button" onclick="openConfirmSaveMenuModal()" class="px-6 py-2.5 bg-[#3D231D] hover:bg-[#2A1713] text-white font-bold text-xs rounded-xl shadow-sm transition-colors cursor-pointer active:scale-95">
                    Simpan Perubahan Menu
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ─── MODAL KONFIRMASI SIMPAN PERUBAHAN MENU ─── --}}
<div id="modal-confirm-save-menu"
     class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4"
     onclick="if (event.target === this) closeConfirmSaveMenuModal()">
    <div class="bg-white rounded-2xl max-w-md w-full border border-[#EADBCE] shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EADBCE] bg-[#FAF6F0] flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 border border-amber-200 text-[#C88A42] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-floppy-disk"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#3D231D]">Konfirmasi Simpan Perubahan</h3>
                    <p class="text-[11px] text-[#8A7A75]">Periksa kembali harga, stok, dan rincian menu</p>
                </div>
            </div>
            <button type="button" onclick="closeConfirmSaveMenuModal()" class="text-[#8A7A75] hover:text-[#3D231D] cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="p-6">
            <p class="text-xs sm:text-sm text-[#2D2422] leading-relaxed">
                Apakah Anda yakin ingin menyimpan perubahan pada menu <strong class="text-[#3D231D]">{{ $menu->name }}</strong>?
            </p>
        </div>

        <div class="px-6 py-4 border-t border-[#EADBCE] bg-[#FAF6F0] flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeConfirmSaveMenuModal()"
                    class="px-4 py-2 rounded-xl bg-white hover:bg-stone-100 border border-[#EADBCE] text-xs font-semibold text-[#3D231D] cursor-pointer">
                Batal
            </button>
            <button type="button" id="btn-confirm-save-menu" onclick="submitEditMenuForm()"
                    class="px-5 py-2 rounded-xl bg-[#3D231D] hover:bg-[#2A1713] text-white text-xs font-bold shadow-xs inline-flex items-center gap-1.5 cursor-pointer active:scale-95">
                <i class="fa-solid fa-check text-[11px] text-[#D9A05B]"></i>
                <span>Ya, Simpan</span>
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function previewMenuImage(input) {
        const preview = document.getElementById('image-preview');
        const placeholder = document.getElementById('preview-placeholder');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
                if (placeholder) placeholder.classList.add('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function openConfirmSaveMenuModal() {
        const form = document.getElementById('form-edit-menu');
        if (form && !form.reportValidity()) {
            return;
        }
        document.getElementById('modal-confirm-save-menu').classList.remove('hidden');
    }

    function closeConfirmSaveMenuModal() {
        document.getElementById('modal-confirm-save-menu').classList.add('hidden');
    }

    function submitEditMenuForm() {
        const form = document.getElementById('form-edit-menu');
        if (!form) return;
        const btn = document.getElementById('btn-confirm-save-menu');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-[11px]"></i><span>Menyimpan...</span>';
        }
        form.submit();
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeConfirmSaveMenuModal();
        }
    });
</script>
@endpush
