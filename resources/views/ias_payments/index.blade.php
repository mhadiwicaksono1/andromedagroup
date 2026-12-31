@extends('layouts.cargo')

@section('title', 'Pembayaran ke IAS (InJourney Aviation Services) — Andromeda Cargo')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-foreground">Pembayaran ke IAS (InJourney Aviation Services)</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Catatan pengeluaran &amp; impor transaksi pembayaran terminal handling &amp; pergudangan kargo ke IAS.</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap self-start">
            <a href="{{ route('ias.payments.template', ['format' => 'xlsx']) }}" class="uk-btn uk-btn-default uk-btn-sm text-xs flex items-center gap-1.5 shadow-xs border-emerald-600/30 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/20">
                <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span>Unduh Template Excel (.xlsx)</span>
            </a>

            <button type="button" uk-toggle="target: #modal-import-ias" 
                    class="uk-btn uk-btn-secondary uk-btn-sm text-xs flex items-center gap-1.5 shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                </svg>
                <span>Import Pembayaran IAS</span>
            </button>

            <a href="{{ route('ias.payments.create') }}" class="uk-btn uk-btn-primary uk-btn-sm text-xs flex items-center gap-1.5 shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Catat Manual</span>
            </a>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Dana Keluar ke IAS -->
        <div class="uk-card uk-card-default border border-border p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-muted-foreground uppercase tracking-wider">Total Dana Keluar ke IAS</span>
                <span class="p-1.5 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </span>
            </div>
            <div class="mt-3">
                <span class="text-xl font-bold font-mono text-amber-600 dark:text-amber-400">
                    Rp {{ number_format($summary['total_nominal'], 0, ',', '.') }}
                </span>
                <p class="text-[11px] text-muted-foreground mt-0.5">
                    Akumulasi seluruh pembayaran ke IAS
                </p>
            </div>
        </div>

        <!-- Bulan Ini -->
        <div class="uk-card uk-card-default border border-border p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-muted-foreground uppercase tracking-wider">Bulan Ini</span>
                <span class="p-1.5 rounded-md bg-blue-500/10 text-blue-600 dark:text-blue-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                </span>
            </div>
            <div class="mt-3">
                <span class="text-xl font-bold font-mono text-foreground">
                    Rp {{ number_format($summary['bulan_ini_nominal'], 0, ',', '.') }}
                </span>
                <p class="text-[11px] text-muted-foreground mt-0.5 font-mono">
                    Periode {{ now()->translatedFormat('F Y') }}
                </p>
            </div>
        </div>

        <!-- Total Transaksi -->
        <div class="uk-card uk-card-default border border-border p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-muted-foreground uppercase tracking-wider">Total Transaksi</span>
                <span class="p-1.5 rounded-md bg-purple-500/10 text-purple-600 dark:text-purple-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </span>
            </div>
            <div class="mt-3">
                <span class="text-xl font-bold font-mono text-foreground">
                    {{ $summary['total_transaksi'] }} Transaksi
                </span>
                <p class="text-[11px] text-muted-foreground mt-0.5">
                    {{ $summary['total_berhasil'] }} Berhasil
                </p>
            </div>
        </div>

        <!-- Cash Back IAS -->
        <div class="uk-card uk-card-default border border-border p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-muted-foreground uppercase tracking-wider">Total Cash Back IAS</span>
                <span class="p-1.5 rounded-md bg-teal-500/10 text-teal-600 dark:text-teal-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </span>
            </div>
            <div class="mt-3">
                <span class="text-xl font-bold font-mono text-teal-600 dark:text-teal-400">
                    Rp {{ number_format($summary['total_cashback'], 0, ',', '.') }}
                </span>
                <p class="text-[11px] text-muted-foreground mt-0.5">
                    Bulan ini: <strong class="text-foreground">Rp {{ number_format($summary['bulan_ini_cashback'], 0, ',', '.') }}</strong> (@ Rp 200/kg)
                </p>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="uk-card uk-card-default border border-border p-4 sm:p-5">
        <form action="{{ route('ias.payments.index') }}" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                <div class="sm:col-span-2 lg:col-span-4">
                    <label for="ias-search" class="block text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">Pencarian</label>
                    <input id="ias-search" type="text" name="search" value="{{ $search }}"
                           placeholder="Cari no. transaksi, kuitansi, nota, SMU, catatan..."
                           class="uk-input text-xs w-full">
                </div>

                <div class="lg:col-span-2">
                    <label for="ias-start-date" class="block text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">Dari Tanggal</label>
                    <input id="ias-start-date" type="date" name="start_date" value="{{ $startDate }}" class="uk-input text-xs w-full">
                </div>

                <div class="lg:col-span-2">
                    <label for="ias-end-date" class="block text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">Sampai Tanggal</label>
                    <input id="ias-end-date" type="date" name="end_date" value="{{ $endDate }}" class="uk-input text-xs w-full">
                </div>

                <div class="lg:col-span-2">
                    <label for="ias-bank" class="block text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">Bank Pengirim</label>
                    <select id="ias-bank" name="bank" class="uk-select text-xs w-full">
                        <option value="">Semua Bank</option>
                        <option value="BCA" {{ $bank === 'BCA' ? 'selected' : '' }}>BCA</option>
                        <option value="Mandiri" {{ $bank === 'Mandiri' ? 'selected' : '' }}>Mandiri</option>
                        <option value="BNI" {{ $bank === 'BNI' ? 'selected' : '' }}>BNI</option>
                        <option value="BRI" {{ $bank === 'BRI' ? 'selected' : '' }}>BRI</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="ias-status" class="block text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">Status</label>
                    <select id="ias-status" name="status" class="uk-select text-xs w-full">
                        <option value="">Semua Status</option>
                        <option value="berhasil" {{ $status === 'berhasil' ? 'selected' : '' }}>Berhasil</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="gagal" {{ $status === 'gagal' ? 'selected' : '' }}>Gagal</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-3 border-t border-border/70">
                <span class="text-[11px] text-muted-foreground">
                    @if($startDate || $endDate)
                        Menampilkan transaksi periode
                        <strong class="text-foreground">{{ $startDate ?: 'awal' }}</strong> s/d
                        <strong class="text-foreground">{{ $endDate ?: 'sekarang' }}</strong>.
                    @else
                        Menampilkan seluruh periode transaksi.
                    @endif
                </span>
                <div class="flex items-center justify-end gap-2">
                    @if($search || $bank || $status || $startDate || $endDate)
                        <a href="{{ route('ias.payments.index') }}" class="uk-btn uk-btn-ghost uk-btn-sm text-xs text-destructive">
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit" class="uk-btn uk-btn-primary uk-btn-sm text-xs shadow-xs flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"></path>
                        </svg>
                        <span>Terapkan Filter</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Table of IAS Payments -->
    <div class="uk-card uk-card-default border border-border overflow-hidden">
        <div class="overflow-x-auto">
            @php
                $currentSort = $sort ?? 'tanggal';
                $currentDirection = $direction ?? 'desc';
                $sortUrl = function (string $column) use ($currentSort, $currentDirection) {
                    $nextDirection = ($currentSort === $column && $currentDirection === 'asc') ? 'desc' : 'asc';
                    $params = array_merge(
                        collect(request()->query())->except(['page', 'sort', 'direction'])->all(),
                        ['sort' => $column, 'direction' => $nextDirection]
                    );
                    return route('ias.payments.index', $params);
                };
                $sortIndicator = function (string $column) use ($currentSort, $currentDirection) {
                    if ($currentSort !== $column) {
                        return '<svg class="w-3 h-3 opacity-30 group-hover:opacity-70 transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"></path></svg>';
                    }
                    return $currentDirection === 'asc'
                        ? '<svg class="w-3 h-3 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>'
                        : '<svg class="w-3 h-3 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>';
                };
            @endphp
            <table class="uk-table uk-table-divider uk-table-hover uk-table-small text-xs">
                <thead>
                    <tr class="bg-muted/40 text-muted-foreground border-b border-border">
                        <th class="py-3 px-4 font-medium">
                            <a href="{{ $sortUrl('tanggal') }}" class="group inline-flex items-center gap-1 hover:text-foreground transition-colors">Tanggal {!! $sortIndicator('tanggal') !!}</a>
                        </th>
                        <th class="py-3 px-4 font-medium">
                            <a href="{{ $sortUrl('no_kuitansi') }}" class="group inline-flex items-center gap-1 hover:text-foreground transition-colors">No. Kuitansi / Transaksi {!! $sortIndicator('no_kuitansi') !!}</a>
                        </th>
                        <th class="py-3 px-4 font-medium">
                            <a href="{{ $sortUrl('nomor_smu') }}" class="group inline-flex items-center gap-1 hover:text-foreground transition-colors">Dasar Master SMU / AWB {!! $sortIndicator('nomor_smu') !!}</a>
                        </th>
                        <th class="py-3 px-4 font-medium">
                            <a href="{{ $sortUrl('berat_kg') }}" class="group inline-flex items-center gap-1 hover:text-foreground transition-colors">Koli &amp; Berat {!! $sortIndicator('berat_kg') !!}</a>
                        </th>
                        <th class="py-3 px-4 font-medium">
                            <a href="{{ $sortUrl('nomor_nota') }}" class="group inline-flex items-center gap-1 hover:text-foreground transition-colors">Dasar Nota {!! $sortIndicator('nomor_nota') !!}</a>
                        </th>
                        <th class="py-3 px-4 font-medium">
                            <a href="{{ $sortUrl('note') }}" class="group inline-flex items-center gap-1 hover:text-foreground transition-colors">Note {!! $sortIndicator('note') !!}</a>
                        </th>
                        <th class="py-3 px-4 font-medium text-right">
                            <a href="{{ $sortUrl('handling') }}" class="group inline-flex items-center justify-end gap-1 hover:text-foreground transition-colors">Rincian Handling {!! $sortIndicator('handling') !!}</a>
                        </th>
                        <th class="py-3 px-4 font-medium text-right">
                            <a href="{{ $sortUrl('nominal') }}" class="group inline-flex items-center justify-end gap-1 hover:text-foreground transition-colors">Total Bayar (Rp) {!! $sortIndicator('nominal') !!}</a>
                        </th>
                        <th class="py-3 px-4 font-medium text-right text-teal-600 dark:text-teal-400">
                            <a href="{{ $sortUrl('cashback') }}" class="group inline-flex items-center justify-end gap-1 hover:text-foreground transition-colors">Cash Back (Rp) {!! $sortIndicator('cashback') !!}</a>
                        </th>
                        <th class="py-3 px-4 font-medium text-center">
                            <a href="{{ $sortUrl('status') }}" class="group inline-flex items-center justify-center gap-1 hover:text-foreground transition-colors">Status {!! $sortIndicator('status') !!}</a>
                        </th>
                        <th class="py-3 px-4 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($payments as $p)
                        <tr class="hover:bg-muted/40 transition-colors">
                            <td class="py-3.5 px-4 text-muted-foreground whitespace-nowrap">
                                {{ $p->tanggal->format('d/m/Y') }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-mono font-bold text-foreground">
                                    {{ $p->no_kuitansi ?? $p->nomor_transaksi_ias }}
                                </div>
                                @if($p->no_btb)
                                    <div class="text-[10px] text-muted-foreground font-mono">
                                        BTB: {{ $p->no_btb }}
                                    </div>
                                @elseif($p->no_kuitansi && $p->nomor_transaksi_ias !== $p->no_kuitansi)
                                    <div class="text-[10px] text-muted-foreground font-mono">
                                        ID: {{ $p->nomor_transaksi_ias }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($p->nomor_smu)
                                    @php
                                        $smus = array_filter(array_map('trim', explode(',', $p->nomor_smu)));
                                    @endphp
                                    <div class="space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-1 max-w-[220px]">
                                            @foreach($smus as $smuItem)
                                                @php
                                                    $cleanS = str_replace(['-', ' '], '', $smuItem);
                                                    $matchedWs = \App\Models\Worksheet::where('nomor_smu', $smuItem)->orWhere('nomor_smu', $cleanS)->first();
                                                @endphp
                                                @if($matchedWs)
                                                    <a href="{{ route('worksheets.show', $matchedWs) }}" class="font-mono font-bold text-primary hover:underline text-[11px]" title="Lihat Lembar Kerja">
                                                        {{ $smuItem }}
                                                    </a>{{ !$loop->last ? ',' : '' }}
                                                @else
                                                    <span class="font-mono font-bold text-foreground text-[11px]">{{ $smuItem }}{{ !$loop->last ? ',' : '' }}</span>
                                                @endif
                                            @endforeach
                                        </div>
                                        @if($p->airline)
                                            <span class="text-[10px] text-muted-foreground block truncate max-w-[200px]" title="{{ $p->airline }}">
                                                {{ $p->airline }}
                                            </span>
                                        @endif
                                        @if($p->ori && $p->dst)
                                            <span class="text-[9px] font-mono px-1.5 py-0.5 bg-muted rounded text-muted-foreground">
                                                {{ $p->ori }} &rarr; {{ $p->dst }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted-foreground">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @php
                                    $koliVal = $p->koli > 0 ? $p->koli : ($p->worksheet?->total_koli ?? 0);
                                    $beratVal = $p->berat_kg > 0 ? $p->berat_kg : ($p->worksheet?->total_berat_kg ?? 0);
                                @endphp
                                <div class="font-mono font-semibold text-foreground">
                                    {{ number_format($beratVal, 1, ',', '.') }} kg
                                </div>
                                <div class="text-[10px] text-muted-foreground">
                                    {{ $koliVal }} koli
                                </div>
                                @if($p->komoditi)
                                    <div class="text-[9px] text-muted-foreground/80 truncate max-w-[120px]" title="{{ $p->komoditi }}">
                                        {{ $p->komoditi }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($p->invoices->isNotEmpty())
                                    <div class="space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-1 max-w-[180px]">
                                             @foreach($p->invoices as $inv)
                                                <a href="{{ route('invoices.show', $inv) }}" class="font-mono font-bold text-primary hover:underline text-[11px]" title="Lihat Detail Nota">
                                                    {{ $inv->nomor_nota }}
                                                </a>{{ !$loop->last ? ',' : '' }}
                                            @endforeach
                                        </div>
                                        @php
                                            $custNames = $p->invoices->map(fn($i) => $i->customer?->nama)->filter()->unique()->values();
                                        @endphp
                                        @if($custNames->isNotEmpty())
                                            <span class="text-[10px] text-muted-foreground block truncate max-w-[170px]" title="{{ $custNames->implode(', ') }}">
                                                {{ $custNames->implode(', ') }}
                                            </span>
                                        @endif
                                    </div>
                                @elseif($p->nomor_nota)
                                    <span class="font-mono font-bold text-primary text-[11px]">{{ $p->nomor_nota }}</span>
                                @else
                                    <span class="text-[11px] text-muted-foreground italic">Belum Ada Nota</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 align-top note-cell min-w-[160px]" data-note-url="{{ route('ias.payments.updateNote', $p) }}">
                                <div class="note-display flex items-start gap-1.5 max-w-[220px]">
                                    @if($p->note)
                                        <span class="note-text text-[11px] font-medium text-destructive border border-destructive/40 bg-destructive/5 rounded px-1.5 py-0.5 break-words whitespace-pre-line" data-note="{{ $p->note }}">{{ $p->note }}</span>
                                    @else
                                        <span class="note-text text-[11px] text-muted-foreground italic" data-note="">-</span>
                                    @endif
                                    @if(auth()->user()->hasPermission('ias_payments.note'))
                                        <button type="button" class="btn-edit-note text-muted-foreground hover:text-primary p-0.5 rounded transition-colors flex-shrink-0" title="Edit Note">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                                @if(auth()->user()->hasPermission('ias_payments.note'))
                                    <div class="note-editor hidden space-y-1.5 max-w-[240px]">
                                        <textarea rows="2" class="note-input uk-textarea text-xs w-full" placeholder="Tulis note...">{{ $p->note }}</textarea>
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" class="btn-save-note uk-btn uk-btn-primary uk-btn-xs shadow-xs">Simpan</button>
                                            <button type="button" class="btn-cancel-note uk-btn uk-btn-default uk-btn-xs">Batal</button>
                                        </div>
                                        <div class="note-feedback text-[10px]"></div>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap font-mono text-[11px]">
                                @if($p->handling > 0 || $p->adm_fee > 0 || $p->pndp > 0)
                                    <div><span class="text-muted-foreground text-[10px]">Hndl:</span> {{ number_format($p->handling, 0, ',', '.') }}</div>
                                    @if($p->adm_fee > 0)
                                        <div class="text-[10px] text-muted-foreground">Adm: {{ number_format($p->adm_fee, 0, ',', '.') }}</div>
                                    @endif
                                    @if($p->pndp > 0)
                                        <div class="text-[10px] text-muted-foreground">PNDP: {{ number_format($p->pndp, 0, ',', '.') }}</div>
                                    @endif
                                @else
                                    <span class="text-muted-foreground">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-amber-600 dark:text-amber-400 whitespace-nowrap">
                                Rp {{ number_format($p->nominal, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-semibold {{ $p->cashback > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-muted-foreground/50' }} whitespace-nowrap">
                                {{ $p->cashback > 0 ? 'Rp ' . number_format($p->cashback, 0, ',', '.') : '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($p->status === 'berhasil')
                                    <span class="uk-label uk-label-success text-[10px]">BERHASIL</span>
                                @elseif($p->status === 'pending')
                                    <span class="uk-label uk-label-warning text-[10px]">PENDING</span>
                                @else
                                    <span class="uk-label uk-label-danger text-[10px]">GAGAL</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <form action="{{ route('ias.payments.destroy', $p) }}" method="POST"
                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan pembayaran ke IAS ini?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="uk-btn uk-btn-destructive uk-btn-xs shadow-xs">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-12 text-center text-muted-foreground">
                                Belum ada catatan pembayaran dari perusahaan ke IAS. Silakan klik tombol <strong>Import Pembayaran IAS</strong> atau <strong>Catat Manual</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="p-4 border-t border-border">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Import CSV IAS -->
<div id="modal-import-ias" uk-modal>
    <div class="uk-modal-dialog uk-modal-body bg-card border border-border rounded-xl p-6 shadow-xl max-w-lg">
        <button class="uk-modal-close-default" type="button" uk-close></button>
        <h2 class="text-base font-bold text-foreground">Import File Pembayaran ke IAS</h2>
        <p class="text-xs text-muted-foreground mt-1 mb-4">
            Unggah file laporan tagihan/kuitansi Excel dari IAS (.xlsx, .xls) atau file .CSV untuk dicatat dan dicocokkan otomatis.
        </p>

        <form action="{{ route('ias.payments.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="p-4 rounded-lg border-2 border-dashed border-border text-center bg-muted/20 hover:bg-muted/40 transition-colors">
                <input type="file" name="file_import" accept=".xlsx,.xls,.csv,.txt" required class="w-full text-xs cursor-pointer">
                <p class="text-[11px] text-muted-foreground mt-2">
                    Format file: <strong>Excel (.xlsx, .xls)</strong> atau <strong>.CSV</strong>. Maksimal 10MB.
                </p>
                <div class="mt-2 text-left space-y-1 text-[11px] text-muted-foreground bg-background/60 p-2.5 rounded border border-border">
                    <p class="text-emerald-600 dark:text-emerald-400 font-semibold flex items-center gap-1">
                        <span>✓</span> Mendukung format resmi tabel kuitansi IAS (AWB, BTB/TTB, Airline, Qty, GW, CHW, Handling, Adm Fee, PNDP, Total).
                    </p>
                    <p class="text-emerald-600 dark:text-emerald-400 font-semibold flex items-center gap-1">
                        <span>✓</span> Baris subtotal hijau (<em>"Total Kuitansi..."</em>) dilewati secara otomatis.
                    </p>
                    <p class="text-emerald-600 dark:text-emerald-400 font-semibold flex items-center gap-1">
                        <span>✓</span> Jika nomor SMU memiliki 2 baris (misal 2x pengiriman 1 SMU), kedua baris tetap tersimpan dan ditampilkan terpisah.
                    </p>
                    <p class="text-emerald-600 dark:text-emerald-400 font-semibold flex items-center gap-1">
                        <span>✓</span> Cashback otomatis diestimasi Rp 200/kg dari berat kargo (CHW/GW).
                    </p>
                </div>
            </div>

            <div class="p-3 bg-muted/40 rounded-lg text-xs space-y-1 text-muted-foreground">
                <p class="font-bold text-foreground">Kolom yang Dikenali Otomatis:</p>
                <p class="font-mono text-[10px] break-all">No, Nomor Kuitansi, No. BTB/TTB, AWB, Airline, Tanggal, Customer, Shipper, Consignee, ORI, DST, Komoditi, Goods, Qty, GW, CHW, Handling, Adm Fee, PNDP, Total</p>
                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <a href="{{ route('ias.payments.template', ['format' => 'xlsx']) }}" class="text-emerald-600 dark:text-emerald-400 hover:underline font-semibold inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span>Unduh Contoh Template Excel (.xlsx)</span>
                    </a>
                    <span class="text-muted-foreground/40">|</span>
                    <a href="{{ route('ias.payments.template', ['format' => 'csv']) }}" class="text-muted-foreground hover:text-foreground text-[11px] inline-flex items-center gap-1">
                        <span>Format CSV (.csv)</span>
                    </a>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-border">
                <button class="uk-btn uk-btn-default uk-btn-sm text-xs uk-modal-close" type="button">Batal</button>
                <button type="submit" class="uk-btn uk-btn-primary uk-btn-sm text-xs shadow-sm">
                    Mulai Impor File
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        document.querySelectorAll('.note-cell').forEach(function (cell) {
            const display = cell.querySelector('.note-display');
            const editor = cell.querySelector('.note-editor');
            const textEl = cell.querySelector('.note-text');
            const input = cell.querySelector('.note-input');
            const editBtn = cell.querySelector('.btn-edit-note');
            const saveBtn = cell.querySelector('.btn-save-note');
            const cancelBtn = cell.querySelector('.btn-cancel-note');
            const feedback = cell.querySelector('.note-feedback');

            if (!editBtn || !editor || !input) return;

            editBtn.addEventListener('click', function () {
                input.value = textEl.dataset.note || '';
                display.classList.add('hidden');
                editor.classList.remove('hidden');
                feedback.textContent = '';
                feedback.className = 'note-feedback text-[10px]';
                input.focus();
            });

            cancelBtn.addEventListener('click', function () {
                editor.classList.add('hidden');
                display.classList.remove('hidden');
                feedback.textContent = '';
            });

            async function saveNote() {
                saveBtn.disabled = true;
                feedback.textContent = 'Menyimpan...';
                feedback.className = 'note-feedback text-[10px] text-muted-foreground';

                try {
                    const response = await fetch(cell.dataset.noteUrl, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ note: input.value }),
                    });

                    const data = await response.json().catch(function () { return {}; });

                    if (!response.ok) {
                        const errorMsg = data.errors?.note?.[0] || data.message || 'Gagal menyimpan note.';
                        throw new Error(errorMsg);
                    }

                    const savedNote = data.note || '';
                    textEl.dataset.note = savedNote;
                    textEl.textContent = savedNote || '-';
                    textEl.className = savedNote
                        ? 'note-text text-[11px] font-medium text-destructive border border-destructive/40 bg-destructive/5 rounded px-1.5 py-0.5 break-words whitespace-pre-line'
                        : 'note-text text-[11px] text-muted-foreground italic';
                    editor.classList.add('hidden');
                    display.classList.remove('hidden');
                } catch (err) {
                    feedback.textContent = err.message || 'Gagal menyimpan note.';
                    feedback.className = 'note-feedback text-[10px] text-destructive';
                } finally {
                    saveBtn.disabled = false;
                }
            }

            saveBtn.addEventListener('click', saveNote);

            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    cancelBtn.click();
                }
                if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                    saveNote();
                }
            });
        });
    });
</script>
@endpush
