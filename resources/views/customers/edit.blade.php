@extends('layouts.cargo')

@section('title', 'Edit Customer — ' . $customer->nama)

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-foreground">Edit Pelanggan</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Perbarui profil, kategori prioritas/standar, dan informasi kontak pelanggan.</p>
        </div>
        <a href="{{ route('customers.show', $customer) }}" class="uk-btn uk-btn-default uk-btn-sm text-xs flex items-center gap-1.5 shadow-xs">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <div class="uk-card uk-card-default border border-border p-5 sm:p-6">
        <form action="{{ route('customers.update', $customer) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Kode Customer *</label>
                    <input type="text" name="kode_customer" value="{{ old('kode_customer', $customer->kode_customer) }}" required
                           class="uk-input text-xs font-mono font-bold text-primary @error('kode_customer') border-destructive @enderror">
                    @error('kode_customer')
                        <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Status *</label>
                    <select name="status" required class="uk-select text-xs">
                        <option value="active" {{ old('status', $customer->status) === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ old('status', $customer->status) === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Kategori Customer & Opsi Tarif -->
            <div class="p-4 rounded-lg bg-muted/40 border border-border space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Kategori Pelanggan *</label>
                        <select name="kategori" id="select-kategori" required class="uk-select text-xs" onchange="updateTarifOptions()">
                            <option value="standar" {{ old('kategori', $customer->kategori ?? 'standar') === 'standar' ? 'selected' : '' }}>Standar (Tarif Tunggal Rp 2.100/kg)</option>
                            <option value="prioritas" {{ old('kategori', $customer->kategori ?? 'standar') === 'prioritas' ? 'selected' : '' }}>Prioritas (2 Skema Tarif: Pecahan &amp; Pernama)</option>
                        </select>
                        <p class="text-[11px] text-muted-foreground mt-1">Klasifikasi customer untuk penentuan skema tarif otomatis pada lembar kerja.</p>
                    </div>

                    <!-- Mode Standar: 1 Input Tarif -->
                    <div id="container-tarif-standar" class="{{ old('kategori', $customer->kategori ?? 'standar') === 'prioritas' ? 'hidden' : '' }}">
                        <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Tarif Standar (Rp / kg) *</label>
                        <input type="number" step="10" name="tarif_default" id="input-tarif-default" value="{{ old('tarif_default', $customer->tarif_default ?? 2100) }}"
                               class="uk-input text-xs font-mono font-bold text-foreground">
                        <p class="text-[11px] text-muted-foreground mt-1">Acuan tarif standar: <span class="font-bold text-foreground">Rp 2.100 / kg</span> (terkunci otomatis saat membuat lembar kerja).</p>
                    </div>
                </div>

                <!-- Mode Prioritas: 2 Input Tarif (Pecahan & Pernama) -->
                <div id="container-tarif-prioritas" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-border {{ old('kategori', $customer->kategori ?? 'standar') === 'prioritas' ? '' : 'hidden' }}">
                    <div>
                        <label class="uk-form-label text-xs font-semibold text-amber-500 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                            <span>1. Tarif Pecahan (Rp / kg) *</span>
                            <span class="text-[10px] text-muted-foreground font-normal">Kargo Konsolidasi</span>
                        </label>
                        <input type="number" step="10" name="tarif_pecahan" id="input-tarif-pecahan" value="{{ old('tarif_pecahan', $customer->tarif_pecahan ?? 2000) }}"
                               class="uk-input text-xs font-mono font-bold text-foreground">
                        <p class="text-[11px] text-muted-foreground mt-1">Otomatis dipakai jika lembar kerja bertipe <span class="font-bold text-foreground">Pecahan</span> (acuan: Rp 2.000).</p>
                    </div>

                    <div>
                        <label class="uk-form-label text-xs font-semibold text-blue-500 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                            <span>2. Tarif Pernama (Rp / kg) *</span>
                            <span class="text-[10px] text-muted-foreground font-normal">Khusus 1 Customer</span>
                        </label>
                        <input type="number" step="10" name="tarif_pernama" id="input-tarif-pernama" value="{{ old('tarif_pernama', $customer->tarif_pernama ?? 1980) }}"
                               class="uk-input text-xs font-mono font-bold text-foreground">
                        <p class="text-[11px] text-muted-foreground mt-1">Otomatis dipakai jika lembar kerja bertipe <span class="font-bold text-foreground">Pernama</span> (acuan: Rp 1.980).</p>
                    </div>
                </div>

                <!-- Status Roundup Nominal -->
                <div class="pt-3 border-t border-border">
                    <label class="inline-flex items-start gap-2.5 cursor-pointer select-none">
                        <input type="hidden" name="roundup_active" value="0">
                        <input type="checkbox" name="roundup_active" value="1"
                               {{ old('roundup_active', ($customer->roundup_active ?? true) ? '1' : '0') == '1' ? 'checked' : '' }}
                               class="uk-checkbox mt-0.5 cursor-pointer">
                        <div>
                            <span class="text-xs font-semibold text-foreground block">Roundup Nominal (Active / Inactive)</span>
                            <span class="text-[11px] text-muted-foreground block mt-0.5">
                                Jika dicentang (<strong>Active</strong>), total biaya per baris di Lembar Kerja dibulatkan ke ribuan: sisa &ge; Rp 100 naik ke ribuan atas (contoh Rp 1.100 &rarr; Rp 2.000), sisa &le; Rp 99 turun ke ribuan bawah (contoh Rp 1.099 &rarr; Rp 1.000). Jika tidak dicentang (<strong>Inactive</strong>), dibulatkan ke rupiah penuh.
                            </span>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Nama Perusahaan / Pelanggan *</label>
                <input type="text" name="nama" value="{{ old('nama', $customer->nama) }}" required
                       class="uk-input text-xs @error('nama') border-destructive @enderror">
                @error('nama')
                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="telepon" value="{{ old('telepon', $customer->telepon) }}"
                           class="uk-input text-xs">
                </div>

                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email', $customer->email) }}"
                           class="uk-input text-xs">
                </div>
            </div>

            <div>
                <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Alamat Kantor / Pergudangan</label>
                <textarea name="alamat" rows="3"
                          class="uk-textarea text-xs">{{ old('alamat', $customer->alamat) }}</textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-2 border-t border-border">
                <a href="{{ route('customers.show', $customer) }}" class="uk-btn uk-btn-default uk-btn-sm text-xs">
                    Batal
                </a>
                <button type="submit" class="uk-btn uk-btn-primary uk-btn-sm text-xs font-semibold">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function updateTarifOptions() {
        const kat = document.getElementById('select-kategori').value;
        const containerStandar = document.getElementById('container-tarif-standar');
        const containerPrioritas = document.getElementById('container-tarif-prioritas');

        if (kat === 'prioritas') {
            containerStandar.classList.add('hidden');
            containerPrioritas.classList.remove('hidden');
        } else {
            containerStandar.classList.remove('hidden');
            containerPrioritas.classList.add('hidden');
        }
    }
</script>
@endpush
@endsection
