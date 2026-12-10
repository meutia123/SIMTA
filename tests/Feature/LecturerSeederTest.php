<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LecturerSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_sets_demo_passwords_for_all_lecturer_accounts(): void
    {
        $existing = User::create([
            'name' => 'Nama Lama',
            'email' => 'dosen@example.com',
            'nim' => 'DOSEN001',
            'password' => Hash::make('keep-this-password'),
            'role' => 'dosen',
        ]);
        $seeder = new \Database\Seeders\DatabaseSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(8, User::where('role', 'dosen')->count());
        $this->assertDatabaseHas('users', [
            'email' => 'haditya@gmail.com',
            'name' => 'Haditya Prasetyo, S.Kom, M.Kom',
        ]);

        $demoAccounts = [
            'DOSEN001' => ['Haditya Prasetyo, S.Kom, M.Kom', 'haditya123'],
            'DOSEN002' => ['Domi Sepri, M.Kom', 'domi123'],
            'DOSEN003' => ['MHD ADHITIYA OKTA RIYANDI', 'mhd123'],
            'DOSEN004' => ['Dr. Yaslinda Lizar, S.Si., M.Kom.', 'yaslinda123'],
            'DOSEN005' => ['Syaflan Sandi Harta Putra, S.Pd, M.Kom', 'syaflan123'],
            'DOSEN006' => ['Raju Wandira, M.Kom', 'raju123'],
            'DOSEN007' => ['Novia Lestari, M.Kom', 'novia123'],
            'DOSEN008' => ['Ozzy Secio Riza, M.Kom', 'ozzy123'],
        ];

        foreach ($demoAccounts as $nim => [$name, $password]) {
            $lecturer = User::where('nim', $nim)->firstOrFail();
            $this->assertSame($name, $lecturer->name);
            $this->assertTrue(Hash::check($password, $lecturer->password));
            $this->assertDatabaseHas('users', [
                'name' => $name,
                'role' => 'dosen',
            ]);
        }
    }
}
