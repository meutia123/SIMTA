<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'zoriaftrc@gmail.com'],
            [
                'name' => 'Zoria Fitriaca',
                'nim' => '2417020095',
                'password' => Hash::make('mhs123'),
                'role' => 'mahasiswa',
            ]
        );

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('mhs123'),
                'role' => 'mahasiswa',
            ]
        );

        $lecturers = [
            ['haditya@gmail.com', 'DOSEN001', 'Haditya Prasetyo, S.Kom, M.Kom', 'haditya123'],
            ['domi@gmail.com', 'DOSEN002', 'Domi Sepri, M.Kom', 'domi123'],
            ['mhd@gmail.com', 'DOSEN003', 'MHD ADHITIYA OKTA RIYANDI', 'mhd123'],
            ['yaslinda@gmail.com', 'DOSEN004', 'Dr. Yaslinda Lizar, S.Si., M.Kom.', 'yaslinda123'],
            ['syaflan@gmail.com', 'DOSEN005', 'Syaflan Sandi Harta Putra, S.Pd, M.Kom', 'syaflan123'],
            ['raju@gmail.com', 'DOSEN006', 'Raju Wandira, M.Kom', 'raju123'],
            ['novia@gmail.com', 'DOSEN007', 'Novia Lestari, M.Kom', 'novia123'],
            ['ozzy@gmail.com', 'DOSEN008', 'Ozzy Secio Riza, M.Kom', 'ozzy123'],
        ];

        foreach ($lecturers as [$email, $nim, $name, $password]) {
            $lecturer = User::firstOrNew(['nim' => $nim]);
            $lecturer->fill([
                'name' => $name,
                'email' => $email,
                'role' => 'dosen',
            ]);
            $lecturer->password = Hash::make($password);

            $lecturer->save();
        }

        User::updateOrCreate(
            ['email' => 'tu@example.com'],
            [
                'name' => 'Staff TU',
                'nim' => 'TU001',
                'password' => Hash::make('tu123'),
                'role' => 'tu',
            ]
        );

        User::updateOrCreate(
            ['email' => 'prodi@example.com'],
            [
                'name' => 'Kordinator Prodi',
                'nim' => 'PRODI001',
                'password' => Hash::make('prodi123'),
                'role' => 'prodi',
            ]
        );
    }
}
