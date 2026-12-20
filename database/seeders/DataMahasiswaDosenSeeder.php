<?php

namespace Database\Seeders;

use App\Models\Jadwal;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DataMahasiswaDosenSeeder extends Seeder
{
    private const DEFAULT_STUDENT_PASSWORD = 'mhs123';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'Seeder data demo hanya boleh dijalankan pada environment local/testing.'
            );
        }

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

        $completedSempro = [
            'status' => 'selesai',
            'waktu' => now()->subMonths(2)->setTime(9, 0),
            'lokasi' => 'Ruang Seminar 2',
            'nilai' => 85,
            'hasil' => 'Lulus',
            'status_validasi_nilai' => 'tervalidasi',
        ];
        $waitingExam = [
            'status' => 'menunggu',
            'waktu' => null,
            'lokasi' => null,
            'nilai' => null,
            'hasil' => null,
            'status_validasi_nilai' => null,
        ];
        $ungradedSempro = [
            'status' => 'selesai',
            'waktu' => now()->subDay()->setTime(9, 0),
            'lokasi' => 'Ruang Seminar 1',
            'nilai' => null,
            'hasil' => null,
            'status_validasi_nilai' => null,
        ];
        $completedSidang = [
            'status' => 'selesai',
            'waktu' => now()->subMonth()->setTime(9, 0),
            'lokasi' => 'Ruang Sidang 1',
            'nilai' => 88,
            'hasil' => 'Lulus',
            'status_validasi_nilai' => 'tervalidasi',
        ];

        $students = [
            [
                'nim' => '2417020076',
                'name' => 'Dia Febi Ayu',
                'email' => 'diafebi@gmail.com',
                'title' => 'Perancangan Sistem Informasi Monitoring Tugas Akhir Berbasis Web',
                'topic' => 'Sistem Informasi',
                'supervisors' => ['haditya', 'domi'],
                'sk_pembimbing' => true,
                'sempro' => $ungradedSempro,
                'sidang' => null,
            ],
            [
                'nim' => '2417020096',
                'name' => 'Meutia Sandrina',
                'email' => 'meutiasandrina@gmail.com',
                'title' => 'Implementasi Sistem Pendukung Keputusan Penentuan Penerima Beasiswa',
                'topic' => 'Sistem Pendukung Keputusan',
                'supervisors' => ['novia', 'ozzy'],
                'sempro' => $completedSempro,
                'sidang' => null,
            ],
            [
                'nim' => '2417020058',
                'name' => 'Elva Fitri',
                'email' => 'elvafitri@gmail.com',
                'title' => 'Analisis Usability Sistem Informasi Akademik Menggunakan System Usability Scale',
                'topic' => 'Usability Sistem Informasi',
                'supervisors' => ['syaflan', 'raju'],
                'sempro' => $waitingExam,
                'sidang' => null,
            ],
            [
                'nim' => '2417020071',
                'name' => 'Suci Ramadhani',
                'email' => 'suciramadhani@gmail.com',
                'title' => 'Sistem Informasi Monitoring Tugas Akhir',
                'topic' => 'Sistem Informasi',
                'supervisors' => ['novia', 'ozzy'],
                'sempro_examiners' => ['haditya', 'mhd'],
                'sempro' => $completedSempro,
                'sidang' => $waitingExam,
            ],
            [
                'nim' => '2417020065',
                'name' => 'Mutia Handayani',
                'email' => 'mutiahandayani@gmail.com',
                'title' => 'Implementasi Aplikasi Pengelolaan Tugas Akhir',
                'topic' => 'Sistem Informasi',
                'supervisors' => ['syaflan', 'raju'],
                'sempro' => $completedSempro,
                'sidang' => $completedSidang,
            ],
        ];

        DB::transaction(function () use ($students, $lecturers): void {
            foreach ($students as $data) {
                $this->seedStudent($data, $lecturers);
            }
        });

        $this->command?->info('Lima akun mahasiswa demo dibuat/diperbarui; password masing-masing: '.self::DEFAULT_STUDENT_PASSWORD);
        foreach ($students as $student) {
            $this->command?->line($student['nim'].' | '.$student['name']);
        }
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

    private function seedStudent(array $data, array $lecturers): void
    {
        $student = User::where('nim', $data['nim'])->first();
        $emailOwner = User::where('email', $data['email'])->first();

        if (($student && $student->role !== 'mahasiswa')
            || ($emailOwner && (! $student || $emailOwner->id !== $student->id))) {
            throw new RuntimeException(
                "Email atau NIM {$data['nim']} sudah digunakan akun lain."
            );
        }

        if ($student) {
            $student->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make(self::DEFAULT_STUDENT_PASSWORD),
                'role' => 'mahasiswa',
                'angkatan' => 2024,
                'program_studi' => 'Sistem Informasi',
            ])->save();
        } else {
            $student = User::create([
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

        $supervisors = $data['supervisors'];
        $task = TugasAkhir::updateOrCreate(
            ['user_id' => $student->id],
            [
                'judul' => $data['title'],
                'deskripsi' => 'DATA DEMO SIMTA untuk pengujian tahapan mahasiswa. Bukan data akademik resmi.',
                'topik' => $data['topic'],
                'calon_dosen_1' => $supervisors ? null : $lecturers['haditya']->id,
                'calon_dosen_2' => $supervisors ? null : $lecturers['domi']->id,
                'calon_dosen_3' => $supervisors ? null : $lecturers['mhd']->id,
                'dosen_pembimbing_1' => $supervisors ? $lecturers[$supervisors[0]]->id : null,
                'dosen_pembimbing_2' => $supervisors ? $lecturers[$supervisors[1]]->id : null,
                'status' => $supervisors ? 'Disetujui' : 'Menunggu',
            ]
        );

        if ($data['sk_pembimbing'] ?? false) {
            $skPembimbing = $this->createDemoSkPembimbing(
                $student,
                $task,
                $lecturers[$supervisors[0]],
                $lecturers[$supervisors[1]]
            );
            $task->forceFill([
                'sk_pembimbing_nomor' => $skPembimbing['nomor'],
                'sk_pembimbing_tanggal' => $skPembimbing['tanggal'],
                'sk_pembimbing_file' => $skPembimbing['file'],
            ])->save();
        }

        foreach (['sempro', 'sidang'] as $jenis) {
            if ($data[$jenis] !== null) {
                $examinerKeys = $data[$jenis.'_examiners']
                    ?? ($jenis === 'sempro' ? ['mhd', 'yaslinda'] : ['haditya', 'domi']);
                $examiners = array_map(fn (string $key) => $lecturers[$key], $examinerKeys);
                $this->seedExam($student, $task, $jenis, $data[$jenis], $examiners);
            }
        }
    }

    private function seedExam(User $student, TugasAkhir $task, string $jenis, array $data, array $examiners): void
    {
        $sk = $data['status'] === 'selesai'
            ? $this->createDemoSk($student, $jenis, $data, $examiners)
            : [
                'nomor' => null,
                'tanggal' => null,
                'file' => null,
            ];
        $jadwal = Jadwal::updateOrCreate(
            ['user_id' => $student->id, 'jenis' => $jenis],
            [
                'tugas_akhir_id' => $task->id,
                ...$data,
                'dosen_penguji' => $data['status'] === 'selesai'
                    ? collect($examiners)->pluck('name')->implode('; ')
                    : null,
                'sk_tim_penguji_nomor' => $sk['nomor'],
                'sk_tim_penguji_tanggal' => $sk['tanggal'],
                'sk_tim_penguji_file' => $sk['file'],
            ]
        );

        if ($data['status'] === 'selesai') {
            $jadwal->penguji()->sync(collect($examiners)->pluck('id')->all());
        } else {
            $jadwal->penguji()->detach();
        }
    }

    private function createDemoSk(User $student, string $jenis, array $jadwal, array $examiners): array
    {
        $number = 'DEMO/SK-PENGUJI/'.strtoupper($jenis).'/'.$student->nim.'/'.now()->format('Y');
        $date = $jadwal['waktu']->copy()->subDay()->toDateString();
        $file = 'surat-keputusan/penguji/demo/sk-penguji-'.$student->nim.'-'.$jenis.'.pdf';
        $lines = [
            'SIMTA - DOKUMEN DEMO',
            'SURAT KEPUTUSAN TIM PENGUJI',
            'DEMO - BUKAN DOKUMEN RESMI',
            'Nomor: '.$number,
            'Mahasiswa: '.$student->name,
            'NIM: '.$student->nim,
            'Ujian: '.strtoupper($jenis),
            'Tanggal: '.$date,
            'Tim Penguji: '.collect($examiners)->pluck('name')->implode(', '),
        ];

        if (! Storage::disk('public')->put($file, $this->demoPdf($lines))) {
            throw new RuntimeException("File demo SK penguji {$student->nim} gagal disimpan.");
        }

        return [
            'nomor' => $number,
            'tanggal' => $date,
            'file' => $file,
        ];
    }

    private function createDemoSkPembimbing(
        User $student,
        TugasAkhir $task,
        User $supervisor1,
        User $supervisor2
    ): array {
        $number = 'DEMO/SK-PEMBIMBING/'.$student->nim.'/'.now()->format('Y');
        $date = now()->subDay()->toDateString();
        $file = 'surat-keputusan/pembimbing/demo/sk-pembimbing-'.$student->nim.'.pdf';
        $lines = [
            'SIMTA - DOKUMEN DEMO',
            'SURAT KEPUTUSAN PENETAPAN PEMBIMBING',
            'DEMO - BUKAN DOKUMEN RESMI',
            'Nomor: '.$number,
            'Mahasiswa: '.$student->name,
            'NIM: '.$student->nim,
            'Judul: '.$task->judul,
            'Pembimbing I: '.$supervisor1->name,
            'Pembimbing II: '.$supervisor2->name,
            'Tanggal: '.$date,
        ];

        if (! Storage::disk('public')->put($file, $this->demoPdf($lines))) {
            throw new RuntimeException("File demo SK pembimbing {$student->nim} gagal disimpan.");
        }

        return [
            'nomor' => $number,
            'tanggal' => $date,
            'file' => $file,
        ];
    }

    private function demoPdf(array $lines): string
    {
        $content = '';
        foreach ($lines as $index => $line) {
            $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $content .= sprintf("BT /F1 12 Tf 50 %d Td (%s) Tj ET\n", 790 - ($index * 28), $text);
        }

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF\n";
    }
}
