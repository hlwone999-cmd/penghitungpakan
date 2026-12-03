<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Administrator', 'email' => 'admin@feedformulation.test', 'role' => 'admin'],
            ['name' => 'Nutrisionis Kelompok 7', 'email' => 'nutrisionis@feedformulation.test', 'role' => 'nutrisionis'],
            ['name' => 'Mahasiswa Praktikan', 'email' => 'mahasiswa@feedformulation.test', 'role' => 'mahasiswa'],
        ];
        foreach ($users as $u) {
            $user = User::updateOrCreate(['email' => $u['email']], [
                'name' => $u['name'], 'password' => 'password', 'institusi' => 'Fakultas Peternakan, Universitas Brawijaya',
                'aktif' => true, 'email_verified_at' => now(),
            ]);
            $user->syncRoles([$u['role']]);
        }
    }
}
