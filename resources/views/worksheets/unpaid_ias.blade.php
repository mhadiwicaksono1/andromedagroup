@extends('layouts.cargo')

@section('title', 'LK Belum Bayar ke IAS — Andromeda Cargo')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-foreground">LK Belum Bayar ke IAS</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Daftar Lembar Kerja (termasuk Draft) yang belum tersinkronisasi dengan pembayaran IAS berstatus berhasil.</p>
        </div>
        <div class="flex items-center gap-2">
            @if(auth()->user()->hasPermission('ias_payments.view'))
                <a href="{{ route('ias.payments.index') }}" class="uk-btn uk-btn-default uk-btn-sm text-xs flex items-center gap-1.5 shadow-xs">
                    <span>Data Pembayaran ke IAS</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('worksheets.view'))
                <a href="{{ route('worksheets.index') }}" class="uk-btn uk-btn-secondary uk-btn-sm text-xs flex items-center gap-1.5 shadow-xs">
                    <span>Daftar Lembar Kerja</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="uk-card uk-card-default p-4 border border-amber-500/30 bg-amber-500/5">
            <p class="text-[11px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider">LK Belum Bayar IAS</p>
            <h3 class="text-xl font-bold font-mono text-amber-600 dark:text-amber-400 mt-1">{{ number_format($summary['total_lk'], 0, ',', '.') }} <span class="text-xs font-normal font-sans text-muted-foreground">LK</span></h3>
            @if($summary['total_draft'] > 0)
                <p class="text-[10px] text-muted-foreground mt-0.5">Termasuk {{ number_format($summary['total_draft'], 0, ',', '.') }} LK berstatus Draft</p>
            @endif
        </div>

        <div class="uk-card uk-card-default p-4 border border-border">
            <p class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider">Total Koli</p>
            <h3 class="text-xl font-bold font-mono text-foreground mt-1">{{ number_format($summary['total_koli'], 0, ',', '.') }} <span class="text-xs font-normal font-sans text-muted-foreground">koli</span></h3>
        </div>

        <div class="uk-card uk-card-default p-4 border border-border">
            <p class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider">Total Berat</p>
            <h3 class="text-xl font-bold font-mono text-foreground mt-1">{{ number_format($summary['total_berat'], 2, ',', '.') }} <span class="text-xs font-normal font-sans text-muted-foreground">kg</span></h3>
        </div>

        <div class="uk-card uk-card-default p-4 border border-border">
            <p class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider">Total Nilai LK</p>
            <h3 class="text-xl font-bold font-mono text-primary mt-1">Rp {{ number_format($summary['total_biaya'], 0, ',', '.') }}</h3>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="uk-card uk-card-default p-4 border border-border">
        <form action="{{ route('worksheets.unpaid_ias') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="uk-form-label text-[10px] font-semibold text-muted-foreground uppercase tracking-wider mb-1 block">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari no LK, no SMU, customer, keterangan..."
                       class="uk-input text-xs w-full">
            </div>

            <div>
                <label class="uk-form-label text-[10px] font-semibold text-muted-foreground uppercase tracking-wider mb-1 block">Customer</label>
                <select name="customer_id" class="select2 uk-select text-xs">
                    <option value="">Semua Pelanggan</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ $customerId == $c->id ? 'selected' : '' }}>
                            {{ $c->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="uk-form-label text-[10px] font-semibold text-muted-foreground uppercase tracking-wider mb-1 block">Status LK</label>
                <select name="status" class="uk-select text-xs">
                    <option value="">Semua Status</option>
                    <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="dinotakan" {{ $status === 'dinotakan' ? 'selected' : '' }}>Dinotakan</option>
                </select>
            </div>

            <div class="flex items-center gap-1.5">
                <div class="flex-1">
                    <label class="uk-form-label text-[10px] font-semibold text-muted-foreground uppercase tracking-wider mb-1 block">Dari</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" class="uk-input text-xs">
                </div>
                <div class="flex-1">
                    <label class="uk-form-label text-[10px] font-semibold text-muted-foreground uppercase tracking-wider mb-1 block">Sampai</label>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="uk-input text-xs">
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="uk-btn uk-btn-secondary uk-btn-sm text-xs flex-1 shadow-xs">
                    Filter
                </button>
                @if($search || $status || $customerId || $startDate || $endDate)
                    <a href="{{ route('worksheets.unpaid_ias') }}" class="uk-btn uk-btn-ghost uk-btn-sm text-xs text-destructive">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table of Worksheets Unpaid to IAS -->
    <div class="uk-card uk-card-default border border-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="uk-table uk-table-divider uk-table-hover uk-table-small text-xs">
                <thead>
                    <tr class="text-muted-foreground border-b border-border bg-muted/40">
                        <th class="py-3 px-4 font-medium">No. Lembar Kerja</th>
                        <th class="py-3 px-4 font-medium">Tipe</th>
                        <th class="py-3 px-4 font-medium">Tanggal</th>
                        <th class="py-3 px-4 font-medium">Nomor SMU</th>
                        <th class="py-3 px-4 font-medium">Daftar Customer &amp; Marking</th>
                        <th class="py-3 px-4 font-medium text-center">Koli (SMU/Detail)</th>
                        <th class="py-3 px-4 font-medium text-right">Berat (SMU/Detail)</th>
                        <th class="py-3 px-4 font-medium text-right">Total Biaya SMU</th>
                        <th class="py-3 px-4 font-medium text-center">Status LK</th>
                        <th class="py-3 px-4 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($worksheets as $ws)
                        <tr class="hover:bg-muted/40 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-foreground whitespace-nowrap">
                                <a href="{{ route('worksheets.show', $ws) }}" class="text-primary hover:underline">
                                    {{ $ws->nomor_lembar_kerja }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if(($ws->tipe ?? 'pecahan') === 'pernama')
                                    <span class="badge-tipe-pernama">PERNAMA</span>
                                @else
                                    <span class="badge-tipe-pecahan">PECAHAN</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-muted-foreground whitespace-nowrap">
                                {{ $ws->tanggal->format('d/m/Y') }}
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-foreground whitespace-nowrap">
                                {{ $ws->nomor_smu }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1 max-w-sm">
                                    @foreach($ws->items as $item)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] bg-muted text-foreground border border-border"
                                              title="{{ $item->customer->nama ?? '' }}: {{ $item->jumlah_koli }} koli, {{ number_format($item->berat_kg, 1) }} kg">
                                            <span>{{ $item->customer->nama ?? 'Customer' }}</span>
                                            @if($item->marking)
                                                <span class="font-mono font-semibold text-primary">[{{ $item->marking }}]</span>
                                            @endif
                                            <span class="text-muted-foreground">({{ $item->jumlah_koli }} koli)</span>
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono whitespace-nowrap {{ $ws->display_koli_smu != $ws->total_koli ? 'text-amber-600 font-semibold' : 'text-muted-foreground' }}">
                                {{ $ws->display_koli_smu }}/{{ $ws->total_koli }} koli
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono whitespace-nowrap {{ abs($ws->display_berat_smu - $ws->total_berat_kg) > 0.01 ? 'text-amber-600 font-semibold' : 'text-muted-foreground' }}">
                                {{ (float) $ws->display_berat_smu }}/{{ (float) $ws->total_berat_kg }} kg
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-foreground font-mono whitespace-nowrap">
                                Rp {{ number_format($ws->total_biaya, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($ws->status === 'draft')
                                    <span class="uk-label text-[10px]">DRAFT</span>
                                @elseif($ws->status === 'selesai')
                                    <span class="uk-label uk-label-warning text-[10px]">SELESAI</span>
                                @else
                                    <span class="uk-label uk-label-success text-[10px]">DINOTAKAN</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    @if(auth()->user()->hasPermission('ias_payments.view'))
                                        <a href="{{ route('ias.payments.create', ['nomor_smu' => $ws->nomor_smu, 'worksheet_id' => $ws->id]) }}"
                                           title="Catat Pembayaran ke IAS"
                                           class="uk-btn uk-btn-primary uk-btn-xs px-2 py-1 text-[11px] font-semibold flex items-center gap-1 shadow-xs whitespace-nowrap">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                                            </svg>
                                            <span>Bayar ke IAS</span>
                                        </a>
                                    @endif
                                    @if(auth()->user()->hasPermission('worksheets.view'))
                                    <a href="{{ route('worksheets.show', $ws) }}" title="Lihat Rincian LK"
                                       class="uk-btn uk-btn-default uk-btn-xs p-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 text-center text-muted-foreground">
                                Semua lembar kerja sudah tersinkronisasi dengan data pembayaran ke IAS berstatus berhasil.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($worksheets->hasPages())
            <div class="p-4 border-t border-border">
                {{ $worksheets->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
