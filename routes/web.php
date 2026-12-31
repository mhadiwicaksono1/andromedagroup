<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CargoDashboardController;
use App\Http\Controllers\CostController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\IasPaymentController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorksheetController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected Cargo & ERP Routes
Route::middleware(['auth'])->group(function () {
    // Tahap 1: Dashboard
    Route::get('/', [CargoDashboardController::class, 'index'])->name('cargo.dashboard');

    // Tahap 2: Master Customer
    // History saldo customer (didefinisikan sebelum /customers/{customer} agar tidak tertangkap route model binding)
    Route::get('/customers/history', [CustomerController::class, 'history'])
        ->middleware('permission:customers.view')
        ->name('customers.history');

    Route::prefix('customers')->name('customers.')->group(function () {
        Route::middleware(['permission:customers.create'])->group(function () {
            Route::get('/create', [CustomerController::class, 'create'])->name('create');
            Route::post('/', [CustomerController::class, 'store'])->name('store');
        });

        Route::middleware(['permission:customers.view'])->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::get('/{customer}', [CustomerController::class, 'show'])->name('show');
            Route::get('/{customer}/statement', [CustomerController::class, 'statement'])->name('statement');
        });

        Route::middleware(['permission:customers.edit'])->group(function () {
            Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit');
            Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
            Route::patch('/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('toggleStatus');
        });

        Route::middleware(['permission:customers.delete'])->group(function () {
            Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy');
        });

        // Tambah saldo manual customer (deposit / top-up)
        Route::middleware(['permission:customers.saldo'])->group(function () {
            Route::post('/{customer}/saldo', [CustomerController::class, 'addSaldo'])->name('saldo.add');
        });
    });

    // API endpoint for dynamic Invoice creation & Payment allocation (fetch debt & unbilled worksheets)
    Route::get('/api/customers/{customer}/debt', [CustomerController::class, 'apiDebt'])->name('api.customers.debt');

    // Tahap 3: Lembar Kerja (Job Order SMU)
    Route::prefix('worksheets')->name('worksheets.')->group(function () {
        // Tindakan operasional kargo (Create & Store) - Berbasis Izin Dinamis
        Route::middleware(['permission:worksheets.create'])->group(function () {
            Route::get('/create', [WorksheetController::class, 'create'])->name('create');
            Route::post('/', [WorksheetController::class, 'store'])->name('store');
        });

        Route::get('/unbilled', [WorksheetController::class, 'unbilled'])
            ->middleware('permission:worksheets.unbilled')
            ->name('unbilled');

        Route::get('/unpaid-ias', [WorksheetController::class, 'unpaidIas'])
            ->middleware('permission:worksheets.unpaid_ias')
            ->name('unpaid_ias');

        Route::middleware(['permission:worksheets.view'])->group(function () {
            Route::get('/', [WorksheetController::class, 'index'])->name('index');
            Route::get('/{worksheet}', [WorksheetController::class, 'show'])->name('show');
        });

        // Tindakan edit, update status, dan hapus lembar kerja - Berbasis Izin Dinamis
        Route::middleware(['permission:worksheets.edit,worksheets.status,worksheets.delete'])->group(function () {
            Route::get('/{worksheet}/edit', [WorksheetController::class, 'edit'])->name('edit');
            Route::put('/{worksheet}', [WorksheetController::class, 'update'])->name('update');
            Route::patch('/{worksheet}/status', [WorksheetController::class, 'updateStatus'])->name('updateStatus');
            Route::delete('/{worksheet}', [WorksheetController::class, 'destroy'])->name('destroy');
        });
    });

    // Tahap 4: Pembuatan Nota & Piutang (Invoice) - Berbasis Izin Dinamis
    Route::get('/invoices/unpaid', [InvoiceController::class, 'unpaid'])
        ->middleware('permission:invoices.unpaid')
        ->name('invoices.unpaid');

    Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'storeForInvoice'])
        ->middleware('permission:invoices.view,invoices.unpaid,payments.create')
        ->name('invoices.payments.store');

    // Bayar piutang customer (tanpa memilih nota) dari menu Nota Belum Terbayar
    Route::post('/invoices/unpaid/{customer}/pay', [PaymentController::class, 'storeForCustomer'])
        ->middleware('permission:invoices.view,invoices.unpaid,payments.create')
        ->name('invoices.unpaid.pay');

    Route::middleware(['permission:invoices.view'])->prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('index');
        Route::get('/create', [InvoiceController::class, 'create'])->name('create');
        Route::post('/', [InvoiceController::class, 'store'])->name('store');
        Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show')->withTrashed();
        Route::get('/{invoice}/print', [InvoiceController::class, 'print'])->name('print')->withTrashed();
        Route::delete('/{invoice}', [InvoiceController::class, 'destroy'])->name('destroy');
    });

    // Tahap 4.5: Penerimaan Pembayaran Customer (Kas & Bank Masuk) - Berbasis Izin Dinamis
    Route::middleware(['permission:payments.view'])->prefix('payments')->name('payments.')->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::get('/create', [PaymentController::class, 'create'])->name('create');
        Route::post('/', [PaymentController::class, 'store'])->name('store');
        Route::get('/{payment}', [PaymentController::class, 'show'])->name('show');
        Route::get('/{payment}/print', [PaymentController::class, 'print'])->name('print');
        Route::delete('/{payment}', [PaymentController::class, 'destroy'])->name('destroy');
    });

    // Tahap 4.8: Pembayaran ke IAS & Import CSV - Berbasis Izin Dinamis
    Route::middleware(['permission:ias_payments.view'])->prefix('ias-payments')->name('ias.payments.')->group(function () {
        Route::get('/', [IasPaymentController::class, 'index'])->name('index');
        Route::get('/create', [IasPaymentController::class, 'create'])->name('create');
        Route::post('/', [IasPaymentController::class, 'store'])->name('store');
        Route::post('/import', [IasPaymentController::class, 'import'])->name('import');
        Route::get('/template', [IasPaymentController::class, 'downloadTemplate'])->name('template');
        Route::delete('/{iasPayment}', [IasPaymentController::class, 'destroy'])->name('destroy');
    });

    // Update inline note on IAS payment (permission: ias_payments.note)
    Route::patch('/ias-payments/{iasPayment}/note', [IasPaymentController::class, 'updateNote'])
        ->middleware('permission:ias_payments.note')
        ->name('ias.payments.updateNote');

    // Tahap 5: Laporan & Monitoring
    Route::prefix('reports')->name('reports.')->group(function () {
        // Laporan Lembar Kerja (Bisa diakses pengguna dengan izin laporan lembar kerja)
        Route::get('/worksheets', [ReportController::class, 'worksheets'])->name('worksheets');
        Route::get('/worksheets/print', [ReportController::class, 'printWorksheets'])->name('worksheets.print');

        // Laporan Keuangan, Piutang & Laba Rugi - Berbasis Izin Dinamis
        Route::middleware(['permission:reports.invoices,reports.receivables,reports.profit_loss'])->group(function () {
            Route::get('/invoices', [ReportController::class, 'invoices'])->name('invoices');
            Route::get('/invoices/print', [ReportController::class, 'printInvoices'])->name('invoices.print');
            Route::get('/receivables', [ReportController::class, 'receivables'])->name('receivables');
            Route::get('/receivables/print', [ReportController::class, 'printReceivables'])->name('receivables.print');
            Route::get('/profit-loss', [ReportController::class, 'profitLoss'])->name('profit_loss');
            Route::get('/profit-loss/print', [ReportController::class, 'printProfitLoss'])->name('profit_loss.print');
            Route::get('/daily-performance', [ReportController::class, 'dailyPerformance'])->name('daily_performance');
            Route::get('/daily-performance/print', [ReportController::class, 'printDailyPerformance'])->name('daily_performance.print');
            Route::get('/daily-performance/export', [ReportController::class, 'exportDailyPerformance'])->name('daily_performance.export');
        });
    });

    // Tahap 5.5: Biaya Operasional (Cost) - Berbasis Izin Dinamis
    Route::prefix('costs')->name('costs.')->group(function () {
        Route::middleware(['permission:costs.create'])->group(function () {
            Route::get('/create', [CostController::class, 'create'])->name('create');
            Route::post('/', [CostController::class, 'store'])->name('store');
        });

        Route::middleware(['permission:costs.view'])->group(function () {
            Route::get('/', [CostController::class, 'index'])->name('index');
        });

        Route::middleware(['permission:costs.edit'])->group(function () {
            Route::get('/{cost}/edit', [CostController::class, 'edit'])->name('edit');
            Route::put('/{cost}', [CostController::class, 'update'])->name('update');
        });

        Route::middleware(['permission:costs.delete'])->group(function () {
            Route::delete('/{cost}', [CostController::class, 'destroy'])->name('destroy');
        });
    });

    // Tahap 6: Pengaturan & Sistem (Manajemen Pengguna & Hak Akses Role)
    Route::middleware(['permission:users.manage'])->group(function () {
        Route::resource('users', UserController::class);
    });

    Route::middleware(['permission:roles.manage'])->group(function () {
        Route::resource('roles', RoleController::class);
    });
});
