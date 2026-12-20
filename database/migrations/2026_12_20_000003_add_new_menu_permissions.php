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
        $definitions = [
            [
                'slug' => 'invoices.unpaid',
                'name' => 'Menu Nota Belum Terbayar',
                'group' => 'Nota Belum Terbayar',
                'description' => 'Mengakses menu Nota Belum Terbayar untuk memantau dan melunasi nota yang belum lunas',
                'roles' => ['admin', 'keuangan'],
            ],
            [
                'slug' => 'worksheets.unpaid_ias',
                'name' => 'Menu LK Belum Bayar ke IAS',
                'group' => 'LK Belum Bayar ke IAS',
                'description' => 'Mengakses daftar lembar kerja yang belum memiliki sinkronisasi pembayaran berhasil ke IAS',
                'roles' => ['admin', 'operasional', 'keuangan'],
            ],
            [
                'slug' => 'costs.view',
                'name' => 'Lihat Data Cost',
                'group' => 'Biaya Operasional (Cost)',
                'description' => 'Melihat daftar biaya operasional tambahan (Cost)',
                'roles' => ['admin', 'keuangan'],
            ],
            [
                'slug' => 'costs.create',
                'name' => 'Tambah Data Cost',
                'group' => 'Biaya Operasional (Cost)',
                'description' => 'Menambahkan catatan biaya operasional baru (Cost)',
                'roles' => ['admin', 'keuangan'],
            ],
            [
                'slug' => 'costs.edit',
                'name' => 'Edit Data Cost',
                'group' => 'Biaya Operasional (Cost)',
                'description' => 'Mengubah catatan biaya operasional (Cost)',
                'roles' => ['admin', 'keuangan'],
            ],
            [
                'slug' => 'costs.delete',
                'name' => 'Hapus Data Cost',
                'group' => 'Biaya Operasional (Cost)',
                'description' => 'Menghapus catatan biaya operasional (Cost)',
                'roles' => ['admin', 'keuangan'],
            ],
        ];

        foreach ($definitions as $def) {
            $perm = Permission::firstOrCreate(
                ['slug' => $def['slug']],
                [
                    'name' => $def['name'],
                    'group' => $def['group'],
                    'description' => $def['description'],
                ]
            );
            $perm->update([
                'name' => $def['name'],
                'group' => $def['group'],
                'description' => $def['description'],
            ]);

            $roles = Role::whereIn('slug', $def['roles'])->get();
            foreach ($roles as $role) {
                $role->permissions()->syncWithoutDetaching([$perm->id]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $slugs = [
            'invoices.unpaid',
            'worksheets.unpaid_ias',
            'costs.view',
            'costs.create',
            'costs.edit',
            'costs.delete',
        ];

        $perms = Permission::whereIn('slug', $slugs)->get();
        foreach ($perms as $perm) {
            DB::table('role_permission')->where('permission_id', $perm->id)->delete();
            $perm->delete();
        }
    }
};
