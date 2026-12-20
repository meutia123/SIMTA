<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\JadwalPenilaian;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenNilaiPeranTest extends TestCase
{
    use RefreshDatabase;

    public function test_supervisors_are_also_examiners_and_submit_all_four_components(): void
    {
        $supervisorOne = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Satu']);
        $supervisorTwo = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Dua']);
        $examiner = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji Saja']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Penelitian Mahasiswa',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $supervisorOne->id,
            'dosen_pembimbing_2' => $supervisorTwo->id,
        ]);
        $jadwal = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sempro',
            'waktu' => now()->subDay(),
            'status' => 'selesai',
        ]);
        $jadwal->penguji()->attach($examiner->id);

        $this->actingAs($supervisorOne)
            ->get(route('dosen.nilai', $jadwal))
            ->assertOk()
            ->assertSee('name="nilai_sistematika"', false)
            ->assertSee('name="nilai_konten"', false)
            ->assertSee('name="nilai_presentasi"', false)
            ->assertSee('name="nilai_pembimbing"', false);

        $this->actingAs($examiner)
            ->get(route('dosen.nilai', $jadwal))
            ->assertOk()
            ->assertSee('name="nilai_sistematika"', false)
            ->assertSee('name="nilai_konten"', false)
            ->assertSee('name="nilai_presentasi"', false)
            ->assertDontSee('name="nilai_pembimbing"', false);

        $this->actingAs($supervisorOne)
            ->post(route('dosen.nilai.store', $jadwal), [
                'nilai_sistematika' => 90,
                'nilai_konten' => 80,
                'nilai_presentasi' => 70,
                'nilai_pembimbing' => 100,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->actingAs($examiner)
            ->post(route('dosen.nilai.store', $jadwal), [
                'nilai_sistematika' => 70,
                'nilai_konten' => 60,
                'nilai_presentasi' => 50,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->assertNull($jadwal->fresh()->nilai);
        $this->assertDatabaseHas('jadwal_penilaians', [
            'jadwal_id' => $jadwal->id,
            'dosen_id' => $examiner->id,
            'nilai_pembimbing' => null,
        ]);

        $this->actingAs($supervisorTwo)
            ->post(route('dosen.nilai.store', $jadwal), [
                'nilai_sistematika' => 80,
                'nilai_konten' => 70,
                'nilai_presentasi' => 60,
                'nilai_pembimbing' => 80,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->assertSame('menunggu_validasi', $jadwal->fresh()->status_validasi_nilai);
        $this->assertEquals(75.5, (float) $jadwal->fresh()->nilai);
        $this->assertTrue(
            JadwalPenilaian::where('jadwal_id', $jadwal->id)
                ->where('dosen_id', $supervisorOne->id)
                ->whereNotNull('nilai_sistematika')
                ->whereNotNull('nilai_pembimbing')
                ->exists()
        );
    }
}
