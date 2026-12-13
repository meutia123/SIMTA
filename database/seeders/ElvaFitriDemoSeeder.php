<?php

namespace Database\Seeders;

use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ElvaFitriDemoSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::updateOrCreate(
            ['email' => 'elva@example.com'],
            [
                'name' => 'Elva Fitri',
                'nim' => '2417020004',
                'password' => Hash::make('mhs123'),
                'role' => 'mahasiswa',
                'angkatan' => 2024,
                'program_studi' => 'Sistem Informasi',
            ]
        );

        $advisors = User::where('role', 'dosen')
            ->orderBy('id')
            ->limit(3)
            ->pluck('id');

        TugasAkhir::updateOrCreate(
            ['user_id' => $student->id],
            [
                'judul' => 'Sistem Informasi Pengelolaan Kegiatan Kelompok Mahasiswa Berbasis Web',
                'topik' => 'Sistem Informasi',
                'deskripsi' => 'Pengembangan sistem informasi untuk membantu pencatatan kegiatan dan koordinasi kelompok mahasiswa.',
                'calon_dosen_1' => $advisors->get(0),
                'calon_dosen_2' => $advisors->get(1),
                'calon_dosen_3' => $advisors->get(2),
                'status' => 'Menunggu',
                'catatan_prodi' => null,
            ]
        );
    }
}
