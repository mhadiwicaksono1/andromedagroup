<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permission = Permission::firstOrCreate(
            ['slug' => 'customers.saldo'],
            [
                'name' => 'Kelola Saldo Customer (Tambah Saldo)',
                'group' => 'Master Customer',
                'description' => 'Menambahkan saldo manual (deposit / top-up) pada customer',
            ]
        );
        $permission->update([
            'name' => 'Kelola Saldo Customer (Tambah Saldo)',
            'group' => 'Master Customer',
            'description' => 'Menambahkan saldo manual (deposit / top-up) pada customer',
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
        $permission = Permission::where('slug', 'customers.saldo')->first();
        if ($permission) {
            DB::table('role_permission')->where('permission_id', $permission->id)->delete();
            $permission->delete();
        }
    }
};
