<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeValidationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_prodi_can_return_a_grade_to_its_evaluator_for_correction_then_lock_it_after_validation(): void
    {
        $prodi = User::factory()->create(['role' => 'prodi']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $evaluator = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Penilai']);
        $otherExaminer = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Penguji']);
        $outsider = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Lain']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Analisis Data',
            'topik' => 'Data Mining',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $evaluator->id,
            'dosen_pembimbing_2' => $otherExaminer->id,
        ]);
        $jadwal = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sidang',
            'waktu' => now()->subDay(),
            'status' => 'selesai',
        ]);
        $jadwal->penguji()->attach([
            $evaluator->id => ['hadir' => true],
            $otherExaminer->id => ['hadir' => true],
        ]);

        $this->actingAs($evaluator)
            ->post(route('dosen.nilai.store', $jadwal), [
                'nilai_sistematika' => 80,
                'nilai_konten' => 90,
                'nilai_presentasi' => 85,
                'nilai_pembimbing' => 70,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->assertNull($jadwal->fresh()->nilai);

        $this->actingAs($otherExaminer)
            ->post(route('dosen.nilai.store', $jadwal), [
                'nilai_sistematika' => 80,
                'nilai_konten' => 90,
                'nilai_presentasi' => 85,
                'nilai_pembimbing' => 70,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->actingAs($prodi)
            ->get(route('prodi.validasi-nilai', ['status' => 'menunggu_validasi']))
            ->assertOk()
            ->assertSee('Menunggu Validasi')
            ->assertSee('Periksa')
            ->assertSee($student->name);

        $this->get(route('prodi.validasi-nilai', [
            'status' => 'menunggu_validasi',
            'q' => 'tidak ada mahasiswa',
        ]))
            ->assertOk()
            ->assertDontSee($student->name)
            ->assertSee('Belum ada nilai pada status ini.');

        $this->get(route('prodi.validasi-nilai.show', $jadwal))
            ->assertOk()
            ->assertSee('Lihat rubrik penilaian')
            ->assertSee('C (0–74)')
            ->assertSee('Kembalikan ke Dosen')
            ->assertSee('Validasi Nilai')
            ->assertSee('Wajib diisi jika nilai dikembalikan');

        $this->patch(route('prodi.validasi-nilai.return', $jadwal), [])
            ->assertSessionHasErrors('catatan_validasi_nilai');

        $this->patch(route('prodi.validasi-nilai.return', $jadwal), [
            'catatan_validasi_nilai' => 'Periksa kembali penilaian naskah.',
        ])->assertRedirect(route('prodi.validasi-nilai.show', $jadwal));

        $this->assertSame('dikembalikan', $jadwal->fresh()->status_validasi_nilai);
        $this->assertSame('Periksa kembali penilaian naskah.', $jadwal->fresh()->catatan_validasi_nilai);

        $this->actingAs($outsider)
            ->get(route('dosen.nilai', $jadwal))
            ->assertForbidden();

        $this->actingAs($otherExaminer)
            ->get(route('dosen.nilai', $jadwal))
            ->assertOk()
            ->assertSee('Periksa kembali penilaian naskah.');

        $this->actingAs($otherExaminer)
            ->post(route('dosen.nilai.store', $jadwal), [
                'nilai_sistematika' => 80,
                'nilai_konten' => 90,
                'nilai_presentasi' => 85,
                'nilai_pembimbing' => 70,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->actingAs($evaluator)
            ->post(route('dosen.nilai.store', $jadwal), [
                'nilai_sistematika' => 82,
                'nilai_konten' => 92,
                'nilai_presentasi' => 86,
                'nilai_pembimbing' => 72,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->assertSame('menunggu_validasi', $jadwal->fresh()->status_validasi_nilai);
        $this->assertNull($jadwal->fresh()->catatan_validasi_nilai);

        $this->actingAs($prodi)
            ->get(route('prodi.validasi-nilai', ['status' => 'menunggu_validasi']))
            ->assertOk()
            ->assertSee('Periksa');

        $this->patch(route('prodi.validasi-nilai.validate', $jadwal))
            ->assertRedirect(route('prodi.validasi-nilai.show', $jadwal));

        $this->get(route('prodi.validasi-nilai'))
            ->assertOk()
            ->assertSee('Tervalidasi')
            ->assertSee('Lihat');

        $this->actingAs($evaluator)
            ->get(route('dosen.nilai', $jadwal))
            ->assertForbidden();

        $this->get(route('dosen.nilai.show', $jadwal))
            ->assertOk()
            ->assertSee('Detail Nilai')
            ->assertSee('84,68');
    }

    public function test_progress_page_filters_by_stage_and_shows_completion_percentages(): void
    {
        $prodi = User::factory()->create(['role' => 'prodi']);
        $pendingStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Pengajuan']);
        $semproStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Sempro']);
        $task = TugasAkhir::create([
            'user_id' => $pendingStudent->id,
            'judul' => 'Judul Menunggu',
            'topik' => 'Sistem Informasi',
            'status' => 'Menunggu',
        ]);
        $semproTask = TugasAkhir::create([
            'user_id' => $semproStudent->id,
            'judul' => 'Judul Sempro',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => User::factory()->create(['role' => 'dosen'])->id,
            'dosen_pembimbing_2' => User::factory()->create(['role' => 'dosen'])->id,
        ]);
        Jadwal::create([
            'user_id' => $semproStudent->id,
            'tugas_akhir_id' => $semproTask->id,
            'jenis' => 'sempro',
            'status' => 'menunggu',
        ]);

        $this->actingAs($prodi)
            ->get(route('prodi.progres-mahasiswa', ['tahap' => 'pengajuan-judul']))
            ->assertOk()
            ->assertSee('Mahasiswa Pengajuan')
            ->assertDontSee('Mahasiswa Sempro')
            ->assertSee('15%');

        $this->get(route('prodi.progres-mahasiswa', ['tahap' => 'sempro']))
            ->assertOk()
            ->assertSee('Mahasiswa Sempro')
            ->assertSee('50%');
    }

}
