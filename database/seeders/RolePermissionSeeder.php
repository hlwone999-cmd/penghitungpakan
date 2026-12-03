<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /** Daftar permission per modul (NF-03, Core Feature 12). */
    public const PERMISSIONS = [
        'data.lihat' => 'Melihat data referensi (bahan, ternak, kebutuhan)',
        'data.kelola' => 'Menambah/mengubah/menghapus data master',
        'data.verifikasi' => 'Memverifikasi data nutrisi terhadap sumber',
        'formulasi.simulasi' => 'Menjalankan simulasi formulasi (LP & Trial)',
        'formulasi.simpan' => 'Menyimpan formulasi ke riwayat',
        'formulasi.hapus' => 'Menghapus formulasi',
        'formulasi.lihat-semua' => 'Melihat formulasi seluruh pengguna',
        'laporan.export' => 'Export laporan PDF/Excel',
        'pengguna.kelola' => 'Mengelola pengguna & peran',
        'audit.lihat' => 'Melihat log aktivitas',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        foreach (array_keys(self::PERMISSIONS) as $p) {
            Permission::findOrCreate($p, 'web');
        }

        Role::findOrCreate('admin', 'web')->syncPermissions(array_keys(self::PERMISSIONS));
        Role::findOrCreate('nutrisionis', 'web')->syncPermissions([
            'data.lihat', 'data.kelola', 'data.verifikasi', 'formulasi.simulasi', 'formulasi.simpan', 'formulasi.hapus', 'laporan.export',
        ]);
        Role::findOrCreate('mahasiswa', 'web')->syncPermissions(['data.lihat', 'formulasi.simulasi']);
    }
}
