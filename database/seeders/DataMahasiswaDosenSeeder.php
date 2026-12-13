<?php

namespace Database\Seeders;

use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DataMahasiswaDosenSeeder extends Seeder
{
    private const DEMO_DESCRIPTION =
        'DATA DEMO SIMTA untuk pengujian dashboard. Bukan data akademik resmi.';

    private const DEFAULT_STUDENT_PASSWORD = 'mhs123';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'Seeder data demo hanya boleh dijalankan pada environment local/testing.'
            );
        }

        DB::transaction(function (): void {
            // Menggunakan akun dosen yang sudah ada. Tidak membuat atau mengubah akun dosen.
            $lecturers = [
                'haditya' => $this->findLecturer('haditya@gmail.com'),
                'domi' => $this->findLecturer('domi@gmail.com'),
                'mhd' => $this->findLecturer('mhd@gmail.com'),
                'yaslinda' => $this->findLecturer('yaslinda@gmail.com'),
                'syaflan' => $this->findLecturer('syaflan@gmail.com'),
                'raju' => $this->findLecturer('raju@gmail.com'),
                'novia' => $this->findLecturer('novia@gmail.com'),
                'ozzy' => $this->findLecturer('ozzy@gmail.com'),
            ];

            // Zoria Fitriaca sudah terdaftar dan memiliki pembimbing Haditya serta Domi.
            // Data Zoria dan Test User tidak diubah.

            $students = [
                [
                    'nim' => '2417020076',
                    'name' => 'Dia Febi Ayu',
                    'email' => 'diafebi@gmail.com',
                    'title' => 'Perancangan Sistem Informasi Monitoring Tugas Akhir Berbasis Web',
                    'topic' => 'Sistem Informasi',
                    'supervisor_1' => $lecturers['mhd']->id,
                    'supervisor_2' => $lecturers['yaslinda']->id,
                ],
                [
                    'nim' => '2417020058',
                    'name' => 'Elva Fitri',
                    'email' => 'elva@gmail.com',
                    'title' => 'Analisis Usability Sistem Informasi Akademik Menggunakan System Usability Scale',
                    'topic' => 'Usability Sistem Informasi',
                    'supervisor_1' => $lecturers['syaflan']->id,
                    'supervisor_2' => $lecturers['raju']->id,
                ],
                [
                    'nim' => '2417020096',
                    'name' => 'Meutia Sandrina',
                    'email' => 'meutia@gmail.com',
                    'title' => 'Implementasi Sistem Pendukung Keputusan Penentuan Penerima Beasiswa',
                    'topic' => 'Sistem Pendukung Keputusan',
                    'supervisor_1' => $lecturers['novia']->id,
                    'supervisor_2' => $lecturers['ozzy']->id,
                ],
            ];

            foreach ($students as $data) {
                $student = $this->findOrCreateStudent($data);

                // Jangan menimpa tugas akhir yang sudah ada.
                $task = TugasAkhir::where('user_id', $student->id)->first();

                if (! $task) {
                    TugasAkhir::create([
                        'user_id' => $student->id,
                        'judul' => $data['title'],
                        'deskripsi' => self::DEMO_DESCRIPTION,
                        'topik' => $data['topic'],
                        'status' => 'Disetujui',
                        'dosen_pembimbing_1' => $data['supervisor_1'],
                        'dosen_pembimbing_2' => $data['supervisor_2'],
                    ]);
                }
            }
        });

        $this->command?->info('Selesai. Akun mahasiswa demo dibuat/diperbarui.');
        $this->command?->info('Akun dosen, Zoria Fitriaca, Test User, dan tugas akhir lama tidak diubah.');
        $this->command?->info('Password awal mahasiswa baru: mhs123');
    }

    private function findLecturer(string $email): User
    {
        $lecturer = User::where('email', $email)
            ->where('role', 'dosen')
            ->first();

        if (! $lecturer) {
            throw new RuntimeException(
                "Akun dosen dengan email {$email} tidak ditemukan. Tidak ada data yang ditambahkan."
            );
        }

        return $lecturer;
    }

    private function findOrCreateStudent(array $data): User
    {
        $existing = User::where('nim', $data['nim'])->first();

        if ($existing && $existing->role !== 'mahasiswa') {
            throw new RuntimeException(
                "NIM {$data['nim']} sudah dipakai akun non-mahasiswa. Periksa data terlebih dahulu."
            );
        }

        $emailOwner = User::where('email', $data['email'])->first();

        if ($emailOwner && (! $existing || $emailOwner->id !== $existing->id)) {
            throw new RuntimeException(
                "Email {$data['email']} sudah dipakai akun lain. Tidak ada akun yang ditimpa."
            );
        }

        if ($existing) {
            // Hanya memperbarui email dan password untuk tiga NIM mahasiswa yang ditentukan.
            // Nama, NIM, role, data profil, dan akun dosen tidak diubah.
            $existing->forceFill([
                'email' => $data['email'],
                'password' => Hash::make(self::DEFAULT_STUDENT_PASSWORD),
            ])->save();

            return $existing;
        }

        return User::create([
            'name' => $data['name'],
            'nim' => $data['nim'],
            'email' => $data['email'],
            'password' => Hash::make(self::DEFAULT_STUDENT_PASSWORD),
            'role' => 'mahasiswa',
            'angkatan' => 2024,
            'program_studi' => 'Sistem Informasi',
            'no_hp' => null,
        ]);
    }
}
