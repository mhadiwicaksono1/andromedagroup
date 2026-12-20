@extends('layouts.cargo')

@section('title', 'Cost / Biaya Operasional — Andromeda Cargo')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-foreground">Biaya Operasional (Cost)</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Kelola catatan biaya operasional tambahan yang otomatis mengurangi Profit Bersih pada Rekap Kas &amp; Profit bulan terkait.</p>
        </div>
        @if(auth()->user()->hasPermission('costs.create'))
            <a href="{{ route('costs.create') }}" class="uk-btn uk-btn-primary uk-btn-sm text-xs flex items-center gap-1.5 self-start shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Tambah Cost Baru</span>
            </a>
        @endif
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="uk-card uk-card-default border border-border p-4">
            <span class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider block">Total Cost (Periode Filter)</span>
            <div class="text-xl font-bold font-mono text-rose-600 dark:text-rose-400 mt-1">
                Rp {{ number_format($totalPeriode, 0, ',', '.') }}
            </div>
            <span class="text-[10px] text-muted-foreground mt-0.5 block">
                {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
            </span>
        </div>

        <div class="uk-card uk-card-default border border-border p-4">
            <span class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider block">Total Cost Bulan Ini</span>
            <div class="text-xl font-bold font-mono text-foreground mt-1">
                Rp {{ number_format($totalBulanIni, 0, ',', '.') }}
            </div>
            <span class="text-[10px] text-muted-foreground mt-0.5 block">
                {{ now()->translatedFormat('F Y') }} (otomatis 0 saat ganti bulan)
            </span>
        </div>

        <div class="uk-card uk-card-default border border-border p-4">
            <span class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider block">Jumlah Transaksi Cost</span>
            <div class="text-xl font-bold font-mono text-foreground mt-1">
                {{ number_format($totalCount, 0, ',', '.') }} <span class="text-xs font-normal font-sans text-muted-foreground">item</span>
            </div>
            <span class="text-[10px] text-muted-foreground mt-0.5 block">Pada periode filter aktif</span>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="uk-card uk-card-default border border-border p-4">
        <form action="{{ route('costs.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="uk-form-label text-[10px] font-semibold text-muted-foreground uppercase tracking-wider mb-1 block">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama biaya, kategori, atau keterangan..."
                       class="uk-input text-xs w-full">
            </div>

            <div>
                <label class="uk-form-label text-[10px] font-semibold text-muted-foreground uppercase tracking-wider mb-1 block">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="uk-input text-xs">
            </div>

            <div>
                <label class="uk-form-label text-[10px] font-semibold text-muted-foreground uppercase tracking-wider mb-1 block">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="uk-input text-xs">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="uk-btn uk-btn-secondary uk-btn-sm text-xs flex-1 shadow-xs">
                    Filter
                </button>
                <a href="{{ route('costs.index') }}" class="uk-btn uk-btn-default uk-btn-sm text-xs shadow-xs">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="uk-card uk-card-default border border-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="uk-table uk-table-divider uk-table-hover uk-table-small text-xs">
                <thead>
                    <tr class="text-muted-foreground border-b border-border bg-muted/40">
                        <th class="py-3 px-4 font-medium w-28">Tanggal</th>
                        <th class="py-3 px-4 font-medium">Nama Biaya</th>
                        <th class="py-3 px-4 font-medium">Kategori</th>
                        <th class="py-3 px-4 font-medium">Keterangan</th>
                        <th class="py-3 px-4 font-medium text-right">Nominal (Rp)</th>
                        <th class="py-3 px-4 font-medium">Diinput Oleh</th>
                        <th class="py-3 px-4 font-medium text-right w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($costs as $cost)
                        <tr class="hover:bg-muted/40 transition-colors">
                            <td class="py-3 px-4 font-mono text-muted-foreground whitespace-nowrap">
                                {{ $cost->tanggal->format('d/m/Y') }}
                            </td>
                            <td class="py-3 px-4 font-semibold text-foreground">
                                {{ $cost->nama_biaya }}
                            </td>
                            <td class="py-3 px-4">
                                @if($cost->kategori)
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-medium bg-muted text-foreground border border-border">
                                        {{ $cost->kategori }}
                                    </span>
                                @else
                                    <span class="text-muted-foreground">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-muted-foreground max-w-xs">
                                {{ $cost->keterangan ?: '-' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-rose-600 dark:text-rose-400 whitespace-nowrap">
                                Rp {{ number_format($cost->nominal, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-muted-foreground whitespace-nowrap">
                                {{ $cost->user->name ?? '-' }}
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    @if(auth()->user()->hasPermission('costs.edit'))
                                        <a href="{{ route('costs.edit', $cost) }}" title="Edit Cost"
                                           class="uk-btn uk-btn-default uk-btn-xs p-1.5">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </a>
                                    @endif
                                    @if(auth()->user()->hasPermission('costs.delete'))
                                        <form action="{{ route('costs.destroy', $cost) }}" method="POST"
                                              onsubmit="return confirm('Hapus data cost {{ $cost->nama_biaya }}?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus Cost"
                                                    class="uk-btn uk-btn-default uk-btn-xs p-1.5 text-muted-foreground hover:text-destructive">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-muted-foreground">
                                Belum ada catatan biaya operasional (Cost) pada periode yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($costs->hasPages())
            <div class="p-4 border-t border-border">
                {{ $costs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
