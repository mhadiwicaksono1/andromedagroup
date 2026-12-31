<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Worksheet;
use App\Models\WorksheetItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_invoice_generates_amg_cb_number_format(): void
    {
        $number = Invoice::generateNumber();
        $this->assertStringStartsWith('AMG/CB/', $number);
        $this->assertEquals('AMG/CB/1101', $number);
    }

    public function test_worksheet_calculates_total_biaya_with_ceil_to_nearest_thousand(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = Customer::create([
            'kode_customer' => 'CUST-TEST',
            'nama' => 'Test Customer',
            'telepon' => '0812345678',
            'status' => 'active',
        ]);

        // Testing: 374 kg * 1.960 = 733.040 -> ceil to thousand is 734.000 (as shown in user image 1)
        $response = $this->actingAs($user)->post(route('worksheets.store'), [
            'nomor_lembar_kerja' => Worksheet::generateNumber(),
            'tanggal' => now()->toDateString(),
            'nomor_smu' => '5304',
            'origin' => 'lop',
            'status' => 'selesai',
            'tipe' => 'pecahan',
            'items' => [
                [
                    'customer_id' => $customer->id,
                    'marking' => 'ALUN BR',
                    'origin' => 'lop',
                    'jumlah_koli' => 12,
                    'berat_kg' => 374,
                    'tarif_per_kg' => 1960,
                ],
            ],
        ]);

        $response->assertRedirect();

        $item = WorksheetItem::where('marking', 'ALUN BR')->first();
        $this->assertNotNull($item);
        $this->assertEquals(734000, (float) $item->total_biaya);
        $this->assertEquals('lop', $item->origin);
    }

    public function test_create_and_store_invoice_pernama_with_adm_calculation(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = Customer::create([
            'kode_customer' => 'CUST-ALUN',
            'nama' => 'ALUN',
            'telepon' => '0812345678',
            'kategori' => 'standar',
            'tarif_default' => 1960,
        ]);

        $worksheet = Worksheet::create([
            'nomor_lembar_kerja' => Worksheet::generateNumber(),
            'nomor_smu' => '5304',
            'origin' => 'lop',
            'tanggal' => now(),
            'status' => 'selesai',
            'tipe' => 'pernama',
            'user_id' => $user->id,
        ]);

        // Item 1: 374 kg * 1960 = 734.000
        $item1 = WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customer->id,
            'marking' => 'ALUN BR',
            'origin' => 'lop',
            'jumlah_koli' => 12,
            'berat_kg' => 374,
            'tarif_per_kg' => 1960,
            'total_biaya' => 734000,
            'status' => 'selesai',
        ]);

        // Item 2: 219 kg * 1960 = 429.240 -> 430.000
        $item2 = WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customer->id,
            'marking' => 'ALUN BR',
            'origin' => 'lop',
            'jumlah_koli' => 7,
            'berat_kg' => 219,
            'tarif_per_kg' => 1960,
            'total_biaya' => 430000,
            'status' => 'selesai',
        ]);

        $nomorNota = Invoice::generateNumber();

        $response = $this->actingAs($user)->post(route('invoices.store'), [
            'nomor_nota' => $nomorNota,
            'tipe_nota' => 'pernama',
            'tanggal' => now()->toDateString(),
            'customer_id' => $customer->id,
            'worksheet_ids' => [$item1->id, $item2->id],
            'sisa_hutang_sebelumnya' => 0,
            'penyesuaian_biaya' => 0,
            'jumlah_dibayar' => 0,
        ]);

        $response->assertRedirect();

        $invoice = Invoice::where('nomor_nota', $nomorNota)->first();
        $this->assertNotNull($invoice);
        $this->assertEquals('pernama', $invoice->tipe_nota);

        // Subtotal = 734.000 + 430.000 = 1.164.000
        $this->assertEquals(1164000, (float) $invoice->subtotal_lembar_kerja);

        // Biaya ADM untuk Pernama = jumlah SMU x 3.000 = 2 x 3.000 = 6.000
        $this->assertEquals(6000, (float) $invoice->biaya_adm);

        // Total Nota = 1.164.000 + 6.000 = 1.170.000
        $this->assertEquals(1170000, (float) $invoice->total_nota);
    }

    public function test_create_and_store_invoice_pecahan_uses_flat_adm(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = Customer::create([
            'kode_customer' => 'CUST-PECAHAN',
            'nama' => 'Customer Pecahan',
            'telepon' => '0812345678',
            'kategori' => 'standar',
            'tarif_default' => 2000,
        ]);

        $worksheet = Worksheet::create([
            'nomor_lembar_kerja' => Worksheet::generateNumber(),
            'nomor_smu' => '8801',
            'origin' => 'lop',
            'tanggal' => now(),
            'status' => 'selesai',
            'tipe' => 'pecahan',
            'user_id' => $user->id,
        ]);

        $item1 = WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customer->id,
            'marking' => 'PC-1',
            'origin' => 'lop',
            'jumlah_koli' => 5,
            'berat_kg' => 100,
            'tarif_per_kg' => 2000,
            'total_biaya' => 200000,
            'status' => 'selesai',
        ]);

        $item2 = WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customer->id,
            'marking' => 'PC-2',
            'origin' => 'lop',
            'jumlah_koli' => 5,
            'berat_kg' => 100,
            'tarif_per_kg' => 2000,
            'total_biaya' => 200000,
            'status' => 'selesai',
        ]);

        $nomorNota = Invoice::generateNumber();

        $response = $this->actingAs($user)->post(route('invoices.store'), [
            'nomor_nota' => $nomorNota,
            'tipe_nota' => 'pecahan',
            'tanggal' => now()->toDateString(),
            'customer_id' => $customer->id,
            'worksheet_ids' => [$item1->id, $item2->id],
            'sisa_hutang_sebelumnya' => 0,
            'penyesuaian_biaya' => 0,
            'jumlah_dibayar' => 0,
        ]);

        $response->assertRedirect();

        $invoice = Invoice::where('nomor_nota', $nomorNota)->first();
        $this->assertNotNull($invoice);
        $this->assertEquals('pecahan', $invoice->tipe_nota);

        // Subtotal = 200.000 + 200.000 = 400.000
        $this->assertEquals(400000, (float) $invoice->subtotal_lembar_kerja);

        // Biaya ADM untuk Pecahan = Tetap Rp 3.000 (1 x Rp 3.000 berapapun LK)
        $this->assertEquals(3000, (float) $invoice->biaya_adm);

        // Total Nota = 400.000 + 3.000 = 403.000
        $this->assertEquals(403000, (float) $invoice->total_nota);
    }

    public function test_print_view_renders_exact_details_from_images(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = Customer::create([
            'kode_customer' => 'CUST-DENI',
            'nama' => 'DENI',
            'telepon' => '0812999999',
            'kategori' => 'standar',
            'tarif_default' => 2100,
        ]);

        $worksheet = Worksheet::create([
            'nomor_lembar_kerja' => Worksheet::generateNumber(),
            'nomor_smu' => '7411',
            'origin' => 'lop',
            'tanggal' => now(),
            'status' => 'selesai',
            'tipe' => 'pecahan',
            'user_id' => $user->id,
        ]);

        // 102 kg * 2100 = 214.200 -> ceil is 215.000 (Image 2)
        $item = WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customer->id,
            'marking' => 'DENI',
            'origin' => 'lop',
            'jumlah_koli' => 4,
            'berat_kg' => 102,
            'tarif_per_kg' => 2100,
            'total_biaya' => 215000,
            'status' => 'selesai',
        ]);

        $invoice = Invoice::create([
            'nomor_nota' => 'AMG/CB/001',
            'tipe_nota' => 'pecahan',
            'tanggal' => now(),
            'customer_id' => $customer->id,
            'sisa_hutang_sebelumnya' => 0,
            'subtotal_lembar_kerja' => 215000,
            'biaya_adm' => 3000, // 1 SMU @ 3.000
            'penyesuaian_biaya' => 0,
            'total_nota' => 218000, // 215.000 + 3.000 = 218.000
            'total_tagihan_kumulatif' => 218000,
            'jumlah_dibayar' => 0,
            'sisa_piutang' => 218000,
            'status_pembayaran' => 'belum_lunas',
            'user_id' => $user->id,
        ]);

        $item->update(['invoice_id' => $invoice->id]);

        $response = $this->actingAs($user)->get(route('invoices.print', $invoice));

        $response->assertStatus(200);
        $response->assertSee('NOTA');
        $response->assertDontSee('NOTA PECAHAN');
        $response->assertDontSee('NOTA PERNAMA');
        $response->assertSee('AMG/CB/001');
        $response->assertSee('DENI');
        $response->assertSee('7411');
        $response->assertSee('lop');
        $response->assertSee('4 KOLI');
        $response->assertSee('102');
        $response->assertSee('JUMLAH');
        $response->assertDontSee('JUMLAH ADM');
        $response->assertSee('Rp 3.000');
        $response->assertSee('Rp 218.000');
        $response->assertSee('BCA 7195091927 An ABDUL SATAR');
    }

    public function test_invoice_create_filters_out_customers_without_unbilled_worksheets(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        
        $customerWithUnbilled = Customer::create([
            'kode_customer' => 'CUST-READY',
            'nama' => 'Customer With Unbilled LK',
            'status' => 'active',
        ]);

        $customerWithoutUnbilled = Customer::create([
            'kode_customer' => 'CUST-EMPTY',
            'nama' => 'Customer Without Any LK',
            'status' => 'active',
        ]);

        $worksheet = Worksheet::create([
            'nomor_lembar_kerja' => 'LK-202610-7777',
            'tanggal' => now(),
            'nomor_smu' => 'SMU-7777',
            'status' => 'selesai',
        ]);

        WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customerWithUnbilled->id,
            'jumlah_koli' => 5,
            'berat_kg' => 50,
            'tarif_per_kg' => 2000,
            'total_biaya' => 100000,
            'status' => 'selesai',
            'invoice_id' => null,
        ]);

        $response = $this->actingAs($user)->get(route('invoices.create'));

        $response->assertStatus(200);
        $response->assertSee('Customer With Unbilled LK');
        $response->assertDontSee('Customer Without Any LK');
    }

    public function test_deleting_invoice_reverts_worksheet_and_items_to_open_status(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = Customer::create([
            'kode_customer' => 'CUST-REVERT',
            'nama' => 'Customer Revert Test',
            'status' => 'active',
        ]);

        $worksheet = Worksheet::create([
            'nomor_lembar_kerja' => 'LK-202610-6666',
            'tanggal' => now(),
            'nomor_smu' => 'SMU-6666',
            'status' => 'dinotakan',
        ]);

        $item = WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customer->id,
            'jumlah_koli' => 10,
            'berat_kg' => 100,
            'tarif_per_kg' => 2000,
            'total_biaya' => 200000,
            'status' => 'dinotakan',
        ]);

        $invoice = Invoice::create([
            'nomor_nota' => 'AMG/CB/9999',
            'tanggal' => now(),
            'customer_id' => $customer->id,
            'tipe_nota' => 'pecahan',
            'subtotal_lembar_kerja' => 200000,
            'biaya_adm' => 3000,
            'penyesuaian_biaya' => 0,
            'total_nota' => 203000,
            'sisa_hutang_lama' => 0,
            'total_tagihan' => 203000,
            'jumlah_dibayar' => 0,
            'sisa_piutang' => 203000,
            'status_pembayaran' => 'belum_lunas',
            'user_id' => $user->id,
        ]);

        $item->update(['invoice_id' => $invoice->id]);

        // Delete invoice
        $response = $this->actingAs($user)->delete(route('invoices.destroy', $invoice));
        $response->assertRedirect(route('invoices.index'));

        // Verify invoice is deleted
        $this->assertSoftDeleted('invoices', ['id' => $invoice->id]);

        // Verify worksheet item is reverted to 'selesai' and unlinked
        $item->refresh();
        $this->assertNull($item->invoice_id);
        $this->assertEquals('selesai', $item->status);

        // Verify parent worksheet is reverted to 'selesai'
        $worksheet->refresh();
        $this->assertEquals('selesai', $worksheet->status);
    }

    public function test_invoice_index_shows_bayar_piutang_modal_for_unpaid_invoices(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = Customer::create([
            'kode_customer' => 'CUST-UNPAID',
            'nama' => 'Customer Unpaid',
            'status' => 'active',
        ]);

        $invoice = Invoice::create([
            'nomor_nota' => 'AMG/CB/5555',
            'tanggal' => now(),
            'customer_id' => $customer->id,
            'tipe_nota' => 'pecahan',
            'subtotal_lembar_kerja' => 100000,
            'biaya_adm' => 3000,
            'total_nota' => 103000,
            'total_tagihan_kumulatif' => 103000,
            'jumlah_dibayar' => 0,
            'sisa_piutang' => 103000,
            'status_pembayaran' => 'belum_lunas',
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('invoices.index'));
        $response->assertStatus(200);
        $response->assertSee('Bayar Piutang');
        $response->assertSee('uk-toggle="target: #modal-payment-' . $invoice->id . '"', false);
        $response->assertSee('id="modal-payment-' . $invoice->id . '"', false);
        $response->assertSee(route('invoices.payments.store', $invoice));

        // Test submitting payment via modal route
        $payResponse = $this->actingAs($user)
            ->from(route('invoices.index'))
            ->post(route('invoices.payments.store', $invoice), [
                'tanggal' => now()->toDateString(),
                'jumlah' => 103000,
                'metode' => 'transfer',
                'catatan' => 'Pelunasan via modal invoice index',
            ]);

        $payResponse->assertRedirect(route('invoices.index'));
        $invoice->refresh();
        $this->assertEquals(103000, $invoice->jumlah_dibayar);
        $this->assertEquals(0, $invoice->sisa_piutang);
        $this->assertEquals('lunas', $invoice->status_pembayaran);
    }

    public function test_already_invoiced_worksheet_items_cannot_be_invoiced_again(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = Customer::create([
            'kode_customer' => 'CUST-DUP-INV',
            'nama' => 'Customer Duplicate Invoice',
            'status' => 'active',
        ]);

        $worksheet = Worksheet::create([
            'nomor_lembar_kerja' => 'LK-DUP-0001',
            'tanggal' => now(),
            'nomor_smu' => 'SMU-DUP-0001',
            'status' => 'selesai',
            'tipe' => 'pecahan',
            'user_id' => $user->id,
        ]);

        $item1 = WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customer->id,
            'jumlah_koli' => 1,
            'berat_kg' => 10,
            'tarif_per_kg' => 2000,
            'total_biaya' => 20000,
            'status' => 'selesai',
        ]);
        $item2 = WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customer->id,
            'jumlah_koli' => 1,
            'berat_kg' => 10,
            'tarif_per_kg' => 2000,
            'total_biaya' => 20000,
            'status' => 'selesai',
        ]);

        $payload = fn (string $nomor, array $ids) => [
            'nomor_nota' => $nomor,
            'tipe_nota' => 'pecahan',
            'tanggal' => now()->toDateString(),
            'customer_id' => $customer->id,
            'worksheet_ids' => $ids,
            'sisa_hutang_sebelumnya' => 0,
            'penyesuaian_biaya' => 0,
            'jumlah_dibayar' => 0,
        ];

        // Terbitkan nota pertama untuk item1
        $nomor1 = Invoice::generateNumber();
        $first = $this->actingAs($user)->post(route('invoices.store'), $payload($nomor1, [$item1->id]));
        $first->assertRedirect();

        $invoice1 = Invoice::where('nomor_nota', $nomor1)->firstOrFail();
        $this->assertEquals($invoice1->id, $item1->fresh()->invoice_id);
        $this->assertEquals('dinotakan', $item1->fresh()->status);

        // Coba terbitkan nota lagi untuk item yang sudah dinotakan -> harus ditolak
        $nomor2 = Invoice::generateNumber();
        $second = $this->actingAs($user)->post(route('invoices.store'), $payload($nomor2, [$item1->id]));
        $second->assertRedirect();
        $second->assertSessionHas('error');
        $this->assertDatabaseMissing('invoices', ['nomor_nota' => $nomor2]);
        $this->assertEquals($invoice1->id, $item1->fresh()->invoice_id);

        // Campuran item yang sudah dinotakan + item belum dinotakan -> seluruh permintaan ditolak
        $nomor3 = Invoice::generateNumber();
        $third = $this->actingAs($user)->post(route('invoices.store'), $payload($nomor3, [$item1->id, $item2->id]));
        $third->assertRedirect();
        $third->assertSessionHas('error');
        $this->assertDatabaseMissing('invoices', ['nomor_nota' => $nomor3]);
        $this->assertEquals($invoice1->id, $item1->fresh()->invoice_id);
        $this->assertNull($item2->fresh()->invoice_id);
        $this->assertEquals('selesai', $item2->fresh()->status);
    }

    public function test_partially_invoiced_worksheet_cannot_be_edited_or_updated(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = Customer::create([
            'kode_customer' => 'CUST-PARTIAL-INV',
            'nama' => 'Customer Partial Invoice',
            'status' => 'active',
        ]);

        $worksheet = Worksheet::create([
            'nomor_lembar_kerja' => 'LK-PART-0001',
            'tanggal' => now(),
            'nomor_smu' => 'SMU-PART-0001',
            'status' => 'selesai',
            'tipe' => 'pecahan',
            'user_id' => $user->id,
        ]);

        $item1 = WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customer->id,
            'jumlah_koli' => 1,
            'berat_kg' => 10,
            'tarif_per_kg' => 2000,
            'total_biaya' => 20000,
            'status' => 'selesai',
        ]);
        $item2 = WorksheetItem::create([
            'worksheet_id' => $worksheet->id,
            'customer_id' => $customer->id,
            'jumlah_koli' => 1,
            'berat_kg' => 10,
            'tarif_per_kg' => 2000,
            'total_biaya' => 20000,
            'status' => 'selesai',
        ]);

        // Notakan item1 saja (worksheet belum berstatus dinotakan karena item2 masih terbuka)
        $nomor = Invoice::generateNumber();
        $this->actingAs($user)->post(route('invoices.store'), [
            'nomor_nota' => $nomor,
            'tipe_nota' => 'pecahan',
            'tanggal' => now()->toDateString(),
            'customer_id' => $customer->id,
            'worksheet_ids' => [$item1->id],
            'sisa_hutang_sebelumnya' => 0,
            'penyesuaian_biaya' => 0,
            'jumlah_dibayar' => 0,
        ])->assertRedirect();

        $invoice = Invoice::where('nomor_nota', $nomor)->firstOrFail();
        $worksheet->refresh();
        $this->assertEquals('selesai', $worksheet->status);
        $this->assertTrue($worksheet->isLockedFromEditing());

        // Edit harus diblokir
        $edit = $this->actingAs($user)->get(route('worksheets.edit', $worksheet));
        $edit->assertRedirect(route('worksheets.show', $worksheet));
        $edit->assertSessionHas('error');

        // Update harus diblokir dan tidak menghapus/mengubah item yang sudah dinotakan
        $update = $this->actingAs($user)->put(route('worksheets.update', $worksheet), [
            'nomor_lembar_kerja' => $worksheet->nomor_lembar_kerja,
            'tanggal' => now()->toDateString(),
            'nomor_smu' => $worksheet->nomor_smu,
            'tipe' => 'pecahan',
            'origin' => 'lop',
            'status' => 'selesai',
            'items' => [
                ['customer_id' => $customer->id, 'jumlah_koli' => 1, 'berat_kg' => 10, 'tarif_per_kg' => 2000],
                ['customer_id' => $customer->id, 'jumlah_koli' => 1, 'berat_kg' => 10, 'tarif_per_kg' => 2000],
            ],
        ]);
        $update->assertRedirect(route('worksheets.show', $worksheet));
        $update->assertSessionHas('error');

        $this->assertDatabaseHas('worksheet_items', [
            'id' => $item1->id,
            'invoice_id' => $invoice->id,
            'status' => 'dinotakan',
        ]);
        $this->assertDatabaseHas('worksheet_items', [
            'id' => $item2->id,
            'invoice_id' => null,
            'status' => 'selesai',
        ]);
    }
}
