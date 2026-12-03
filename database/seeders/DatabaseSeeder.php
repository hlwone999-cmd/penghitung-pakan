<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            ReferensiSeeder::class,
            MasterNutrisiSeeder::class,
            BahanPakanSeeder::class,
            TernakSeeder::class,
            P3ubSeeder::class,
        ]);

        // Akun demo — GANTI password setelah instalasi.
        foreach ([
            ['Administrator', 'admin@feedformulation.test', 'admin'],
            ['Nutrisionis Demo', 'nutrisionis@feedformulation.test', 'nutrisionis'],
            ['Mahasiswa Demo', 'mahasiswa@feedformulation.test', 'mahasiswa'],
        ] as [$name, $email, $role]) {
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'password',
                'email_verified_at' => now(),
            ]);
            $user->syncRoles([$role]);
        }
    }
}
