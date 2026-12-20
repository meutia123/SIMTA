<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdiReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_prodi_can_monitor_progress_report_results_and_lecturer_involvement(): void
    {
        $prodi = User::factory()->create(['role' => 'prodi']);
        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Mahasiswa Laporan',
            'angkatan' => 2024,
        ]);
        $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Laporan']);
        $secondAdvisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Kedua']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi Akademik',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $advisor->id,
            'dosen_pembimbing_2' => $secondAdvisor->id,
        ]);
        $sempro = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sempro',
            'waktu' => now()->subDay(),
            'status' => 'selesai',
            'nilai' => 82,
            'hasil' => 'Lulus',
        ]);
        $sempro->penguji()->attach($advisor->id);
        Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sidang',
            'waktu' => now()->subDay(),
            'status' => 'selesai',
            'nilai' => 90,
            'hasil' => 'Lulus',
            'dosen_penguji' => $advisor->name . ' / ' . $secondAdvisor->name,
        ]);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Periode Lain']);
        $otherTask = TugasAkhir::create([
            'user_id' => $otherStudent->id,
            'judul' => 'Judul Periode Lain',
            'topik' => 'Sistem Informasi',
            'status' => 'Menunggu',
        ]);
        Jadwal::create([
            'user_id' => $otherStudent->id,
            'tugas_akhir_id' => $otherTask->id,
            'jenis' => 'sempro',
            'waktu' => now()->subMonths(2),
            'status' => 'menunggu',
        ]);

        $this->actingAs($prodi)
            ->get(route('prodi.progres-mahasiswa', ['q' => 'Mahasiswa Laporan']))
            ->assertOk()
            ->assertSee('Mahasiswa Laporan')
            ->assertSee('100%');

        $this->get(route('prodi.laporan'))
            ->assertOk()
            ->assertSee('Lulus Sempro')
            ->assertSee('Lulus Sidang')
            ->assertSee('Unduh Laporan')
            ->assertSee('Wisuda')
            ->assertSee('Angkatan 2024')
            ->assertSee('1/1 (100%)');

        $this->get(route('prodi.laporan', [
            'periode' => now()->subDay()->format('Y-m'),
            'q' => 'Mahasiswa Laporan',
        ]))
            ->assertOk()
            ->assertSee('Mahasiswa Laporan');

        $export = $this->get(route('prodi.laporan.export'));
        $export->assertDownload('laporan-progres-tugas-akhir-'.now()->subDay()->format('Y-m').'.csv');
        $this->assertStringContainsString('Mahasiswa Laporan', $export->streamedContent());
        $this->assertStringNotContainsString('Mahasiswa Periode Lain', $export->streamedContent());

        $filteredExport = $this->get(route('prodi.laporan.export', [
            'periode' => now()->subDay()->format('Y-m'),
            'q' => 'Mahasiswa Laporan',
        ]))->assertDownload('laporan-progres-tugas-akhir-' . now()->subDay()->format('Y-m') . '.csv');
        $this->assertStringContainsString('Mahasiswa Laporan', $filteredExport->streamedContent());
        $this->assertStringNotContainsString('Mahasiswa Periode Lain', $filteredExport->streamedContent());

        $this->get(route('prodi.rekap-dosen', ['periode' => now()->subDay()->format('Y-m')]))
            ->assertOk()
            ->assertSee('Dosen Laporan')
            ->assertSee('Penguji Sempro')
            ->assertSee('Pembimbing 1')
            ->assertSee('Pembimbing 2')
            ->assertSee('Bulan');

        $this->get(route('prodi.rekap-dosen', [
            'periode' => now()->subDay()->format('Y-m'),
            'q' => 'Dosen Kedua',
        ]))
            ->assertOk()
            ->assertSee('Dosen Kedua')
            ->assertDontSee('Dosen Laporan');

        $involvementExport = $this->get(route('prodi.rekap-dosen.export', [
            'periode' => now()->subDay()->format('Y-m'),
            'q' => 'Dosen Kedua',
        ]))->assertDownload('rekap-keterlibatan-dosen-'.now()->subDay()->format('Y-m').'.csv');
        $this->assertStringContainsString('"Dosen Kedua",0,1,0,1', $involvementExport->streamedContent());
        $this->assertStringNotContainsString('"Dosen Laporan"', $involvementExport->streamedContent());
    }

    public function test_prodi_can_search_title_comparisons_and_quick_select_advisors(): void
    {
        $prodi = User::factory()->create(['role' => 'prodi']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        $advisorOne = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Calon Satu']);
        $advisorTwo = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Calon Dua']);
        $advisorThree = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Calon Tiga']);
        $currentTask = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi Akademik',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'calon_dosen_1' => $advisorOne->id,
            'calon_dosen_2' => $advisorTwo->id,
            'calon_dosen_3' => $advisorThree->id,
        ]);
        TugasAkhir::create([
            'user_id' => $otherStudent->id,
            'judul' => 'Penerapan Sistem Informasi Akademik',
            'topik' => 'Sistem Informasi',
            'status' => 'Menunggu',
            'dosen_pembimbing_1' => $advisorOne->id,
        ]);

        $this->actingAs($prodi)
            ->get(route('prodi.pengajuan-tugas-akhir.review', [
                'tugasAkhir' => $currentTask,
                'q' => 'Sistem Informasi',
            ]))
            ->assertOk()
            ->assertSee('Penerapan Sistem Informasi Akademik')
            ->assertSee('Cari judul pembanding');

        $this->get(route('prodi.pengajuan-tugas-akhir.pembimbing', $currentTask))
            ->assertOk()
            ->assertSee('Dosen Calon Satu')
            ->assertSee('1 mahasiswa dibimbing')
            ->assertSee('Pilih Pembimbing 1')
            ->assertSee('Pilih Pembimbing 2');
    }

    public function test_prodi_can_filter_and_export_lecturer_involvement_by_month(): void
    {
        $prodi = User::factory()->create(['role' => 'prodi']);
        $lecturer = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Periode']);
        $marchStudent = User::factory()->create(['role' => 'mahasiswa']);
        $marchTask = TugasAkhir::create([
            'user_id' => $marchStudent->id,
            'judul' => 'Tugas Akhir Maret',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $lecturer->id,
        ]);
        $marchSchedule = Jadwal::create([
            'user_id' => $marchStudent->id,
            'tugas_akhir_id' => $marchTask->id,
            'jenis' => 'sempro',
            'waktu' => '2026-03-15 10:00:00',
            'status' => 'terjadwal',
        ]);
        $marchSchedule->penguji()->attach($lecturer->id);

        $aprilStudent = User::factory()->create(['role' => 'mahasiswa']);
        $aprilTask = TugasAkhir::create([
            'user_id' => $aprilStudent->id,
            'judul' => 'Tugas Akhir April',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $lecturer->id,
        ]);
        $aprilSchedule = Jadwal::create([
            'user_id' => $aprilStudent->id,
            'tugas_akhir_id' => $aprilTask->id,
            'jenis' => 'sidang',
            'waktu' => '2026-04-15 10:00:00',
            'status' => 'terjadwal',
        ]);
        $aprilSchedule->penguji()->attach($lecturer->id);

        $monthlyReport = $this->actingAs($prodi)
            ->get(route('prodi.rekap-dosen', ['periode' => '2026-03']))
            ->assertOk()
            ->assertSee('Bulan Maret 2026')
            ->assertSee('Dosen Periode')
            ->assertSee('Rekap per bulan')
            ->assertDontSee('Per tahun');

        $monthlyExport = $this->get(route('prodi.rekap-dosen.export', [
            'periode' => '2026-03',
        ]));
        $monthlyExport->assertDownload('rekap-keterlibatan-dosen-2026-03.csv');
        $this->assertStringContainsString('"Dosen Periode",1,0,1,0,2', $monthlyExport->streamedContent());

        $this->get(route('prodi.rekap-dosen', ['periode' => '2026-04']))
            ->assertOk()
            ->assertSee('Dosen Periode')
            ->assertSee('Penguji Sidang')
            ->assertDontSee('>1</td><td class="p-3 font-semibold">Dosen Periode</td><td class="p-3">1</td><td class="p-3">0</td><td class="p-3">1</td><td class="p-3">0</td>');
    }
}
