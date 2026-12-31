@extends('layouts.cargo')

@section('title', 'History Saldo Customer — Andromeda Cargo')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-foreground">History Saldo Customer</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Riwayat mutasi saldo customer (masuk dari kelebihan pembayaran/deposit &amp; keluar untuk pembayaran piutang).</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('customers.index') }}" class="uk-btn uk-btn-default uk-btn-sm text-xs flex items-center gap-1.5 shadow-xs">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                <span>Master Customer</span>
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="uk-card uk-card-default p-4 border border-border">
            <p class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider">Total Saldo Masuk</p>
            <h3 class="text-xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-1">
                Rp {{ number_format($summary['total_masuk'], 0, ',', '.') }}
            </h3>
        </div>

        <div class="uk-card uk-card-default p-4 border border-border">
            <p class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider">Total Saldo Keluar</p>
            <h3 class="text-xl font-bold font-mono text-destructive mt-1">
                Rp {{ number_format($summary['total_keluar'], 0, ',', '.') }}
            </h3>
        </div>

        <div class="uk-card uk-card-default p-4 border border-border">
            <p class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider">Jumlah Mutasi</p>
            <h3 class="text-xl font-bold font-mono text-foreground mt-1">
                {{ number_format($summary['total_transaksi'], 0, ',', '.') }} <span class="text-xs font-normal font-sans text-muted-foreground">transaksi</span>
            </h3>
        </div>

        <div class="uk-card uk-card-default p-4 border border-primary/30 bg-primary/5">
            <p class="text-[11px] font-bold text-primary uppercase tracking-wider">Total Saldo Semua Customer</p>
            <h3 class="text-xl font-bold font-mono text-primary mt-1">
                Rp {{ number_format($summary['total_saldo_customer'], 0, ',', '.') }}
            </h3>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="uk-card uk-card-default p-4 sm:p-5 border border-border">
        <form action="{{ route('customers.history') }}" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="history-search" class="block text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">Pencarian</label>
                    <input id="history-search" type="text" name="search" value="{{ $search }}"
                           placeholder="Cari customer, keterangan, referensi..."
                           class="uk-input text-xs w-full">
                </div>

                <div class="lg:col-span-3">
                    <label for="history-customer" class="block text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">Customer</label>
                    <select id="history-customer" name="customer_id" class="select2 uk-select text-xs w-full">
                        <option value="">Semua Pelanggan</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ $customerId == $c->id ? 'selected' : '' }}>
                                {{ $c->kode_customer }} — {{ $c->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="history-tipe" class="block text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">Tipe Mutasi</label>
                    <select id="history-tipe" name="tipe" class="uk-select text-xs w-full">
                        <option value="">Semua Tipe</option>
                        <option value="masuk" {{ $tipe === 'masuk' ? 'selected' : '' }}>Saldo Masuk</option>
                        <option value="keluar" {{ $tipe === 'keluar' ? 'selected' : '' }}>Saldo Keluar</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="history-start" class="block text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">Dari Tanggal</label>
                    <input id="history-start" type="date" name="start_date" value="{{ $startDate }}" class="uk-input text-xs w-full">
                </div>

                <div class="lg:col-span-2">
                    <label for="history-end" class="block text-[11px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">Sampai Tanggal</label>
                    <input id="history-end" type="date" name="end_date" value="{{ $endDate }}" class="uk-input text-xs w-full">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-border/70">
                @if($search || $customerId || $tipe || $startDate || $endDate)
                    <a href="{{ route('customers.history') }}" class="uk-btn uk-btn-ghost uk-btn-sm text-xs text-destructive">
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
        </form>
    </div>

    <!-- History Table -->
    <div class="uk-card uk-card-default border border-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="uk-table uk-table-divider uk-table-hover uk-table-small text-xs">
                <thead>
                    <tr class="text-muted-foreground border-b border-border bg-muted/40">
                        <th class="py-3 px-4 font-medium">Tanggal</th>
                        <th class="py-3 px-4 font-medium">Customer</th>
                        <th class="py-3 px-4 font-medium text-center">Tipe</th>
                        <th class="py-3 px-4 font-medium">Keterangan</th>
                        <th class="py-3 px-4 font-medium">Referensi</th>
                        <th class="py-3 px-4 font-medium text-right">Jumlah</th>
                        <th class="py-3 px-4 font-medium text-right">Saldo Setelah Mutasi</th>
                        <th class="py-3 px-4 font-medium">Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($histories as $h)
                        <tr class="hover:bg-muted/40 transition-colors">
                            <td class="py-3.5 px-4 text-muted-foreground whitespace-nowrap">
                                {{ $h->tanggal ? $h->tanggal->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($h->customer)
                                    <a href="{{ route('customers.show', $h->customer) }}" class="font-semibold text-foreground hover:text-primary transition-colors">
                                        {{ $h->customer->nama }}
                                    </a>
                                    <span class="block text-[10px] font-mono text-muted-foreground">{{ $h->customer->kode_customer }}</span>
                                @else
                                    <span class="text-muted-foreground">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($h->tipe === 'masuk')
                                    <span class="uk-label uk-label-success text-[10px]">MASUK (+)</span>
                                @else
                                    <span class="uk-label uk-label-danger text-[10px]">KELUAR (-)</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-foreground max-w-xs">
                                {{ $h->keterangan ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($h->payment)
                                    <a href="{{ route('payments.show', $h->payment) }}" class="font-mono font-bold text-primary hover:underline text-[11px]">
                                        {{ $h->referensi ?? $h->payment->nomor_pembayaran }}
                                    </a>
                                @elseif($h->referensi)
                                    <span class="font-mono font-medium text-muted-foreground text-[11px]">{{ $h->referensi }}</span>
                                @else
                                    <span class="text-muted-foreground">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold whitespace-nowrap {{ $h->tipe === 'masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-destructive' }}">
                                {{ $h->tipe === 'masuk' ? '+' : '-' }} Rp {{ number_format($h->jumlah, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-foreground whitespace-nowrap" title="Saldo awal: Rp {{ number_format($h->saldo_awal, 0, ',', '.') }}">
                                Rp {{ number_format($h->saldo_akhir, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-muted-foreground whitespace-nowrap">
                                {{ $h->user->name ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-muted-foreground">
                                Belum ada riwayat mutasi saldo customer.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($histories->hasPages())
            <div class="p-4 border-t border-border">
                {{ $histories->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
