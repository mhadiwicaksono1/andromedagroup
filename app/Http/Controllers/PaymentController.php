<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerSaldoHistory;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $customerId = $request->input('customer_id');
        $metode = $request->input('metode');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = Payment::with(['customer', 'user', 'allocations.invoice'])
            ->latest('tanggal')
            ->latest('id');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_pembayaran', 'like', "%{$search}%")
                  ->orWhere('catatan', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('nama', 'like', "%{$search}%")
                         ->orWhere('kode_customer', 'like', "%{$search}%");
                  });
            });
        }

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        if ($metode) {
            $query->where('metode', $metode);
        }

        if ($startDate) {
            $query->whereDate('tanggal', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        $payments = $query->paginate(15)->withQueryString();
        $customers = Customer::where('status', 'active')->orderBy('nama')->get();

        // Summary stats (pembayaran menggunakan saldo bukan penerimaan kas baru)
        $totalBulanIni = Payment::where('metode', '!=', 'saldo')
            ->whereYear('tanggal', now()->year)
            ->whereMonth('tanggal', now()->month)
            ->sum('jumlah');

        $totalSemua = Payment::where('metode', '!=', 'saldo')->sum('jumlah');

        return view('payments.index', compact(
            'payments',
            'customers',
            'search',
            'customerId',
            'metode',
            'startDate',
            'endDate',
            'totalBulanIni',
            'totalSemua'
        ));
    }

    public function create(Request $request)
    {
        $selectedCustomerId = $request->input('customer_id');
        $selectedInvoiceId = $request->input('invoice_id');
        $initialAmount = null;

        if ($selectedInvoiceId) {
            $invoice = Invoice::find($selectedInvoiceId);
            if ($invoice) {
                $initialAmount = $invoice->sisa_piutang > 0 ? (float) $invoice->sisa_piutang : null;
                if (!$selectedCustomerId) {
                    $selectedCustomerId = $invoice->customer_id;
                }
            }
        }

        $customers = Customer::where('status', 'active')->orderBy('nama')->get();
        $nextNumber = Payment::generateNumber();
        $today = now()->format('Y-m-d');

        return view('payments.create', compact('customers', 'selectedCustomerId', 'nextNumber', 'today', 'initialAmount'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'tanggal' => 'required|date',
            'jumlah' => 'required|numeric|min:1',
            'metode' => 'required|string|in:transfer,tunai,cash,giro,qris,saldo',
            'catatan' => 'nullable|string|max:500',
            'redirect_to' => 'nullable|string|in:invoices.unpaid',
        ]);

        if ($validated['metode'] === 'cash') {
            $validated['metode'] = 'tunai';
        }

        $customer = Customer::findOrFail($validated['customer_id']);
        $redirectTo = $validated['redirect_to'] ?? null;

        $result = $this->processCustomerPayment($customer, [
            'tanggal' => $validated['tanggal'],
            'jumlah' => (float) $validated['jumlah'],
            'metode' => $validated['metode'],
            'catatan' => $validated['catatan'] ?? null,
        ]);

        if (isset($result['error'])) {
            return redirect()->back()->withInput()->with('error', $result['error']);
        }

        $payment = $result['payment'];
        $message = $this->buildPaymentSuccessMessage($payment, $customer, $result);

        if ($redirectTo === 'invoices.unpaid') {
            return redirect()->route('invoices.unpaid', ['customer_id' => $customer->id])
                ->with('success', $message);
        }

        return redirect()->route('payments.show', $payment)
            ->with('success', $message);
    }

    /**
     * Bayar piutang customer dari halaman Nota Belum Terbayar (tanpa memilih nota).
     * Sistem otomatis mengalokasikan pembayaran ke nota belum lunas dengan tanggal paling lama (FIFO).
     * Jika metode = saldo, saldo customer dipotong dan langsung dialokasikan ke nota tertua.
     */
    public function storeForCustomer(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'jumlah' => 'required|numeric|min:1',
            'metode' => 'nullable|string|in:saldo',
            'catatan' => 'nullable|string|max:500',
        ]);

        // Endpoint ini khusus pembayaran piutang menggunakan saldo customer.
        $result = $this->processCustomerPayment($customer, [
            'tanggal' => $validated['tanggal'],
            'jumlah' => (float) $validated['jumlah'],
            'metode' => 'saldo',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        if (isset($result['error'])) {
            return redirect()->back()->withInput()->with('error', $result['error']);
        }

        $message = $this->buildPaymentSuccessMessage($result['payment'], $customer, $result);

        return redirect()->route('invoices.unpaid', ['customer_id' => $customer->id])
            ->with('success', $message);
    }

    /**
     * Proses pembayaran tingkat customer (FIFO ke nota tertua).
     * - Metode selain "saldo": dicatat sebagai penerimaan kas; kelebihan bayar otomatis menjadi saldo customer.
     * - Metode "saldo": memotong saldo customer lalu dialokasikan ke nota belum lunas tanggal paling lama.
     */
    protected function processCustomerPayment(Customer $customer, array $data): array
    {
        return DB::transaction(function () use ($customer, $data) {
            $lockedCustomer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $metode = $data['metode'];
            $jumlah = round((float) $data['jumlah'], 2);
            $tanggal = $data['tanggal'];
            $catatan = $data['catatan'] ?? null;

            $totalOutstanding = (float) Invoice::where('customer_id', $lockedCustomer->id)
                ->whereNotIn('status_pembayaran', ['lunas', 'dibatalkan'])
                ->where('sisa_piutang', '>', 0)
                ->sum('sisa_piutang');

            if ($metode === 'saldo') {
                $saldo = (float) $lockedCustomer->saldo;

                if ($saldo <= 0) {
                    return ['error' => 'Saldo customer tidak tersedia atau Rp 0. Gunakan metode pembayaran lain.'];
                }

                if ($jumlah > $saldo + 0.0001) {
                    return ['error' => 'Jumlah pembayaran melebihi saldo customer (Saldo tersedia: Rp ' . number_format($saldo, 0, ',', '.') . ').'];
                }

                if ($totalOutstanding <= 0) {
                    return ['error' => 'Customer tidak memiliki piutang belum lunas untuk dibayar menggunakan saldo.'];
                }

                if ($jumlah > $totalOutstanding + 0.0001) {
                    return ['error' => 'Jumlah pembayaran melebihi total sisa piutang (Sisa piutang: Rp ' . number_format($totalOutstanding, 0, ',', '.') . ').'];
                }

                $payment = Payment::create([
                    'nomor_pembayaran' => Payment::generateNumber(),
                    'tanggal' => $tanggal,
                    'customer_id' => $lockedCustomer->id,
                    'invoice_id' => null,
                    'jumlah' => $jumlah,
                    'metode' => 'saldo',
                    'catatan' => $catatan ?: 'Pembayaran piutang menggunakan saldo customer',
                    'user_id' => auth()->id(),
                ]);

                $lockedCustomer->debitSaldo($jumlah, [
                    'tanggal' => $tanggal,
                    'sumber' => 'pembayaran_piutang',
                    'referensi' => $payment->nomor_pembayaran,
                    'keterangan' => 'Pembayaran piutang via saldo' . ($catatan ? ' — ' . $catatan : ''),
                    'payment_id' => $payment->id,
                    'user_id' => auth()->id(),
                ]);

                $allocated = $this->allocatePaymentFifo($payment, $lockedCustomer, $jumlah);

                return [
                    'payment' => $payment,
                    'allocated' => $allocated,
                    'saldo_used' => $jumlah,
                    'saldo_added' => 0.0,
                ];
            }

            // Pembayaran kas / transfer / tunai / giro / qris
            $payment = Payment::create([
                'nomor_pembayaran' => Payment::generateNumber(),
                'tanggal' => $tanggal,
                'customer_id' => $lockedCustomer->id,
                'invoice_id' => null, // Pembayaran tingkat customer
                'jumlah' => $jumlah,
                'metode' => $metode,
                'catatan' => $catatan,
                'user_id' => auth()->id(),
            ]);

            // Auto-alokasi FIFO ke nota-nota yang belum lunas (tanggal paling lama lebih dulu)
            $allocated = $this->allocatePaymentFifo($payment, $lockedCustomer, $jumlah);
            $excess = round($jumlah - $allocated, 2);

            // Kelebihan pembayaran / pembayaran tanpa nota -> menjadi saldo customer
            if ($excess > 0) {
                $lockedCustomer->creditSaldo($excess, [
                    'tanggal' => $tanggal,
                    'sumber' => 'kelebihan_pembayaran',
                    'referensi' => $payment->nomor_pembayaran,
                    'keterangan' => $allocated > 0
                        ? 'Kelebihan pembayaran ' . $payment->nomor_pembayaran . ' setelah alokasi piutang'
                        : 'Deposit / saldo dari pembayaran ' . $payment->nomor_pembayaran,
                    'payment_id' => $payment->id,
                    'user_id' => auth()->id(),
                ]);
            }

            return [
                'payment' => $payment,
                'allocated' => $allocated,
                'saldo_used' => 0.0,
                'saldo_added' => $excess,
            ];
        });
    }

    /**
     * Alokasikan nominal pembayaran ke nota belum lunas milik customer,
     * diurutkan dari tanggal nota paling lama (FIFO). Mengembalikan total teralokasi.
     */
    protected function allocatePaymentFifo(Payment $payment, Customer $customer, float $amount): float
    {
        $unpaidInvoices = Invoice::where('customer_id', $customer->id)
            ->whereNotIn('status_pembayaran', ['lunas', 'dibatalkan'])
            ->where('sisa_piutang', '>', 0)
            ->orderBy('tanggal', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        $remaining = round($amount, 2);
        $totalAllocated = 0.0;

        foreach ($unpaidInvoices as $inv) {
            if ($remaining <= 0) {
                break;
            }

            $needed = (float) $inv->sisa_piutang;
            if ($needed <= 0) {
                continue;
            }

            $allocated = round(min($remaining, $needed), 2);

            $newSisa = max(0, round($needed - $allocated, 2));
            $inv->jumlah_dibayar = round((float) $inv->jumlah_dibayar + $allocated, 2);
            $inv->sisa_piutang = $newSisa;
            $inv->status_pembayaran = ($newSisa <= 0) ? 'lunas' : 'sebagian';
            $inv->save();

            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'invoice_id' => $inv->id,
                'jumlah_alokasi' => $allocated,
            ]);

            $remaining = round($remaining - $allocated, 2);
            $totalAllocated = round($totalAllocated + $allocated, 2);
        }

        return $totalAllocated;
    }

    protected function buildPaymentSuccessMessage(Payment $payment, Customer $customer, array $result): string
    {
        $message = 'Pembayaran sebesar Rp ' . number_format((float) $payment->jumlah, 0, ',', '.')
            . ' untuk customer ' . $customer->nama . ' berhasil dicatat';

        if (($result['allocated'] ?? 0) > 0) {
            $message .= ' dan dialokasikan otomatis ke nota tertua (Rp ' . number_format((float) $result['allocated'], 0, ',', '.') . ')';
        }

        if (($result['saldo_used'] ?? 0) > 0) {
            $message .= ' menggunakan saldo customer';
        }

        if (($result['saldo_added'] ?? 0) > 0) {
            $message .= '; kelebihan Rp ' . number_format((float) $result['saldo_added'], 0, ',', '.') . ' menjadi saldo customer';
        }

        return $message . '!';
    }

    public function show(Payment $payment)
    {
        $payment->load(['customer', 'user', 'allocations.invoice']);
        return view('payments.show', compact('payment'));
    }

    public function print(Payment $payment)
    {
        $payment->load(['customer', 'user', 'allocations.invoice']);
        return view('payments.print', compact('payment'));
    }

    public function destroy(Payment $payment)
    {
        $nomor = $payment->nomor_pembayaran;
        $paymentId = $payment->id;
        $customerId = $payment->customer_id;
        $isSaldoPayment = $payment->metode === 'saldo';
        $paymentAmount = (float) $payment->jumlah;
        $error = null;

        DB::transaction(function () use ($payment, $paymentId, $customerId, $isSaldoPayment, $paymentAmount, &$error) {
            $customer = Customer::whereKey($customerId)->lockForUpdate()->first();

            // Jika pembayaran non-saldo sebelumnya menghasilkan kelebihan yang menjadi saldo,
            // pastikan saldo tersebut masih cukup sebelum membatalkan pembayaran.
            $excessFromPayment = 0.0;
            if (!$isSaldoPayment) {
                $excessFromPayment = (float) CustomerSaldoHistory::where('payment_id', $paymentId)
                    ->where('tipe', 'masuk')
                    ->where('sumber', 'kelebihan_pembayaran')
                    ->sum('jumlah');
            }

            if ($excessFromPayment > 0 && (!$customer || (float) $customer->saldo + 0.0001 < $excessFromPayment)) {
                $error = 'Pembayaran tidak dapat dibatalkan karena saldo hasil kelebihan pembayaran ini sudah digunakan.';
                return;
            }

            // Rollback alokasi ke tiap nota
            foreach ($payment->allocations as $alloc) {
                $invoice = $alloc->invoice;
                if ($invoice) {
                    $invoice->jumlah_dibayar = max(0, (float) $invoice->jumlah_dibayar - (float) $alloc->jumlah_alokasi);
                    $invoice->sisa_piutang = (float) $invoice->sisa_piutang + (float) $alloc->jumlah_alokasi;
                    $invoice->status_pembayaran = ((float) $invoice->jumlah_dibayar <= 0) ? 'belum_lunas' : 'sebagian';
                    $invoice->save();
                }
                $alloc->delete();
            }

            if ($customer) {
                if ($isSaldoPayment && $paymentAmount > 0) {
                    // Kembalikan saldo yang sempat dipakai untuk pembayaran ini
                    $customer->creditSaldo($paymentAmount, [
                        'tanggal' => now()->toDateString(),
                        'sumber' => 'pembatalan_pembayaran_saldo',
                        'referensi' => $payment->nomor_pembayaran,
                        'keterangan' => 'Pengembalian saldo karena pembatalan pembayaran ' . $payment->nomor_pembayaran,
                        'payment_id' => $payment->id,
                        'user_id' => auth()->id(),
                    ]);
                } elseif ($excessFromPayment > 0) {
                    // Tarik kembali kelebihan pembayaran yang sebelumnya menjadi saldo
                    $customer->debitSaldo($excessFromPayment, [
                        'tanggal' => now()->toDateString(),
                        'sumber' => 'pembatalan_kelebihan_pembayaran',
                        'referensi' => $payment->nomor_pembayaran,
                        'keterangan' => 'Penarikan saldo akibat pembatalan pembayaran ' . $payment->nomor_pembayaran,
                        'payment_id' => $payment->id,
                        'user_id' => auth()->id(),
                    ]);
                }
            }

            $payment->delete();
        });

        if ($error) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->route('payments.index')
            ->with('success', "Pembayaran {$nomor} berhasil dibatalkan (Soft Delete) dan alokasi piutang nota telah dipulihkan.");
    }

    public function storeForInvoice(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'jumlah' => 'required|numeric|min:1',
            'metode' => 'required|string|in:transfer,tunai,cash,giro,qris,saldo',
            'catatan' => 'nullable|string|max:500',
        ]);

        if ($validated['metode'] === 'cash') {
            $validated['metode'] = 'tunai';
        }

        if ($invoice->sisa_piutang <= 0) {
            return redirect()->back()->with('error', 'Nota ini sudah lunas.');
        }

        if ($validated['jumlah'] > $invoice->sisa_piutang) {
            return redirect()->back()->with('error', 'Jumlah pembayaran melebihi sisa piutang (Maks: Rp ' . number_format($invoice->sisa_piutang, 0, ',', '.') . ').');
        }

        $isSaldo = $validated['metode'] === 'saldo';

        if ($isSaldo) {
            $saldoCustomer = (float) (Customer::find($invoice->customer_id)?->saldo ?? 0);
            if ($saldoCustomer + 0.0001 < (float) $validated['jumlah']) {
                return redirect()->back()->with('error', 'Saldo customer tidak mencukupi (Saldo tersedia: Rp ' . number_format($saldoCustomer, 0, ',', '.') . ').');
            }
        }

        DB::transaction(function () use ($validated, $invoice, $isSaldo) {
            $lockedCustomer = null;

            if ($isSaldo) {
                $lockedCustomer = Customer::whereKey($invoice->customer_id)->lockForUpdate()->first();
                $saldoTersedia = (float) ($lockedCustomer?->saldo ?? 0);

                if (!$lockedCustomer || $saldoTersedia + 0.0001 < (float) $validated['jumlah']) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Saldo customer tidak mencukupi (Saldo tersedia: Rp ' . number_format($saldoTersedia, 0, ',', '.') . ').',
                    ]);
                }
            }

            $payment = Payment::create([
                'nomor_pembayaran' => Payment::generateNumber(),
                'tanggal' => $validated['tanggal'],
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'jumlah' => $validated['jumlah'],
                'metode' => $validated['metode'],
                'catatan' => $validated['catatan'] ?? null,
                'user_id' => auth()->id(),
            ]);

            if ($isSaldo && $lockedCustomer) {
                $lockedCustomer->debitSaldo((float) $validated['jumlah'], [
                    'tanggal' => $validated['tanggal'],
                    'sumber' => 'pembayaran_piutang',
                    'referensi' => $payment->nomor_pembayaran,
                    'keterangan' => 'Pembayaran nota ' . $invoice->nomor_nota . ' via saldo customer' . (!empty($validated['catatan']) ? ' — ' . $validated['catatan'] : ''),
                    'payment_id' => $payment->id,
                    'user_id' => auth()->id(),
                ]);
            }

            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'invoice_id' => $invoice->id,
                'jumlah_alokasi' => $validated['jumlah'],
            ]);

            $totalDibayarBaru = (float) $invoice->jumlah_dibayar + (float) $validated['jumlah'];
            $sisaPiutangBaru = max(0, (float) $invoice->total_nota - $totalDibayarBaru);
            $statusPembayaran = ($sisaPiutangBaru <= 0) ? 'lunas' : 'sebagian';

            $invoice->update([
                'jumlah_dibayar' => $totalDibayarBaru,
                'sisa_piutang' => $sisaPiutangBaru,
                'status_pembayaran' => $statusPembayaran,
            ]);
        });

        $message = $isSaldo
            ? 'Pembayaran sebesar Rp ' . number_format($validated['jumlah'], 0, ',', '.') . ' via saldo customer untuk nota ' . $invoice->nomor_nota . ' berhasil dicatat!'
            : 'Pembayaran sebesar Rp ' . number_format($validated['jumlah'], 0, ',', '.') . ' untuk nota ' . $invoice->nomor_nota . ' berhasil dicatat!';

        return redirect()->back(fallback: route('invoices.show', $invoice))
            ->with('success', $message);
    }
}
