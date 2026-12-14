<?php

namespace Database\Seeders;

use App\Models\Jadwal;
use App\Models\Pengumuman;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::updateOrCreate(
            ['email' => 'zoriaftrc@gmail.com'],
            [
                'name' => 'Zoria Fitriaca',
                'nim' => '2417020095',
                'password' => Hash::make('mhs123'),
                'role' => 'mahasiswa',
                'angkatan' => 2024,
                'program_studi' => 'Sistem Informasi',
                'no_hp' => '081373349490',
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
                'name' => 'Koordinator Prodi',
                'nim' => 'PRODI001',
                'password' => Hash::make('prodi123'),
                'role' => 'prodi',
            ]
        );

        $advisorOne = User::where('nim', 'DOSEN001')->first();
        $advisorTwo = User::where('nim', 'DOSEN002')->first();

        $demoStudents = [
            ['difa@example.com', '2417020001', 'Difa Febi Ayu', 'Disetujui', 'Analisis Kepuasan Pengguna Sistem Akademik Berbasis Aplikasi Web', 'Analisis Sistem Informasi'],
            ['nadia@example.com', '2417020002', 'Nadia Putri', 'Menunggu', 'Aplikasi Kasir Berbasis Web untuk UMKM', 'Sistem Informasi'],
            ['meutia@example.com', '2417020003', 'Meutia Sandrina', 'Perlu Perbaikan', 'Sistem Pendukung Keputusan Penentuan Dosen Pembimbing', 'Sistem Pendukung Keputusan'],
            ['elva@example.com', '2417020004', 'Elva Fitri', 'Menunggu', 'Sistem Informasi Pengelolaan Kegiatan Kelompok Mahasiswa Berbasis Web', 'Sistem Informasi'],
        ];

        foreach ($demoStudents as [$email, $nim, $name, $status, $judul, $topik]) {
            $demo = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'nim' => $nim,
                    'password' => Hash::make('mhs123'),
                    'role' => 'mahasiswa',
                    'angkatan' => 2024,
                    'program_studi' => 'Sistem Informasi',
                ]
            );

            TugasAkhir::updateOrCreate(
                ['user_id' => $demo->id],
                [
                    'judul' => $judul,
                    'topik' => $topik,
                    'deskripsi' => 'Pengembangan sistem yang mendukung proses akademik dan pengelolaan data secara terintegrasi.',
                    'calon_dosen_1' => $advisorOne?->id,
                    'calon_dosen_2' => $advisorTwo?->id,
                    'calon_dosen_3' => User::where('nim', 'DOSEN003')->value('id'),
                    'dosen_pembimbing_1' => $status === 'Disetujui' ? $advisorOne?->id : null,
                    'dosen_pembimbing_2' => $status === 'Disetujui' ? $advisorTwo?->id : null,
                    'status' => $status,
                    'catatan_prodi' => $status === 'Perlu Perbaikan'
                        ? 'Perjelas batasan masalah dan tambahkan rancangan basis data pada proposal.'
                        : null,
                ]
            );
        }

        $thesis = TugasAkhir::updateOrCreate(
            ['user_id' => $student->id],
            [
                'judul' => 'Pengembangan Sistem Informasi Manajemen Tugas Akhir Berbasis Web',
                'topik' => 'Sistem Informasi',
                'deskripsi' => 'Aplikasi untuk mengelola pengajuan judul, dosen pembimbing, Seminar Proposal, Sidang, dokumen, jadwal, dan nilai tugas akhir secara terintegrasi.',
                'calon_dosen_1' => $advisorOne?->id,
                'calon_dosen_2' => $advisorTwo?->id,
                'calon_dosen_3' => User::where('nim', 'DOSEN003')->value('id'),
                'dosen_pembimbing_1' => $advisorOne?->id,
                'dosen_pembimbing_2' => $advisorTwo?->id,
                'status' => 'Disetujui',
                'catatan_prodi' => 'Judul telah disetujui dan pembimbing dapat ditetapkan.',
            ]
        );

        Jadwal::updateOrCreate(
            [
                'user_id' => $student->id,
                'tugas_akhir_id' => $thesis->id,
                'jenis' => 'sempro',
            ],
            [
                'waktu' => now()->addDays(3)->setTime(10, 0),
                'lokasi' => 'Ruang Seminar 1',
                'dosen_penguji' => 'Haditya Prasetyo, S.Kom, M.Kom / Domi Sepri, M.Kom',
                'status' => 'terjadwal',
                'catatan' => 'DEMO: Jadwal Seminar Proposal yang terintegrasi dengan tugas akhir.',
            ]
        );

        $nadia = User::where('nim', '2417020002')->first();
        $nadiaThesis = $nadia ? TugasAkhir::where('user_id', $nadia->id)->latest()->first() : null;
        if ($nadiaThesis) {
            Jadwal::updateOrCreate(
                ['user_id' => $nadia->id, 'tugas_akhir_id' => $nadiaThesis->id, 'jenis' => 'sempro'],
                [
                    'waktu' => now()->addDays(5)->setTime(9, 0),
                    'lokasi' => 'Ruang Seminar 2',
                    'dosen_penguji' => 'Yaslinda Lizar, S.Si., M.Kom. / Raju Wandira, M.Kom',
                    'status' => 'menunggu',
                    'catatan' => 'Pendaftaran menunggu penjadwalan oleh Prodi.',
                ]
            );
        }

        $difa = User::where('nim', '2417020001')->first();
        $difaThesis = $difa ? TugasAkhir::where('user_id', $difa->id)->latest()->first() : null;
        if ($difaThesis) {
            Jadwal::updateOrCreate(
                ['user_id' => $difa->id, 'tugas_akhir_id' => $difaThesis->id, 'jenis' => 'sempro'],
                [
                    'waktu' => now()->subDays(14)->setTime(9, 0),
                    'lokasi' => 'Ruang Seminar 1',
                    'dosen_penguji' => 'Haditya Prasetyo, S.Kom, M.Kom. / Domi Sepri, M.Kom',
                    'status' => 'selesai',
                    'nilai' => 88,
                    'hasil' => 'Lulus',
                    'status_validasi_nilai' => 'tervalidasi',
                ]
            );
            Jadwal::updateOrCreate(
                ['user_id' => $difa->id, 'tugas_akhir_id' => $difaThesis->id, 'jenis' => 'sidang'],
                [
                    'waktu' => now()->addDays(12)->setTime(13, 0),
                    'lokasi' => 'Ruang Sidang',
                    'dosen_penguji' => 'Yaslinda Lizar, S.Si., M.Kom. / Novia Lestari, M.Kom',
                    'status' => 'terjadwal',
                    'catatan' => 'Jadwal Sidang/Komprehensif terintegrasi dengan tugas akhir.',
                ]
            );
        }

        Pengumuman::firstOrCreate(
            ['judul' => 'Pendaftaran Seminar Proposal Dibuka'],
            [
                'isi' => 'Mahasiswa dapat melengkapi persyaratan Seminar Proposal setelah judul disetujui dan pembimbing ditetapkan.',
                'user_id' => User::where('nim', 'PRODI001')->value('id'),
            ]
        );
    }
}
