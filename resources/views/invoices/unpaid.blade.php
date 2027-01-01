@extends('layouts.cargo')

@section('title', 'Nota Belum Terbayar — Andromeda Cargo')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-foreground">Nota Belum Terbayar</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Daftar seluruh nota penagihan yang belum lunas (status Belum Lunas &amp; Sebagian) beserta sisa piutang berjalan.</p>
        </div>
        <div class="flex items-center gap-2">
            @if(auth()->user()->hasPermission('invoices.view'))
                <a href="{{ route('invoices.index') }}" class="uk-btn uk-btn-default uk-btn-sm text-xs flex items-center gap-1.5 shadow-xs">
                    <span>Semua Nota &amp; Piutang</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('invoices.create'))
                <a href="{{ route('invoices.create') }}" class="uk-btn uk-btn-primary uk-btn-sm text-xs flex items-center gap-1.5 shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    <span>Buat Nota Baru</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="uk-card uk-card-default p-4 border border-border">
            <p class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider">Jumlah Nota Belum Lunas</p>
            <h3 class="text-xl font-bold font-mono text-foreground mt-1">{{ number_format($summary['total_nota'], 0, ',', '.') }} <span class="text-xs font-normal font-sans text-muted-foreground">nota</span></h3>
        </div>

        <div class="uk-card uk-card-default p-4 border border-border">
            <p class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider">Total Nilai Nota</p>
            <h3 class="text-xl font-bold font-mono text-foreground mt-1">Rp {{ number_format($summary['total_nilai_nota'], 0, ',', '.') }}</h3>
        </div>

        <div class="uk-card uk-card-default p-4 border border-border">
            <p class="text-[11px] font-medium text-muted-foreground uppercase tracking-wider">Sudah Terbayar</p>
            <h3 class="text-xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-1">Rp {{ number_format($summary['total_dibayar'], 0, ',', '.') }}</h3>
        </div>

        <div class="uk-card uk-card-default p-4 border border-destructive/40 bg-destructive/5">
            <p class="text-[11px] font-bold text-destructive uppercase tracking-wider">Total Sisa Piutang</p>
            <h3 class="text-xl font-bold font-mono text-destructive mt-1">Rp {{ number_format($summary['total_sisa_piutang'], 0, ',', '.') }}</h3>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="uk-card uk-card-default p-4 border border-border">
        <form action="{{ route('invoices.unpaid') }}" method="GET" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative flex-1 w-full">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nomor nota atau nama customer..."
                       class="uk-input text-xs w-full">
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto flex-wrap sm:flex-nowrap">
                <select name="customer_id" class="select2 uk-select text-xs min-w-[180px] max-w-[220px]">
                    <option value="">Semua Pelanggan</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ $customerId == $c->id ? 'selected' : '' }}>
                            {{ $c->nama }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="uk-select text-xs">
                    <option value="">Semua Status Belum Lunas</option>
                    <option value="belum_lunas" {{ $status === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas</option>
                    <option value="sebagian" {{ $status === 'sebagian' ? 'selected' : '' }}>Sebagian</option>
                </select>

                <button type="submit" class="uk-btn uk-btn-secondary uk-btn-sm text-xs shadow-xs">
                    Filter
                </button>

                @if($search || $status || $customerId)
                    <a href="{{ route('invoices.unpaid') }}" class="uk-btn uk-btn-ghost uk-btn-sm text-xs text-destructive">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if($selectedCustomer)
        @php
            $custSaldo = (float) $selectedCustomer->saldo;
            $hasSelectedUnpaid = $selectedCustomerTotalPiutang > 0 && $selectedCustomerUnpaidInvoices->isNotEmpty();
        @endphp
        <div class="uk-card uk-card-default border border-primary/30 bg-primary/5 p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-full bg-primary/15 text-primary flex items-center justify-center font-bold text-xs flex-shrink-0">
                        {{ strtoupper(substr($selectedCustomer->nama, 0, 1)) }}
                    </div>
                    <div>
                        <div class="text-sm font-bold text-foreground">
                            {{ $selectedCustomer->nama }}
                            <span class="font-mono text-[10px] font-medium text-muted-foreground">({{ $selectedCustomer->kode_customer }})</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1 text-[11px]">
                            <span class="text-muted-foreground">Sisa Piutang:
                                <strong class="font-mono text-destructive">Rp {{ number_format($selectedCustomerTotalPiutang, 0, ',', '.') }}</strong>
                                ({{ $selectedCustomerUnpaidInvoices->count() }} nota)
                            </span>
                            <span class="text-muted-foreground">Saldo Customer:
                                <strong class="font-mono {{ $custSaldo > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-destructive' }}">Rp {{ number_format($custSaldo, 0, ',', '.') }}</strong>
                            </span>
                        </div>
                        @if($hasSelectedUnpaid && $custSaldo <= 0)
                            <p class="text-[11px] text-amber-600 dark:text-amber-400 font-medium mt-1.5">
                                Saldo customer Rp 0 — tambahkan saldo terlebih dahulu untuk melakukan pembayaran via saldo.
                            </p>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap self-start sm:self-auto">
                    @if($hasSelectedUnpaid)
                        @if($custSaldo > 0)
                            <button type="button" uk-toggle="target: #modal-bayar-piutang-customer"
                                    class="uk-btn uk-btn-primary uk-btn-sm text-xs font-semibold flex items-center gap-1.5 shadow-sm">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                                <span>Bayar Piutang</span>
                            </button>
                        @else
                            <button type="button" disabled title="Saldo customer Rp 0 — tidak dapat melakukan pembayaran via saldo"
                                    class="uk-btn uk-btn-primary uk-btn-sm text-xs font-semibold flex items-center gap-1.5 shadow-sm opacity-50 cursor-not-allowed">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                                <span>Bayar Piutang</span>
                            </button>
                        @endif
                    @else
                        <span class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold">Tidak ada piutang belum lunas</span>
                    @endif
                    @if(auth()->user()->hasPermission('customers.view'))
                        <a href="{{ route('customers.history', ['customer_id' => $selectedCustomer->id]) }}"
                           class="uk-btn uk-btn-default uk-btn-sm text-xs shadow-xs">
                            History Saldo
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Table of Unpaid Invoices -->
    <div class="uk-card uk-card-default border border-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="uk-table uk-table-divider uk-table-hover uk-table-small text-xs">
                <thead>
                    <tr class="text-muted-foreground border-b border-border bg-muted/40">
                        <th class="py-3 px-4 font-medium">Nomor Nota</th>
                        <th class="py-3 px-4 font-medium">Tanggal</th>
                        <th class="py-3 px-4 font-medium">Customer</th>
                        <th class="py-3 px-4 font-medium text-center">LK</th>
                        <th class="py-3 px-4 font-medium text-right">Nilai Nota</th>
                        <th class="py-3 px-4 font-medium text-right">Terbayar</th>
                        <th class="py-3 px-4 font-medium text-right">Sisa Piutang</th>
                        <th class="py-3 px-4 font-medium text-center">Status</th>
                        <th class="py-3 px-4 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($invoices as $inv)
                        <tr class="hover:bg-muted/40 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold">
                                <a href="{{ route('invoices.show', $inv) }}" class="text-primary hover:underline">
                                    {{ $inv->nomor_nota }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 text-muted-foreground whitespace-nowrap">
                                {{ $inv->tanggal->format('d/m/Y') }}
                            </td>
                            <td class="py-3.5 px-4 font-medium text-foreground">
                                {{ $inv->customer->nama ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-medium bg-muted text-foreground border border-border">
                                    {{ count($inv->display_items) }} LK
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-foreground whitespace-nowrap">
                                Rp {{ number_format($inv->total_nota, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-semibold font-mono text-emerald-500 whitespace-nowrap">
                                Rp {{ number_format($inv->jumlah_dibayar, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold font-mono text-destructive whitespace-nowrap">
                                Rp {{ number_format($inv->sisa_piutang, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($inv->status_pembayaran === 'sebagian')
                                    <span class="uk-label uk-label-warning text-[10px]">SEBAGIAN</span>
                                @else
                                    <span class="uk-label uk-label-danger text-[10px]">BELUM LUNAS</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" uk-toggle="target: #modal-payment-{{ $inv->id }}"
                                            title="Bayar Piutang Nota {{ $inv->nomor_nota }}"
                                            class="uk-btn uk-btn-primary uk-btn-xs px-2 py-1 text-[11px] font-semibold flex items-center gap-1 shadow-xs whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                        </svg>
                                        <span>Bayar Piutang</span>
                                    </button>
                                    @if(auth()->user()->hasPermission('invoices.view'))
                                    <a href="{{ route('invoices.show', $inv) }}" title="Lihat Rincian"
                                       class="uk-btn uk-btn-default uk-btn-xs p-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    <a href="{{ route('invoices.print', $inv) }}" target="_blank" title="Cetak Nota Resmi"
                                       class="uk-btn uk-btn-default uk-btn-xs p-1.5 text-primary">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                        </svg>
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-muted-foreground">
                                Semua nota penagihan sudah lunas. Tidak ada nota belum terbayar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($invoices->hasPages())
            <div class="p-4 border-t border-border">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Bayar Piutang via Saldo Customer (alokasi FIFO ke nota tertua) -->
@if($selectedCustomer && $selectedCustomerTotalPiutang > 0 && (float) $selectedCustomer->saldo > 0)
    @php
        $modalSaldo = (float) $selectedCustomer->saldo;
        $modalMaxSaldo = min($modalSaldo, $selectedCustomerTotalPiutang);
    @endphp
    <div id="modal-bayar-piutang-customer" uk-modal>
        <div class="uk-modal-dialog uk-modal-body bg-card border border-border rounded-xl max-w-2xl p-6 text-left">
            <button class="uk-modal-close-default" type="button" uk-close></button>

            <h3 class="text-lg font-bold tracking-tight text-foreground mb-1">Bayar Piutang dengan Saldo Customer</h3>
            <p class="text-xs text-muted-foreground mb-4">
                Customer: <span class="font-semibold text-foreground">{{ $selectedCustomer->nama }}</span>
                &bull; Kode: <span class="font-mono font-semibold text-foreground">{{ $selectedCustomer->kode_customer }}</span>
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                <div class="p-3 rounded-lg bg-muted/60 border border-border">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Saldo Customer</span>
                    <span class="font-mono font-bold text-sm {{ $modalSaldo > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground' }}">
                        Rp {{ number_format($modalSaldo, 0, ',', '.') }}
                    </span>
                </div>
                <div class="p-3 rounded-lg bg-muted/60 border border-border">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Total Sisa Piutang</span>
                    <span class="font-mono font-bold text-sm text-destructive">Rp {{ number_format($selectedCustomerTotalPiutang, 0, ',', '.') }}</span>
                </div>
                <div class="p-3 rounded-lg bg-muted/60 border border-border">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Nota Belum Lunas</span>
                    <span class="font-mono font-bold text-sm text-foreground">{{ $selectedCustomerUnpaidInvoices->count() }} Nota</span>
                </div>
            </div>

            <form action="{{ route('invoices.unpaid.pay', $selectedCustomer) }}" method="POST" id="form-bayar-piutang-customer" class="space-y-4">
                @csrf

                <input type="hidden" name="metode" value="saldo">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1 block">Tanggal Pembayaran *</label>
                        <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="uk-input text-xs">
                    </div>
                    <div>
                        <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1 block">Jumlah Pembayaran via Saldo (Rp) *</label>
                        <input type="number" name="jumlah" id="pay-jumlah" min="1" step="any" max="{{ $modalMaxSaldo }}"
                               value="{{ old('jumlah', $modalMaxSaldo) }}" required
                               class="uk-input text-sm font-mono font-bold text-emerald-600 dark:text-emerald-400">
                    </div>
                </div>
                <p id="pay-helper" class="text-[10px] text-muted-foreground">
                    Menggunakan <strong class="text-foreground">Saldo Customer</strong>. Maksimal
                    <strong class="text-foreground">Rp {{ number_format($modalMaxSaldo, 0, ',', '.') }}</strong>
                    (saldo tersedia Rp {{ number_format($modalSaldo, 0, ',', '.') }}).
                </p>

                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1 block">Catatan / Nomor Referensi</label>
                    <input type="text" name="catatan" value="{{ old('catatan') }}" placeholder="Contoh: Pelunasan piutang menggunakan saldo customer"
                           class="uk-input text-xs">
                </div>

                <div class="rounded-lg border border-border overflow-hidden">
                    <div class="px-3 py-2 bg-muted/40 border-b border-border text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                        Urutan Alokasi Otomatis — Nota dengan Tanggal Paling Lama Dibayar Lebih Dulu
                    </div>
                    <div class="overflow-x-auto overflow-y-auto max-h-56">
                        <table class="uk-table uk-table-small uk-table-divider text-xs">
                            <thead>
                                <tr class="text-muted-foreground">
                                    <th class="py-2 px-3 font-medium">No. Nota</th>
                                    <th class="py-2 px-3 font-medium">Tanggal</th>
                                    <th class="py-2 px-3 font-medium text-right">Sisa Piutang</th>
                                    <th class="py-2 px-3 font-medium text-right">Dialokasikan</th>
                                    <th class="py-2 px-3 font-medium text-right">Sisa Baru</th>
                                </tr>
                            </thead>
                            <tbody id="pay-preview-tbody">
                                @foreach($selectedCustomerUnpaidInvoices as $inv)
                                    <tr data-sisa="{{ (float) $inv->sisa_piutang }}">
                                        <td class="py-2 px-3 font-mono font-bold text-primary">{{ $inv->nomor_nota }}</td>
                                        <td class="py-2 px-3 text-muted-foreground whitespace-nowrap">{{ $inv->tanggal->format('d/m/Y') }}</td>
                                        <td class="py-2 px-3 text-right font-mono">Rp {{ number_format($inv->sisa_piutang, 0, ',', '.') }}</td>
                                        <td class="pay-alloc-text py-2 px-3 text-right font-mono font-bold text-primary">-</td>
                                        <td class="pay-remain-text py-2 px-3 text-right font-mono">Rp {{ number_format($inv->sisa_piutang, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex items-start gap-2 p-3 rounded-lg bg-muted/40 border border-border text-[11px] text-muted-foreground">
                    <span class="flex-shrink-0">ℹ️</span>
                    <span>
                        Pembayaran tidak perlu memilih nota. Sistem otomatis membuat transaksi pembayaran atas nama customer,
                        memotong saldo customer, dan mengurangi sisa piutang mulai dari nota dengan tanggal paling lama (FIFO).
                    </span>
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-border">
                    <button type="button" class="uk-btn uk-btn-default uk-modal-close uk-btn-sm text-xs shadow-xs">Batal</button>
                    <button type="submit" id="pay-submit-btn" class="uk-btn uk-btn-primary uk-btn-sm text-xs shadow-sm font-semibold">Bayar Piutang dengan Saldo</button>
                </div>
            </form>
        </div>
    </div>
@endif

<!-- Modal Catat Pembayaran Piutang -->
@foreach($invoices as $inv)
    <div id="modal-payment-{{ $inv->id }}" uk-modal>
        <div class="uk-modal-dialog uk-modal-body bg-card border border-border rounded-xl max-w-md p-6 text-left">
            <button class="uk-modal-close-default" type="button" uk-close></button>

            <h3 class="text-lg font-bold tracking-tight text-foreground mb-1">Catat Pembayaran Piutang</h3>
            <p class="text-xs text-muted-foreground mb-4">
                Nota: <span class="font-mono font-bold text-foreground">{{ $inv->nomor_nota }}</span> &bull;
                Customer: <span class="font-semibold text-foreground">{{ $inv->customer->nama ?? '-' }}</span>
            </p>

            <form action="{{ route('invoices.payments.store', $inv) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1 block">Maksimal Sisa Piutang</label>
                    <div class="p-2.5 rounded-lg bg-muted font-mono font-bold text-destructive text-sm">
                        Rp {{ number_format($inv->sisa_piutang, 0, ',', '.') }}
                    </div>
                </div>

                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1 block">Tanggal Pembayaran *</label>
                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}" required
                           class="uk-input text-xs">
                </div>

                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1 block">Jumlah Pembayaran (Rp) *</label>
                    <input type="number" name="jumlah" max="{{ $inv->sisa_piutang }}" min="1" step="any" value="{{ $inv->sisa_piutang }}" required
                           class="uk-input text-xs font-mono font-bold text-emerald-500">
                </div>

                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1 block">Metode Pembayaran *</label>
                    @php $saldoCustomerNota = (float) ($inv->customer?->saldo ?? 0); @endphp
                    <select name="metode" required class="uk-select text-xs">
                        @if($saldoCustomerNota > 0)
                            <option value="saldo">Gunakan Saldo Customer (Rp {{ number_format($saldoCustomerNota, 0, ',', '.') }})</option>
                        @endif
                        <option value="transfer">Transfer Bank BCA</option>
                        <option value="tunai">Cash</option>
                    </select>
                    <span class="text-[10px] text-muted-foreground mt-1 block">Saldo customer tersedia: Rp {{ number_format($saldoCustomerNota, 0, ',', '.') }}</span>
                </div>

                <div>
                    <label class="uk-form-label text-xs font-semibold text-foreground uppercase tracking-wider mb-1 block">Keterangan / Nomor Referensi Transfer</label>
                    <input type="text" name="catatan" placeholder="Contoh: Bukti transfer BCA ref#889102"
                           class="uk-input text-xs">
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-border">
                    <button type="button" class="uk-btn uk-btn-default uk-modal-close uk-btn-sm text-xs shadow-xs">
                        Batal
                    </button>
                    <button type="submit" class="uk-btn uk-btn-primary uk-btn-sm text-xs shadow-sm">
                        Simpan Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('form-bayar-piutang-customer');
        if (!form) return;

        const saldo = {{ (float) ($selectedCustomer->saldo ?? 0) }};
        const totalPiutang = {{ (float) ($selectedCustomerTotalPiutang ?? 0) }};
        const jumlahInput = document.getElementById('pay-jumlah');
        const submitBtn = document.getElementById('pay-submit-btn');
        const rows = Array.from(document.querySelectorAll('#pay-preview-tbody tr'));

        const formatRp = (num) => 'Rp ' + Math.round(num || 0).toLocaleString('id-ID');

        function renderPreview() {
            let remaining = parseFloat(jumlahInput.value) || 0;

            rows.forEach(function (row) {
                const sisa = parseFloat(row.dataset.sisa) || 0;
                const alloc = remaining > 0 ? Math.min(remaining, sisa) : 0;
                remaining = Math.max(0, remaining - alloc);
                const remain = Math.max(0, sisa - alloc);

                row.querySelector('.pay-alloc-text').textContent = alloc > 0 ? formatRp(alloc) : '-';
                row.querySelector('.pay-remain-text').textContent = formatRp(remain);
                row.classList.toggle('bg-primary/5', alloc > 0);
            });
        }

        // Pembayaran via saldo hanya boleh jika saldo customer > 0
        const canPay = saldo > 0 && totalPiutang > 0;
        if (submitBtn) {
            submitBtn.disabled = !canPay;
            submitBtn.classList.toggle('opacity-50', !canPay);
            submitBtn.classList.toggle('cursor-not-allowed', !canPay);
        }

        form.addEventListener('submit', function (e) {
            const amount = parseFloat(jumlahInput.value) || 0;

            if (saldo <= 0) {
                e.preventDefault();
                alert('Saldo customer Rp 0. Pembayaran via saldo tidak dapat dilakukan.');
                return;
            }
            if (amount <= 0) {
                e.preventDefault();
                alert('Jumlah pembayaran harus lebih dari 0.');
                return;
            }
            if (amount > saldo) {
                e.preventDefault();
                alert('Jumlah pembayaran melebihi saldo customer (' + formatRp(saldo) + ').');
                return;
            }
            if (amount > totalPiutang) {
                e.preventDefault();
                alert('Jumlah pembayaran melebihi total sisa piutang (' + formatRp(totalPiutang) + ').');
                return;
            }
        });

        jumlahInput.addEventListener('input', renderPreview);

        renderPreview();
    });
</script>
@endpush
