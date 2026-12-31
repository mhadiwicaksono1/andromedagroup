<?php

namespace Tests\Feature;

use App\Models\IasPayment;
use App\Models\Invoice;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Worksheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IasPaymentTest extends TestCase
{
    use RefreshDatabase;
    public function test_user_create_page_loads_successfully()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $response = $this->actingAs($user)->get(route('users.create'));
        $response->assertStatus(200);
        $response->assertSee('Tambah Pengguna Baru');
        $response->assertDontSee('max-w-2xl mx-auto');
    }

    public function test_ias_payment_create_page_loads_with_invoices_and_worksheets()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $response = $this->actingAs($user)->get(route('ias.payments.create'));
        $response->assertStatus(200);
        $response->assertSee('Catat Pembayaran ke IAS');
        $response->assertSee('Bisa Lebih dari 1');
        $response->assertDontSee('max-w-2xl mx-auto');
        $response->assertSee('Kembali');
    }

    public function test_store_ias_payment_with_nota_and_smu()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $invoice = Invoice::first();
        $worksheet = Worksheet::first();

        $payload = [
            'nomor_transaksi_ias' => 'TEST-IAS-' . rand(1000, 9999),
            'tanggal' => now()->toDateString(),
            'invoice_id' => $invoice ? $invoice->id : null,
            'nomor_nota' => $invoice ? $invoice->nomor_nota : 'INV/202610/9999',
            'worksheet_id' => $worksheet ? $worksheet->id : null,
            'nomor_smu' => $worksheet ? $worksheet->nomor_smu : 'SMU-TEST-999',
            'nominal' => 2500000,
            'metode_bayar' => 'transfer',
            'bank_pengirim' => 'BCA',
            'status' => 'berhasil',
            'catatan' => 'Test pembayaran terminal handling IAS',
        ];

        $response = $this->actingAs($user)->post(route('ias.payments.store'), $payload);
        $response->assertRedirect(route('ias.payments.index'));

        $this->assertDatabaseHas('ias_payments', [
            'nomor_transaksi_ias' => $payload['nomor_transaksi_ias'],
            'nomor_nota' => $payload['nomor_nota'],
            'nomor_smu' => $payload['nomor_smu'],
            'nominal' => 2500000.00,
        ]);
    }

    public function test_back_button_has_icon_in_create_ias_payment_and_create_user()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $resIas = $this->actingAs($user)->get(route('ias.payments.create'));
        $resIas->assertStatus(200);
        $resIas->assertSee('<svg class="w-3.5 h-3.5"', false);
        $resIas->assertSee('Kembali');

        $resUser = $this->actingAs($user)->get(route('users.create'));
        $resUser->assertStatus(200);
        $resUser->assertSee('<svg class="w-3.5 h-3.5"', false);
        $resUser->assertSee('Kembali');
    }

    public function test_csv_template_includes_nomor_nota()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $response = $this->actingAs($user)->get(route('ias.payments.template', ['format' => 'csv']));
        $response->assertStatus(200);
        $content = $response->streamedContent();
        $this->assertStringContainsString('nomor_nota', $content);
        $this->assertStringContainsString('nomor_smu', $content);
    }

    public function test_excel_template_downloads_valid_xlsx()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $response = $this->actingAs($user)->get(route('ias.payments.template'));
        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename=template_import_pembayaran_ias.xlsx');
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertGreaterThan(1000, strlen($content));
        $this->assertStringStartsWith("PK\x03\x04", $content);
    }

    public function test_ias_payments_index_shows_dasar_nota_and_dasar_smu_columns()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $response = $this->actingAs($user)->get(route('ias.payments.index'));
        $response->assertStatus(200);
        $response->assertSee('Dasar Nota');
        $response->assertSee('Dasar Master SMU');
    }

    public function test_store_ias_payment_with_multiple_invoices()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $customer = \App\Models\Customer::create([
            'kode_customer' => 'CUST-TEST-01',
            'nama' => 'PT Test Logistik Multi',
            'status' => 'active',
        ]);

        $inv1 = Invoice::create([
            'nomor_nota' => 'INV/TEST/0001',
            'tanggal' => now()->toDateString(),
            'customer_id' => $customer->id,
            'subtotal' => 1000000,
            'total_nota' => 1000000,
            'total_tagihan_kumulatif' => 1000000,
            'sisa_piutang' => 1000000,
            'status_pembayaran' => 'belum_lunas',
            'user_id' => $user->id,
        ]);

        $inv2 = Invoice::create([
            'nomor_nota' => 'INV/TEST/0002',
            'tanggal' => now()->toDateString(),
            'customer_id' => $customer->id,
            'subtotal' => 1500000,
            'total_nota' => 1500000,
            'total_tagihan_kumulatif' => 1500000,
            'sisa_piutang' => 1500000,
            'status_pembayaran' => 'belum_lunas',
            'user_id' => $user->id,
        ]);

        $payload = [
            'nomor_transaksi_ias' => 'TEST-MULTI-' . rand(1000, 9999),
            'tanggal' => now()->toDateString(),
            'invoice_ids' => [$inv1->id, $inv2->id],
            'nominal' => 2500000,
            'metode_bayar' => 'transfer',
            'bank_pengirim' => 'BCA',
            'status' => 'berhasil',
            'catatan' => 'Pembayaran multi-nota ke IAS',
        ];

        $response = $this->actingAs($user)->post(route('ias.payments.store'), $payload);
        $response->assertRedirect(route('ias.payments.index'));

        $payment = \App\Models\IasPayment::where('nomor_transaksi_ias', $payload['nomor_transaksi_ias'])->first();
        $this->assertNotNull($payment);
        $this->assertStringContainsString('INV/TEST/0001', $payment->nomor_nota);
        $this->assertStringContainsString('INV/TEST/0002', $payment->nomor_nota);
        $this->assertCount(2, $payment->invoices);
    }

    public function test_report_print_views_are_standalone_without_navigation_menus()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $printRoutes = [
            route('reports.worksheets.print'),
            route('reports.invoices.print'),
            route('reports.receivables.print'),
            route('reports.profit_loss.print'),
        ];

        foreach ($printRoutes as $route) {
            $response = $this->actingAs($user)->get($route);
            $response->assertStatus(200);
            $response->assertSee('Tutup Tab');
            $response->assertSee('Cetak / Download PDF');
            $response->assertDontSee('app-sidebar');
            $response->assertDontSee('mobile-menu-btn');
        }
    }

    public function test_report_index_pages_have_target_blank_print_links()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $reportPages = [
            route('reports.worksheets'),
            route('reports.invoices'),
            route('reports.receivables'),
            route('reports.profit_loss'),
        ];

        foreach ($reportPages as $page) {
            $response = $this->actingAs($user)->get($page);
            $response->assertStatus(200);
            $response->assertSee('target="_blank"', false);
        }
    }

    public function test_store_ias_payment_with_unbilled_worksheet()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $worksheet = Worksheet::create([
            'nomor_lembar_kerja' => 'LK/' . date('Ymd') . '/' . rand(1000, 9999),
            'nomor_smu' => 'GA-BELUM-TERNOTA-' . rand(100, 999),
            'tanggal' => now()->toDateString(),
            'tipe' => 'pecahan',
            'status' => 'draft',
            'user_id' => $user->id,
        ]);

        $resCreate = $this->actingAs($user)->get(route('ias.payments.create'));
        $resCreate->assertStatus(200);
        $resCreate->assertSee('Belum Ternota');

        $payload = [
            'nomor_transaksi_ias' => 'TEST-UNBILLED-' . rand(1000, 9999),
            'tanggal' => now()->toDateString(),
            'worksheet_id' => $worksheet->id,
            'nomor_smu' => $worksheet->nomor_smu,
            'nominal' => 225000,
            'cashback' => 30100,
            'metode_bayar' => 'transfer',
            'bank_pengirim' => 'BCA',
            'status' => 'berhasil',
            'catatan' => 'Pembayaran ke IAS untuk SMU belum ternota',
        ];

        $response = $this->actingAs($user)->post(route('ias.payments.store'), $payload);
        $response->assertRedirect(route('ias.payments.index'));

        $this->assertDatabaseHas('ias_payments', [
            'nomor_transaksi_ias' => $payload['nomor_transaksi_ias'],
            'worksheet_id' => $worksheet->id,
            'nomor_smu' => $worksheet->nomor_smu,
        ]);
    }

    public function test_ias_payments_table_can_be_sorted_by_header_columns()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        IasPayment::create([
            'nomor_transaksi_ias' => 'IAS-SORT-A',
            'tanggal' => now()->toDateString(),
            'nomor_smu' => 'SMU-SORT-A',
            'nominal' => 100000,
            'status' => 'berhasil',
            'user_id' => $user->id,
        ]);
        IasPayment::create([
            'nomor_transaksi_ias' => 'IAS-SORT-B',
            'tanggal' => now()->toDateString(),
            'nomor_smu' => 'SMU-SORT-B',
            'nominal' => 900000,
            'status' => 'berhasil',
            'user_id' => $user->id,
        ]);

        $asc = $this->actingAs($user)->get(route('ias.payments.index', [
            'sort' => 'nominal',
            'direction' => 'asc',
        ]));
        $asc->assertStatus(200);
        $asc->assertSeeInOrder(['SMU-SORT-A', 'SMU-SORT-B']);

        $desc = $this->actingAs($user)->get(route('ias.payments.index', [
            'sort' => 'nominal',
            'direction' => 'desc',
        ]));
        $desc->assertStatus(200);
        $desc->assertSeeInOrder(['SMU-SORT-B', 'SMU-SORT-A']);

        // Invalid sort column falls back safely
        $invalid = $this->actingAs($user)->get(route('ias.payments.index', [
            'sort' => 'not_a_column',
            'direction' => 'asc; DROP TABLE ias_payments',
        ]));
        $invalid->assertStatus(200);
    }

    public function test_authorized_user_can_update_ias_payment_note_inline()
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $payment = IasPayment::create([
            'nomor_transaksi_ias' => 'IAS-NOTE-1',
            'tanggal' => now()->toDateString(),
            'nominal' => 50000,
            'status' => 'berhasil',
            'user_id' => $admin->id,
        ]);

        $index = $this->actingAs($admin)->get(route('ias.payments.index'));
        $index->assertStatus(200);
        $index->assertSee('Note');
        $index->assertSee('title="Edit Note"', false);

        $response = $this->actingAs($admin)->patchJson(route('ias.payments.updateNote', $payment), [
            'note' => 'Sudah dicek ke kuitansi IAS',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'note' => 'Sudah dicek ke kuitansi IAS',
        ]);
        $this->assertDatabaseHas('ias_payments', [
            'id' => $payment->id,
            'note' => 'Sudah dicek ke kuitansi IAS',
        ]);

        // Clearing note stores null
        $clear = $this->actingAs($admin)->patchJson(route('ias.payments.updateNote', $payment), [
            'note' => '   ',
        ]);
        $clear->assertStatus(200);
        $this->assertNull($payment->fresh()->note);
    }

    public function test_note_update_requires_ias_payments_note_permission()
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $payment = IasPayment::create([
            'nomor_transaksi_ias' => 'IAS-NOTE-2',
            'tanggal' => now()->toDateString(),
            'nominal' => 75000,
            'status' => 'berhasil',
            'user_id' => $admin->id,
        ]);

        // Custom role: only allowed to view IAS payments, without note permission
        $role = Role::create([
            'name' => 'Viewer IAS',
            'slug' => 'viewer-ias',
            'is_system' => false,
        ]);
        $viewPerm = Permission::where('slug', 'ias_payments.view')->firstOrFail();
        $role->syncPermissions([$viewPerm->id]);

        $viewer = User::factory()->create([
            'role' => 'viewer-ias',
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $index = $this->actingAs($viewer)->get(route('ias.payments.index'));
        $index->assertStatus(200);
        $index->assertDontSee('title="Edit Note"', false);

        $denied = $this->actingAs($viewer)->patchJson(route('ias.payments.updateNote', $payment), [
            'note' => 'Tidak boleh',
        ]);
        $denied->assertStatus(403);
        $this->assertNull($payment->fresh()->note);

        // Keuangan role gets ias_payments.note from the migration
        $keuangan = User::factory()->create(['role' => 'keuangan', 'status' => 'active']);
        $allowed = $this->actingAs($keuangan)->patchJson(route('ias.payments.updateNote', $payment), [
            'note' => 'Diisi oleh keuangan',
        ]);
        $allowed->assertStatus(200);
        $this->assertDatabaseHas('ias_payments', [
            'id' => $payment->id,
            'note' => 'Diisi oleh keuangan',
        ]);
    }

    public function test_ias_payments_can_be_filtered_by_date_range()
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        IasPayment::create([
            'nomor_transaksi_ias' => 'IAS-DATE-OLD',
            'no_kuitansi' => 'KW-OLD-DATE',
            'tanggal' => '2026-12-01',
            'nomor_smu' => 'SMU-OLD-DATE',
            'nominal' => 100000,
            'status' => 'berhasil',
            'user_id' => $user->id,
        ]);
        IasPayment::create([
            'nomor_transaksi_ias' => 'IAS-DATE-NEW',
            'no_kuitansi' => 'KW-NEW-DATE',
            'tanggal' => '2026-12-20',
            'nomor_smu' => 'SMU-NEW-DATE',
            'nominal' => 200000,
            'status' => 'berhasil',
            'user_id' => $user->id,
        ]);

        // Rentang tanggal: hanya transaksi dalam rentang yang tampil
        $range = $this->actingAs($user)->get(route('ias.payments.index', [
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-25',
        ]));
        $range->assertStatus(200);
        $range->assertSee('SMU-NEW-DATE');
        $range->assertDontSee('SMU-OLD-DATE');
        $range->assertSee('name="start_date"', false);
        $range->assertSee('name="end_date"', false);

        // Hanya start_date (tanpa end_date) tetap memfilter
        $startOnly = $this->actingAs($user)->get(route('ias.payments.index', [
            'start_date' => '2026-12-15',
        ]));
        $startOnly->assertStatus(200);
        $startOnly->assertSee('SMU-NEW-DATE');
        $startOnly->assertDontSee('SMU-OLD-DATE');

        // Hanya end_date (tanpa start_date) tetap memfilter
        $endOnly = $this->actingAs($user)->get(route('ias.payments.index', [
            'end_date' => '2026-12-05',
        ]));
        $endOnly->assertStatus(200);
        $endOnly->assertSee('SMU-OLD-DATE');
        $endOnly->assertDontSee('SMU-NEW-DATE');
    }
}
