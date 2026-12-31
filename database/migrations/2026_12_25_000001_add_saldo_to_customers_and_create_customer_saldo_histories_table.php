<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'saldo')) {
                $table->decimal('saldo', 15, 2)->default(0)->after('roundup_active');
            }
        });

        if (!Schema::hasTable('customer_saldo_histories')) {
            Schema::create('customer_saldo_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->date('tanggal');
                $table->string('tipe', 10); // masuk | keluar
                $table->decimal('jumlah', 15, 2);
                $table->decimal('saldo_awal', 15, 2)->default(0);
                $table->decimal('saldo_akhir', 15, 2)->default(0);
                $table->string('sumber', 50)->nullable(); // kelebihan_pembayaran, pembayaran_piutang, pembatalan_nota, dll.
                $table->string('referensi', 100)->nullable();
                $table->text('keterangan')->nullable();
                $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['customer_id', 'tanggal']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_saldo_histories');

        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'saldo')) {
                $table->dropColumn('saldo');
            }
        });
    }
};
