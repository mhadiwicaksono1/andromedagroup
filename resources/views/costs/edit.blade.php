@extends('layouts.cargo')

@section('title', 'Edit Cost — ' . $cost->nama_biaya)

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-foreground">Edit Data Cost</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Perbarui catatan biaya operasional.</p>
        </div>
        <a href="{{ route('costs.index') }}" class="uk-btn uk-btn-default uk-btn-sm text-xs flex items-center gap-1.5 shadow-xs">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <div class="uk-card uk-card-default border border-border p-5 sm:p-6 max-w-2xl">
        <form action="{{ route('costs.update', $cost) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Tanggal *</label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', $cost->tanggal->format('Y-m-d')) }}" required
                           class="uk-input text-xs @error('tanggal') border-destructive @enderror">
                    @error('tanggal')
                        <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Kategori (Opsional)</label>
                    <input type="text" name="kategori" value="{{ old('kategori', $cost->kategori) }}" placeholder="Contoh: Gaji, BBM, Sewa, ATK..."
                           class="uk-input text-xs @error('kategori') border-destructive @enderror">
                    @error('kategori')
                        <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Nama Biaya *</label>
                <input type="text" name="nama_biaya" value="{{ old('nama_biaya', $cost->nama_biaya) }}" required
                       class="uk-input text-xs @error('nama_biaya') border-destructive @enderror">
                @error('nama_biaya')
                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Nominal (Rp) *</label>
                <input type="number" step="any" min="0.01" name="nominal" value="{{ old('nominal', (float) $cost->nominal) }}" required
                       class="uk-input text-xs font-mono font-bold text-rose-600 dark:text-rose-400 @error('nominal') border-destructive @enderror">
                @error('nominal')
                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1.5 block">Keterangan (Opsional)</label>
                <textarea name="keterangan" rows="3"
                          class="uk-textarea text-xs">{{ old('keterangan', $cost->keterangan) }}</textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-2 border-t border-border">
                <a href="{{ route('costs.index') }}" class="uk-btn uk-btn-default uk-btn-sm text-xs">Batal</a>
                <button type="submit" class="uk-btn uk-btn-primary uk-btn-sm text-xs font-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
