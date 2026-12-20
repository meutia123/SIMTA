<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\TugasAkhir;
use App\Models\User;
use Database\Seeders\DataMahasiswaDosenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataMahasiswaDosenSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_five_idempotent_demo_students_in_the_requested_stages(): void
    {
        Storage::fake('public');

        foreach ([
            'haditya@gmail.com' => 'Haditya Prasetyo, S.Kom, M.Kom',
            'domi@gmail.com' => 'Domi Sepri, M.Kom',
            'mhd@gmail.com' => 'MHD ADHITIYA OKTA RIYANDI',
            'yaslinda@gmail.com' => 'Dr. Yaslinda Lizar, S.Si., M.Kom.',
            'syaflan@gmail.com' => 'Syaflan Sandi Harta Putra, S.Pd, M.Kom',
            'raju@gmail.com' => 'Raju Wandira, M.Kom',
            'novia@gmail.com' => 'Novia Lestari, M.Kom',
            'ozzy@gmail.com' => 'Ozzy Secio Riza, M.Kom',
        ] as $email => $name) {
            User::factory()->create(['role' => 'dosen', 'email' => $email, 'name' => $name]);
        }

        $existingStudent = User::factory()->create([
            'name' => 'Nama Lama',
            'nim' => '2417020076',
            'email' => 'dia-current@example.com',
            'role' => 'mahasiswa',
        ]);

        $this->seed(DataMahasiswaDosenSeeder::class);
        $this->seed(DataMahasiswaDosenSeeder::class);

        $students = User::whereIn('nim', [
            '2417020076',
            '2417020096',
            '2417020058',
            '2417020071',
            '2417020065',
        ])->get()->keyBy('nim');

        $this->assertSame($existingStudent->id, $students['2417020076']->id);
        $this->assertCount(5, $students);
        $this->assertSame('Dia Febi Ayu', $students['2417020076']->name);
        $this->assertSame('diafebi@gmail.com', $students['2417020076']->email);
        $this->assertSame('Meutia Sandrina', $students['2417020096']->name);
        $this->assertSame('meutiasandrina@gmail.com', $students['2417020096']->email);
        $this->assertSame('Elva Fitri', $students['2417020058']->name);
        $this->assertSame('elvafitri@gmail.com', $students['2417020058']->email);
        $this->assertSame('Suci Ramadhani', $students['2417020071']->name);
        $this->assertSame('suciramadhani@gmail.com', $students['2417020071']->email);
        $this->assertSame('Mutia Handayani', $students['2417020065']->name);
        $this->assertSame('mutiahandayani@gmail.com', $students['2417020065']->email);
        $this->assertSame(5, TugasAkhir::whereIn('user_id', $students->pluck('id'))->count());
        $this->assertSame(7, Jadwal::whereIn('user_id', $students->pluck('id'))->count());
        $this->assertSame(
            'Disetujui',
            TugasAkhir::where('user_id', $students['2417020076']->id)->value('status')
        );
        $diaSempro = Jadwal::where('user_id', $students['2417020076']->id)
            ->where('jenis', 'sempro')
            ->firstOrFail();
        $this->assertSame('selesai', $diaSempro->status);
        $this->assertNull($diaSempro->nilai);
        $this->assertNull($diaSempro->hasil);
        $this->assertNull($diaSempro->status_validasi_nilai);
        $this->assertSame(2, $diaSempro->penguji()->count());
        $this->assertEqualsCanonicalizing(
            ['MHD ADHITIYA OKTA RIYANDI', 'Dr. Yaslinda Lizar, S.Si., M.Kom.'],
            $diaSempro->penguji()->pluck('name')->all()
        );
        $this->assertNotNull($diaSempro->sk_tim_penguji_nomor);
        $this->assertNotNull($diaSempro->sk_tim_penguji_tanggal);
        $this->assertTrue(Storage::disk('public')->exists($diaSempro->sk_tim_penguji_file));
        $this->assertStringContainsString(
            'DEMO - BUKAN DOKUMEN RESMI',
            Storage::disk('public')->get($diaSempro->sk_tim_penguji_file)
        );
        $diaTask = TugasAkhir::where('user_id', $students['2417020076']->id)->firstOrFail();
        $this->assertSame(
            'DEMO/SK-PEMBIMBING/2417020076/'.now()->format('Y'),
            $diaTask->sk_pembimbing_nomor
        );
        $this->assertNotNull($diaTask->sk_pembimbing_tanggal);
        $this->assertTrue(Storage::disk('public')->exists($diaTask->sk_pembimbing_file));
        $this->assertStringContainsString(
            'DEMO - BUKAN DOKUMEN RESMI',
            Storage::disk('public')->get($diaTask->sk_pembimbing_file)
        );

        $examiner = User::where('email', 'mhd@gmail.com')->firstOrFail();
        $this->actingAs($examiner)
            ->get(route('dosen.nilai', $diaSempro))
            ->assertOk()
            ->assertSee('Dia Febi Ayu')
            ->assertSee('name="nilai_sistematika"', false)
            ->assertDontSee('name="nilai_pembimbing"', false);
        $this->get(route('surat-keputusan.download', [
            'jenis' => 'penguji',
            'id' => $diaSempro->id,
        ]))->assertOk();

        $advisor = User::where('email', 'haditya@gmail.com')->firstOrFail();
        $this->actingAs($advisor)
            ->get(route('dosen.keterlibatan', [
                'tipe_periode' => 'bulan',
                'periode' => now()->format('Y-m'),
            ]))
            ->assertOk()
            ->assertSee('Dia Febi Ayu')
            ->assertSee($diaTask->sk_pembimbing_nomor)
            ->assertDontSee($diaSempro->sk_tim_penguji_nomor);
        $this->get(route('surat-keputusan.download', [
            'jenis' => 'pembimbing',
            'id' => $diaTask->id,
        ]))->assertOk();

        $haditya = User::where('email', 'haditya@gmail.com')->firstOrFail();
        $suciTask = TugasAkhir::where('user_id', $students['2417020071']->id)->firstOrFail();
        $mutiaTask = TugasAkhir::where('user_id', $students['2417020065']->id)->firstOrFail();
        $this->assertNotContains($haditya->id, [
            $suciTask->dosen_pembimbing_1,
            $suciTask->dosen_pembimbing_2,
        ]);
        $this->assertNotContains($haditya->id, [
            $mutiaTask->dosen_pembimbing_1,
            $mutiaTask->dosen_pembimbing_2,
        ]);
        $suciSempro = Jadwal::where('tugas_akhir_id', $suciTask->id)
            ->where('jenis', 'sempro')
            ->firstOrFail();
        $mutiaSidang = Jadwal::where('tugas_akhir_id', $mutiaTask->id)
            ->where('jenis', 'sidang')
            ->firstOrFail();
        $this->assertTrue($suciSempro->penguji()->where('users.id', $haditya->id)->exists());
        $this->assertTrue($mutiaSidang->penguji()->where('users.id', $haditya->id)->exists());

        $studentsReport = $this->actingAs($haditya)
            ->get(route('dosen.mahasiswa'))
            ->assertOk();
        preg_match_all('/<tr\\b[^>]*>.*?<\\/tr>/s', $studentsReport->getContent(), $studentRows);
        $suciRow = collect($studentRows[0])->first(fn (string $row) => str_contains($row, 'Suci Ramadhani'));
        $mutiaRow = collect($studentRows[0])->first(fn (string $row) => str_contains($row, 'Mutia Handayani'));
        $this->assertIsString($suciRow);
        $this->assertStringContainsString('Penguji Sempro', $suciRow);
        $this->assertStringNotContainsString('Pembimbing I', $suciRow);
        $this->assertIsString($mutiaRow);
        $this->assertStringContainsString('Penguji Sidang', $mutiaRow);
        $this->assertStringNotContainsString('Pembimbing I', $mutiaRow);

        $registeredSempro = Jadwal::where('user_id', $students['2417020058']->id)
            ->where('jenis', 'sempro')
            ->firstOrFail();
        $this->assertSame('menunggu', $registeredSempro->status);

        $passedSempro = Jadwal::where('user_id', $students['2417020096']->id)
            ->where('jenis', 'sempro')
            ->firstOrFail();
        $this->assertTrue($passedSempro->nilaiTervalidasi());
        $this->assertSame('Lulus', $passedSempro->hasil);
        $this->assertSame(2, $passedSempro->penguji()->count());
        $this->assertTrue(Storage::disk('public')->exists($passedSempro->sk_tim_penguji_file));

        $registeredSidangStudent = $students['2417020071'];
        $passedSemproForSidang = Jadwal::where('user_id', $registeredSidangStudent->id)
            ->where('jenis', 'sempro')
            ->firstOrFail();
        $registeredSidang = Jadwal::where('user_id', $registeredSidangStudent->id)
            ->where('jenis', 'sidang')
            ->firstOrFail();
        $this->assertTrue($passedSemproForSidang->nilaiTervalidasi());
        $this->assertSame('menunggu', $registeredSidang->status);

        $passedSidang = Jadwal::where('user_id', $students['2417020065']->id)
            ->where('jenis', 'sidang')
            ->firstOrFail();
        $this->assertSame('selesai', $passedSidang->status);
        $this->assertTrue($passedSidang->nilaiTervalidasi());
        $this->assertSame('Lulus', $passedSidang->hasil);
        $this->assertSame(2, $passedSidang->penguji()->count());
        $this->assertTrue(Storage::disk('public')->exists($passedSidang->sk_tim_penguji_file));

        $waitingSidang = Jadwal::where('user_id', $registeredSidangStudent->id)
            ->where('jenis', 'sidang')
            ->firstOrFail();
        $this->assertNull($waitingSidang->sk_tim_penguji_file);
        $this->assertSame(0, $waitingSidang->penguji()->count());
    }
}
