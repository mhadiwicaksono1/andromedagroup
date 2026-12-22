<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ias_payments', function (Blueprint $table) {
            $table->text('note')->nullable()->after('nomor_nota');
        });

        $permission = Permission::firstOrCreate(
            ['slug' => 'ias_payments.note'],
            [
                'name' => 'Isi / Edit Note Pembayaran IAS',
                'group' => 'Pembayaran IAS',
                'description' => 'Mengisi dan mengubah note pada daftar pembayaran ke IAS',
            ]
        );
        $permission->update([
            'name' => 'Isi / Edit Note Pembayaran IAS',
            'group' => 'Pembayaran IAS',
            'description' => 'Mengisi dan mengubah note pada daftar pembayaran ke IAS',
        ]);

        $roles = Role::whereIn('slug', ['admin', 'keuangan'])->get();
        foreach ($roles as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permission = Permission::where('slug', 'ias_payments.note')->first();
        if ($permission) {
            DB::table('role_permission')->where('permission_id', $permission->id)->delete();
            $permission->delete();
        }

        Schema::table('ias_payments', function (Blueprint $table) {
            $table->dropColumn('note');
        });
    }
};
