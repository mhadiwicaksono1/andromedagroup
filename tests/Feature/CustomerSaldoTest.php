<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerSaldoHistory;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSaldoTest extends TestCase
{
    use RefreshDatabase;

    private function makeCustomer(array $attributes = []): Customer
    {
        return Customer::create(array_merge([
            'kode_customer' => 'CUST-SALDO-' . uniqid(),
            'nama' => 'Customer Saldo Test',
            'status' => 'active',
        ], $attributes));
    }

    private function makeInvoice(Customer $customer, User $user, array $attributes = []): Invoice
    {
        return Invoice::create(array_merge([
            'nomor_nota' => 'INV-SALDO-' . uniqid(),
            'tipe_nota' => 'pecahan',
            'tanggal' => now()->toDateString(),
            'customer_id' => $customer->id,
            'subtotal_lembar_kerja' => 100000,
            'biaya_adm' => 0,
            'penyesuaian_biaya' => 0,
            'total_nota' => 100000,
            'total_tagihan_kumulatif' => 100000,
            'jumlah_dibayar' => 0,
            'sisa_piutang' => 100000,
            'status_pembayaran' => 'belum_lunas',
            'user_id' => $user->id,
        ], $attributes));
    }

    public function test_customer_menu_shows_saldo_column_and_history_submenu(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer([
            'nama' => 'PT Saldo Sejahtera',
            'saldo' => 150000,
        ]);

        $index = $this->actingAs($admin)->get(route('customers.index'));
        $index->assertStatus(200);
        $index->assertSee('Saldo');
        $index->assertSee('Rp 150.000');
        $index->assertSee(route('customers.history'));

        $history = $this->actingAs($admin)->get(route('customers.history'));
        $history->assertStatus(200);
        $history->assertSee('History Saldo Customer');

        $show = $this->actingAs($admin)->get(route('customers.show', $customer));
        $show->assertStatus(200);
        $show->assertSee('Saldo Customer');
        $show->assertSee('Rp 150.000');
        $show->assertSee(route('customers.history', ['customer_id' => $customer->id]));
    }

    public function test_customer_payment_excess_is_credited_to_saldo_and_recorded_in_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer(['nama' => 'Customer Overpay']);
        $invoice = $this->makeInvoice($customer, $admin, [
            'total_nota' => 500000,
            'sisa_piutang' => 500000,
            'total_tagihan_kumulatif' => 500000,
        ]);

        $response = $this->actingAs($admin)->post(route('payments.store'), [
            'customer_id' => $customer->id,
            'tanggal' => now()->toDateString(),
            'jumlah' => 700000,
            'metode' => 'transfer',
            'catatan' => 'Transfer lebih bayar',
        ]);
        $response->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(500000, (float) $invoice->jumlah_dibayar);
        $this->assertEquals(0, (float) $invoice->sisa_piutang);
        $this->assertEquals('lunas', $invoice->status_pembayaran);

        $payment = Payment::where('customer_id', $customer->id)->firstOrFail();
        $this->assertEquals(700000, (float) $payment->jumlah);
        $this->assertEquals(500000, (float) PaymentAllocation::where('payment_id', $payment->id)->sum('jumlah_alokasi'));

        $customer->refresh();
        $this->assertEquals(200000, (float) $customer->saldo);

        $history = CustomerSaldoHistory::where('customer_id', $customer->id)->firstOrFail();
        $this->assertEquals('masuk', $history->tipe);
        $this->assertEquals(200000, (float) $history->jumlah);
        $this->assertEquals(0, (float) $history->saldo_awal);
        $this->assertEquals(200000, (float) $history->saldo_akhir);
        $this->assertEquals('kelebihan_pembayaran', $history->sumber);
        $this->assertEquals($payment->id, $history->payment_id);

        $historyPage = $this->actingAs($admin)->get(route('customers.history', ['customer_id' => $customer->id]));
        $historyPage->assertStatus(200);
        $historyPage->assertSee('Kelebihan pembayaran');
        $historyPage->assertSee('Rp 200.000');
    }

    public function test_unpaid_page_shows_bayar_piutang_button_and_saldo_modal_for_selected_customer(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer([
            'nama' => 'Customer Modal Saldo',
            'saldo' => 100000,
        ]);
        $this->makeInvoice($customer, $admin, [
            'tanggal' => now()->subDays(5)->toDateString(),
            'total_nota' => 200000,
            'sisa_piutang' => 200000,
            'total_tagihan_kumulatif' => 200000,
        ]);

        $response = $this->actingAs($admin)->get(route('invoices.unpaid', ['customer_id' => $customer->id]));
        $response->assertStatus(200);
        $response->assertSee('Bayar Piutang');
        $response->assertSee('modal-bayar-piutang-customer', false);
        $response->assertSee(route('invoices.unpaid.pay', $customer));
        $response->assertSee('Bayar Piutang dengan Saldo');
        $response->assertSee('Saldo Customer');
    }

    public function test_pay_receivables_using_saldo_reduces_oldest_invoices_first(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer([
            'nama' => 'Customer Saldo FIFO',
            'saldo' => 300000,
        ]);

        $oldInvoice = $this->makeInvoice($customer, $admin, [
            'nomor_nota' => 'INV-OLD-FIFO',
            'tanggal' => now()->subDays(10)->toDateString(),
            'total_nota' => 200000,
            'sisa_piutang' => 200000,
            'total_tagihan_kumulatif' => 200000,
        ]);
        $newInvoice = $this->makeInvoice($customer, $admin, [
            'nomor_nota' => 'INV-NEW-FIFO',
            'tanggal' => now()->subDays(2)->toDateString(),
            'total_nota' => 250000,
            'sisa_piutang' => 250000,
            'total_tagihan_kumulatif' => 250000,
        ]);

        $response = $this->actingAs($admin)->post(route('invoices.unpaid.pay', $customer), [
            'tanggal' => now()->toDateString(),
            'jumlah' => 300000,
            'metode' => 'saldo',
            'catatan' => 'Bayar via saldo',
        ]);

        $response->assertRedirect(route('invoices.unpaid', ['customer_id' => $customer->id]));
        $response->assertSessionHas('success');

        // Nota tertua lunas lebih dulu, sisanya ke nota yang lebih baru
        $oldInvoice->refresh();
        $newInvoice->refresh();
        $customer->refresh();

        $this->assertEquals('lunas', $oldInvoice->status_pembayaran);
        $this->assertEquals(0, (float) $oldInvoice->sisa_piutang);
        $this->assertEquals(200000, (float) $oldInvoice->jumlah_dibayar);

        $this->assertEquals('sebagian', $newInvoice->status_pembayaran);
        $this->assertEquals(150000, (float) $newInvoice->sisa_piutang);
        $this->assertEquals(100000, (float) $newInvoice->jumlah_dibayar);

        $this->assertEquals(0, (float) $customer->saldo);

        $payment = Payment::where('customer_id', $customer->id)->where('metode', 'saldo')->firstOrFail();
        $this->assertEquals(300000, (float) $payment->jumlah);
        $this->assertNull($payment->invoice_id);

        $this->assertDatabaseHas('payment_allocations', [
            'payment_id' => $payment->id,
            'invoice_id' => $oldInvoice->id,
            'jumlah_alokasi' => 200000,
        ]);
        $this->assertDatabaseHas('payment_allocations', [
            'payment_id' => $payment->id,
            'invoice_id' => $newInvoice->id,
            'jumlah_alokasi' => 100000,
        ]);

        $history = CustomerSaldoHistory::where('customer_id', $customer->id)->where('tipe', 'keluar')->firstOrFail();
        $this->assertEquals(300000, (float) $history->jumlah);
        $this->assertEquals(300000, (float) $history->saldo_awal);
        $this->assertEquals(0, (float) $history->saldo_akhir);
        $this->assertEquals('pembayaran_piutang', $history->sumber);
        $this->assertEquals($payment->id, $history->payment_id);
    }

    public function test_pay_receivables_with_transfer_allocates_fifo_and_credits_excess_to_saldo(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer(['nama' => 'Customer Transfer FIFO']);

        $oldInvoice = $this->makeInvoice($customer, $admin, [
            'tanggal' => now()->subDays(7)->toDateString(),
            'total_nota' => 200000,
            'sisa_piutang' => 200000,
            'total_tagihan_kumulatif' => 200000,
        ]);
        $newInvoice = $this->makeInvoice($customer, $admin, [
            'tanggal' => now()->subDays(1)->toDateString(),
            'total_nota' => 100000,
            'sisa_piutang' => 100000,
            'total_tagihan_kumulatif' => 100000,
        ]);

        $response = $this->actingAs($admin)->post(route('payments.store'), [
            'customer_id' => $customer->id,
            'tanggal' => now()->toDateString(),
            'jumlah' => 350000,
            'metode' => 'transfer',
            'catatan' => 'Transfer 350rb',
            'redirect_to' => 'invoices.unpaid',
        ]);

        $response->assertRedirect(route('invoices.unpaid', ['customer_id' => $customer->id]));

        $this->assertEquals('lunas', $oldInvoice->fresh()->status_pembayaran);
        $this->assertEquals('lunas', $newInvoice->fresh()->status_pembayaran);
        $this->assertEquals(0, (float) $oldInvoice->fresh()->sisa_piutang);
        $this->assertEquals(0, (float) $newInvoice->fresh()->sisa_piutang);

        $customer->refresh();
        $this->assertEquals(50000, (float) $customer->saldo);

        $payment = Payment::where('customer_id', $customer->id)->firstOrFail();
        $this->assertEquals(350000, (float) $payment->jumlah);
        $this->assertEquals('transfer', $payment->metode);
        $this->assertEquals(300000, (float) PaymentAllocation::where('payment_id', $payment->id)->sum('jumlah_alokasi'));

        $history = CustomerSaldoHistory::where('customer_id', $customer->id)->where('tipe', 'masuk')->firstOrFail();
        $this->assertEquals(50000, (float) $history->jumlah);
        $this->assertEquals('kelebihan_pembayaran', $history->sumber);
    }

    public function test_pay_with_saldo_validates_saldo_and_requires_permission(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer(['saldo' => 50000]);
        $invoice = $this->makeInvoice($customer, $admin, [
            'total_nota' => 200000,
            'sisa_piutang' => 200000,
            'total_tagihan_kumulatif' => 200000,
        ]);

        // Melebihi saldo -> ditolak
        $tooMuch = $this->actingAs($admin)
            ->from(route('invoices.unpaid', ['customer_id' => $customer->id]))
            ->post(route('invoices.unpaid.pay', $customer), [
                'tanggal' => now()->toDateString(),
                'jumlah' => 100000,
                'metode' => 'saldo',
            ]);
        $tooMuch->assertRedirect(route('invoices.unpaid', ['customer_id' => $customer->id]));
        $tooMuch->assertSessionHas('error');

        $this->assertSame(0, Payment::where('customer_id', $customer->id)->count());
        $this->assertEquals(50000, (float) $customer->fresh()->saldo);
        $this->assertEquals(200000, (float) $invoice->fresh()->sisa_piutang);

        // User tanpa izin (operasional) -> 403
        $operasional = User::factory()->create(['role' => 'operasional', 'status' => 'active']);
        $denied = $this->actingAs($operasional)->post(route('invoices.unpaid.pay', $customer), [
            'tanggal' => now()->toDateString(),
            'jumlah' => 50000,
            'metode' => 'saldo',
        ]);
        $denied->assertStatus(403);
        $this->assertSame(0, Payment::where('customer_id', $customer->id)->count());
    }

    public function test_deleting_saldo_payment_restores_saldo_and_invoice_receivables(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer(['saldo' => 300000]);

        $oldInvoice = $this->makeInvoice($customer, $admin, [
            'tanggal' => now()->subDays(10)->toDateString(),
            'total_nota' => 200000,
            'sisa_piutang' => 200000,
            'total_tagihan_kumulatif' => 200000,
        ]);
        $newInvoice = $this->makeInvoice($customer, $admin, [
            'tanggal' => now()->subDays(2)->toDateString(),
            'total_nota' => 250000,
            'sisa_piutang' => 250000,
            'total_tagihan_kumulatif' => 250000,
        ]);

        $this->actingAs($admin)->post(route('invoices.unpaid.pay', $customer), [
            'tanggal' => now()->toDateString(),
            'jumlah' => 300000,
            'metode' => 'saldo',
        ])->assertRedirect();

        $payment = Payment::where('customer_id', $customer->id)->where('metode', 'saldo')->firstOrFail();

        $delete = $this->actingAs($admin)->delete(route('payments.destroy', $payment));
        $delete->assertRedirect(route('payments.index'));

        $this->assertSoftDeleted('payments', ['id' => $payment->id]);
        $this->assertEquals(300000, (float) $customer->fresh()->saldo);

        $oldInvoice->refresh();
        $newInvoice->refresh();
        $this->assertEquals('belum_lunas', $oldInvoice->status_pembayaran);
        $this->assertEquals(200000, (float) $oldInvoice->sisa_piutang);
        $this->assertEquals(0, (float) $oldInvoice->jumlah_dibayar);
        $this->assertEquals('belum_lunas', $newInvoice->status_pembayaran);
        $this->assertEquals(250000, (float) $newInvoice->sisa_piutang);
        $this->assertEquals(0, (float) $newInvoice->jumlah_dibayar);

        $this->assertDatabaseHas('customer_saldo_histories', [
            'customer_id' => $customer->id,
            'tipe' => 'masuk',
            'sumber' => 'pembatalan_pembayaran_saldo',
        ]);
    }

    public function test_pay_with_zero_saldo_is_blocked_in_ui_and_backend(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer(['saldo' => 0]);
        $invoice = $this->makeInvoice($customer, $admin, [
            'total_nota' => 200000,
            'sisa_piutang' => 200000,
            'total_tagihan_kumulatif' => 200000,
        ]);

        // UI: tombol Bayar Piutang nonaktif & modal tidak dirender saat saldo 0
        $page = $this->actingAs($admin)->get(route('invoices.unpaid', ['customer_id' => $customer->id]));
        $page->assertStatus(200);
        $page->assertSee('Saldo customer Rp 0');
        $page->assertSee('tidak dapat melakukan pembayaran via saldo', false);
        $page->assertSee('disabled', false);
        $page->assertDontSee('id="modal-bayar-piutang-customer"', false);

        // Backend: tetap menolak pembayaran via saldo saat saldo 0
        $response = $this->actingAs($admin)
            ->from(route('invoices.unpaid', ['customer_id' => $customer->id]))
            ->post(route('invoices.unpaid.pay', $customer), [
                'tanggal' => now()->toDateString(),
                'jumlah' => 200000,
                'metode' => 'saldo',
            ]);
        $response->assertRedirect(route('invoices.unpaid', ['customer_id' => $customer->id]));
        $response->assertSessionHas('error');

        $this->assertSame(0, Payment::where('customer_id', $customer->id)->count());
        $this->assertEquals(0, (float) $customer->fresh()->saldo);
        $this->assertEquals(200000, (float) $invoice->fresh()->sisa_piutang);
        $this->assertEquals('belum_lunas', $invoice->fresh()->status_pembayaran);

        // Metode selain saldo pada endpoint bayar-piutang-via-saldo juga ditolak
        $transfer = $this->actingAs($admin)
            ->from(route('invoices.unpaid', ['customer_id' => $customer->id]))
            ->post(route('invoices.unpaid.pay', $customer), [
                'tanggal' => now()->toDateString(),
                'jumlah' => 200000,
                'metode' => 'transfer',
            ]);
        $transfer->assertSessionHasErrors('metode');
        $this->assertSame(0, Payment::where('customer_id', $customer->id)->count());
    }

    public function test_manual_saldo_topup_can_be_added_from_customer_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer([
            'nama' => 'Customer Topup Manual',
            'saldo' => 0,
        ]);

        $show = $this->actingAs($admin)->get(route('customers.show', $customer));
        $show->assertStatus(200);
        $show->assertSee('Tambah Saldo');
        $show->assertSee(route('customers.saldo.add', $customer));

        $first = $this->actingAs($admin)->post(route('customers.saldo.add', $customer), [
            'tanggal' => now()->toDateString(),
            'jumlah' => 250000,
            'keterangan' => 'Deposit setoran awal',
        ]);
        $first->assertRedirect();
        $first->assertSessionHas('success');

        $this->assertEquals(250000, (float) $customer->fresh()->saldo);
        $this->assertDatabaseHas('customer_saldo_histories', [
            'customer_id' => $customer->id,
            'tipe' => 'masuk',
            'jumlah' => 250000,
            'saldo_awal' => 0,
            'saldo_akhir' => 250000,
            'sumber' => 'topup_manual',
            'keterangan' => 'Deposit setoran awal',
        ]);

        // Tambah lagi -> saldo bertumpuk dan saldo awal/akhir tercatat benar
        $second = $this->actingAs($admin)->post(route('customers.saldo.add', $customer), [
            'tanggal' => now()->toDateString(),
            'jumlah' => 50000,
            'keterangan' => 'Tambahan deposit',
        ]);
        $second->assertRedirect();

        $this->assertEquals(300000, (float) $customer->fresh()->saldo);
        $this->assertDatabaseHas('customer_saldo_histories', [
            'customer_id' => $customer->id,
            'tipe' => 'masuk',
            'jumlah' => 50000,
            'saldo_awal' => 250000,
            'saldo_akhir' => 300000,
            'sumber' => 'topup_manual',
        ]);

        $historyPage = $this->actingAs($admin)->get(route('customers.history', ['customer_id' => $customer->id]));
        $historyPage->assertStatus(200);
        $historyPage->assertSee('Deposit setoran awal');
        $historyPage->assertSee('Tambahan deposit');
        $historyPage->assertSee('Rp 300.000');

        // User tanpa permission customers.saldo tidak melihat tombol & tidak bisa menambah saldo
        $operasional = User::factory()->create(['role' => 'operasional', 'status' => 'active']);
        $showOp = $this->actingAs($operasional)->get(route('customers.show', $customer));
        $showOp->assertStatus(200);
        $showOp->assertDontSee('Tambah Saldo');

        $denied = $this->actingAs($operasional)->post(route('customers.saldo.add', $customer), [
            'tanggal' => now()->toDateString(),
            'jumlah' => 100000,
        ]);
        $denied->assertStatus(403);
        $this->assertEquals(300000, (float) $customer->fresh()->saldo);
    }

    public function test_payments_create_page_offers_saldo_and_store_with_saldo_allocates_fifo(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer([
            'nama' => 'Customer Bayar Saldo Halaman',
            'saldo' => 150000,
        ]);

        $oldInvoice = $this->makeInvoice($customer, $admin, [
            'tanggal' => now()->subDays(5)->toDateString(),
            'total_nota' => 100000,
            'sisa_piutang' => 100000,
            'total_tagihan_kumulatif' => 100000,
        ]);
        $newInvoice = $this->makeInvoice($customer, $admin, [
            'tanggal' => now()->subDay()->toDateString(),
            'total_nota' => 100000,
            'sisa_piutang' => 100000,
            'total_tagihan_kumulatif' => 100000,
        ]);

        $page = $this->actingAs($admin)->get(route('payments.create', ['customer_id' => $customer->id]));
        $page->assertStatus(200);
        $page->assertSee('value="saldo"', false);
        $page->assertSee('Gunakan Saldo Customer');
        $page->assertSee('Saldo Customer');

        $response = $this->actingAs($admin)->post(route('payments.store'), [
            'customer_id' => $customer->id,
            'tanggal' => now()->toDateString(),
            'jumlah' => 150000,
            'metode' => 'saldo',
            'catatan' => 'Bayar via saldo dari halaman pembayaran',
        ]);

        $payment = Payment::where('customer_id', $customer->id)->firstOrFail();
        $response->assertRedirect(route('payments.show', $payment));

        // Saldo terpotong penuh & nota tertua dilunasi lebih dulu
        $this->assertEquals(0, (float) $customer->fresh()->saldo);
        $this->assertEquals('lunas', $oldInvoice->fresh()->status_pembayaran);
        $this->assertEquals(0, (float) $oldInvoice->fresh()->sisa_piutang);
        $this->assertEquals('sebagian', $newInvoice->fresh()->status_pembayaran);
        $this->assertEquals(50000, (float) $newInvoice->fresh()->sisa_piutang);
        $this->assertEquals(50000, (float) $newInvoice->fresh()->jumlah_dibayar);

        $this->assertEquals('saldo', $payment->metode);
        $this->assertEquals(150000, (float) $payment->jumlah);
        $this->assertDatabaseHas('customer_saldo_histories', [
            'customer_id' => $customer->id,
            'tipe' => 'keluar',
            'jumlah' => 150000,
            'saldo_awal' => 150000,
            'saldo_akhir' => 0,
            'sumber' => 'pembayaran_piutang',
        ]);
    }

    public function test_store_payment_with_saldo_method_is_rejected_when_saldo_zero(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer(['saldo' => 0]);
        $invoice = $this->makeInvoice($customer, $admin, [
            'total_nota' => 100000,
            'sisa_piutang' => 100000,
            'total_tagihan_kumulatif' => 100000,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('payments.create', ['customer_id' => $customer->id]))
            ->post(route('payments.store'), [
                'customer_id' => $customer->id,
                'tanggal' => now()->toDateString(),
                'jumlah' => 100000,
                'metode' => 'saldo',
            ]);

        $response->assertRedirect(route('payments.create', ['customer_id' => $customer->id]));
        $response->assertSessionHas('error');
        $this->assertSame(0, Payment::where('customer_id', $customer->id)->count());
        $this->assertEquals(0, (float) $customer->fresh()->saldo);
        $this->assertEquals(100000, (float) $invoice->fresh()->sisa_piutang);
    }

    public function test_invoice_level_payment_modal_can_use_saldo_and_rejects_insufficient_saldo(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = $this->makeCustomer([
            'nama' => 'Customer Saldo Per Nota',
            'saldo' => 100000,
        ]);
        $invoice = $this->makeInvoice($customer, $admin, [
            'total_nota' => 150000,
            'sisa_piutang' => 150000,
            'total_tagihan_kumulatif' => 150000,
        ]);

        $show = $this->actingAs($admin)->get(route('invoices.show', $invoice));
        $show->assertStatus(200);
        $show->assertSee('Gunakan Saldo Customer');
        $show->assertSee('Saldo customer tersedia: Rp 100.000');

        // Melebihi saldo -> ditolak
        $tooMuch = $this->actingAs($admin)
            ->from(route('invoices.show', $invoice))
            ->post(route('invoices.payments.store', $invoice), [
                'tanggal' => now()->toDateString(),
                'jumlah' => 150000,
                'metode' => 'saldo',
            ]);
        $tooMuch->assertRedirect(route('invoices.show', $invoice));
        $tooMuch->assertSessionHas('error');
        $this->assertSame(0, Payment::where('customer_id', $customer->id)->count());
        $this->assertEquals(100000, (float) $customer->fresh()->saldo);
        $this->assertEquals(150000, (float) $invoice->fresh()->sisa_piutang);

        // Bayar sebagian nota menggunakan saldo
        $ok = $this->actingAs($admin)
            ->from(route('invoices.show', $invoice))
            ->post(route('invoices.payments.store', $invoice), [
                'tanggal' => now()->toDateString(),
                'jumlah' => 100000,
                'metode' => 'saldo',
                'catatan' => 'Bayar nota via saldo',
            ]);
        $ok->assertRedirect(route('invoices.show', $invoice));
        $ok->assertSessionHas('success');

        $invoice->refresh();
        $this->assertEquals(100000, (float) $invoice->jumlah_dibayar);
        $this->assertEquals(50000, (float) $invoice->sisa_piutang);
        $this->assertEquals('sebagian', $invoice->status_pembayaran);
        $this->assertEquals(0, (float) $customer->fresh()->saldo);

        $payment = Payment::where('customer_id', $customer->id)->firstOrFail();
        $this->assertEquals('saldo', $payment->metode);
        $this->assertEquals($invoice->id, $payment->invoice_id);
        $this->assertEquals(100000, (float) $payment->jumlah);

        $this->assertDatabaseHas('customer_saldo_histories', [
            'customer_id' => $customer->id,
            'tipe' => 'keluar',
            'jumlah' => 100000,
            'saldo_akhir' => 0,
            'sumber' => 'pembayaran_piutang',
            'payment_id' => $payment->id,
        ]);

        // Riwayat pembayaran di halaman nota menampilkan pembayaran saldo
        $after = $this->actingAs($admin)->get(route('invoices.show', $invoice));
        $after->assertStatus(200);
        $after->assertSee($payment->nomor_pembayaran);
        $after->assertSee('SALDO');
        $after->assertSee('Rp 100.000');
    }

    public function test_kartu_piutang_reflects_saldo_payment_without_double_counting_overpayment(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        // Skenario 1: saldo hasil topup manual dipakai membayar nota -> saldo piutang di kartu = 0
        $customerA = $this->makeCustomer(['saldo' => 300000]);
        $invoiceA = $this->makeInvoice($customerA, $admin, [
            'total_nota' => 300000,
            'sisa_piutang' => 300000,
            'total_tagihan_kumulatif' => 300000,
        ]);
        $this->actingAs($admin)->post(route('invoices.unpaid.pay', $customerA), [
            'tanggal' => now()->toDateString(),
            'jumlah' => 300000,
            'metode' => 'saldo',
        ])->assertRedirect();

        $ledgerA = collect($customerA->fresh()->kartu_piutang);
        $lastA = $ledgerA->last();
        $this->assertEquals(0, (float) $lastA['saldo']);
        $paymentRowA = $ledgerA->firstWhere('tipe', 'payment');
        $this->assertNotNull($paymentRowA);
        $this->assertEquals(300000, (float) $paymentRowA['kredit']);
        $this->assertEquals('saldo', $paymentRowA['metode']);
        $this->assertEquals(0, (float) $customerA->fresh()->saldo);

        // Skenario 2: kelebihan bayar transfer jadi saldo, lalu saldo dipakai bayar nota baru
        $customerB = $this->makeCustomer(['saldo' => 0]);
        $invoiceB1 = $this->makeInvoice($customerB, $admin, [
            'tanggal' => now()->subDays(3)->toDateString(),
            'total_nota' => 500000,
            'sisa_piutang' => 500000,
            'total_tagihan_kumulatif' => 500000,
        ]);

        $this->actingAs($admin)->post(route('payments.store'), [
            'customer_id' => $customerB->id,
            'tanggal' => now()->toDateString(),
            'jumlah' => 700000,
            'metode' => 'transfer',
        ])->assertRedirect();

        $this->assertEquals(200000, (float) $customerB->fresh()->saldo);
        // Kredit di kartu piutang hanya sebesar alokasi ke nota (500rb), bukan 700rb
        $ledgerB = collect($customerB->fresh()->kartu_piutang);
        $paymentRowB = $ledgerB->firstWhere('tipe', 'payment');
        $this->assertEquals(500000, (float) $paymentRowB['kredit']);
        $this->assertEquals(0, (float) $ledgerB->last()['saldo']);

        // Nota baru -> saldo piutang 200rb, lalu dibayar via saldo -> kembali 0
        $invoiceB2 = $this->makeInvoice($customerB, $admin, [
            'tanggal' => now()->toDateString(),
            'total_nota' => 200000,
            'sisa_piutang' => 200000,
            'total_tagihan_kumulatif' => 200000,
        ]);

        $this->actingAs($admin)->post(route('invoices.unpaid.pay', $customerB), [
            'tanggal' => now()->toDateString(),
            'jumlah' => 200000,
            'metode' => 'saldo',
        ])->assertRedirect();

        $this->assertEquals(0, (float) $customerB->fresh()->saldo);
        $this->assertEquals('lunas', $invoiceB2->fresh()->status_pembayaran);
        $ledgerBAfter = collect($customerB->fresh()->kartu_piutang);
        $this->assertEquals(0, (float) $ledgerBAfter->last()['saldo']);
        // Total kredit = total debit (semua nota lunas, tidak double-count)
        $this->assertEquals(
            (float) $ledgerBAfter->sum('debit'),
            (float) $ledgerBAfter->sum('kredit')
        );
    }

    public function test_customer_index_per_page_option_limits_and_validates(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        for ($i = 1; $i <= 15; $i++) {
            $this->makeCustomer(['nama' => 'Customer PerPage ' . $i]);
        }

        $page = $this->actingAs($admin)->get(route('customers.index'));
        $page->assertStatus(200);
        $page->assertSee('name="per_page"', false);
        $page->assertSee('Tampilkan');
        $page->assertSee('data');
        $this->assertSame(10, $page->viewData('customers')->perPage());
        $this->assertSame(15, $page->viewData('customers')->total());

        $page50 = $this->actingAs($admin)->get(route('customers.index', ['per_page' => 50]));
        $page50->assertStatus(200);
        $this->assertSame(50, $page50->viewData('customers')->perPage());
        $this->assertCount(15, $page50->viewData('customers')->items());

        // Filter pencarian & per_page tetap terbawa pada link pagination
        $pageSearch = $this->actingAs($admin)->get(route('customers.index', [
            'per_page' => 20,
            'search' => 'PerPage',
        ]));
        $pageSearch->assertStatus(200);
        $this->assertSame(20, $pageSearch->viewData('customers')->perPage());
        $this->assertStringContainsString('per_page=20', $pageSearch->viewData('customers')->url(2));
        $this->assertStringContainsString('search=PerPage', $pageSearch->viewData('customers')->url(2));

        // Nilai per_page tidak valid diabaikan (kembali ke default 10)
        $invalid = $this->actingAs($admin)->get(route('customers.index', ['per_page' => 999]));
        $invalid->assertStatus(200);
        $this->assertSame(10, $invalid->viewData('customers')->perPage());
    }
}
