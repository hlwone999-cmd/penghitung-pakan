<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        'lihat data referensi' => 'Melihat database bahan pakan, ternak, kebutuhan & referensi',
        'kelola data master' => 'Tambah/ubah/hapus bahan pakan, nutrisi, ternak, kebutuhan, referensi',
        'verifikasi data' => 'Menandai data nutrisi/kebutuhan sebagai terverifikasi',
        'jalankan simulasi' => 'Menjalankan LP & Trial and Error di workspace',
        'simpan formulasi' => 'Menyimpan formulasi beserta snapshot',
        'lihat riwayat formulasi' => 'Melihat riwayat formulasi milik sendiri',
        'lihat semua formulasi' => 'Melihat formulasi semua pengguna',
        'hapus formulasi' => 'Menghapus formulasi',
        'ekspor laporan' => 'Ekspor PDF & Excel',
        'kelola pengguna' => 'Mengelola akun & peran pengguna',
        'kelola peran' => 'Membuat peran kustom & mengatur hak akses',
        'lihat audit log' => 'Melihat log aktivitas',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (array_keys(self::PERMISSIONS) as $p) {
            Permission::findOrCreate($p, 'web');
        }

        Role::findOrCreate('admin', 'web')->syncPermissions(array_keys(self::PERMISSIONS));
        Role::findOrCreate('nutrisionis', 'web')->syncPermissions([
            'lihat data referensi', 'kelola data master', 'verifikasi data', 'jalankan simulasi', 'simpan formulasi',
            'lihat riwayat formulasi', 'hapus formulasi', 'ekspor laporan',
        ]);
        Role::findOrCreate('mahasiswa', 'web')->syncPermissions([
            'lihat data referensi', 'jalankan simulasi',
        ]);
    }
}
