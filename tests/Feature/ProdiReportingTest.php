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
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Laporan']);
        $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Laporan']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi Akademik',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $advisor->id,
            'dosen_pembimbing_2' => User::factory()->create(['role' => 'dosen'])->id,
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
            ->assertSee('80%');

        $this->get(route('prodi.laporan'))
            ->assertOk()
            ->assertSee('Lulus Sempro')
            ->assertSee('Lulus Sidang')
            ->assertSee('Unduh Laporan')
            ->assertSee('Wisuda');

        $export = $this->get(route('prodi.laporan.export'));
        $export->assertDownload('laporan-progres-tugas-akhir-'.now()->subDay()->format('Y-m').'.csv');
        $this->assertStringContainsString('Mahasiswa Laporan', $export->streamedContent());
        $this->assertStringNotContainsString('Mahasiswa Periode Lain', $export->streamedContent());

        $this->get(route('prodi.rekap-dosen', ['periode' => now()->subDay()->format('Y-m')]))
            ->assertOk()
            ->assertSee('Dosen Laporan')
            ->assertSee('Penguji Sempro')
            ->assertSee('Bulan');
    }

    public function test_prodi_can_filter_and_export_lecturer_involvement_by_month_and_year(): void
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
            ->get(route('prodi.rekap-dosen', ['tipe_periode' => 'bulan', 'periode' => '2026-03']))
            ->assertOk()
            ->assertSee('Bulan Maret 2026')
            ->assertSee('Dosen Periode');
        $this->assertStringNotContainsString('>Tampilkan</button>', $monthlyReport->getContent());
        $this->assertStringContainsString("tipePeriode.addEventListener('change'", $monthlyReport->getContent());
        $this->assertStringContainsString("inputBulan.addEventListener('change'", $monthlyReport->getContent());
        $this->assertStringContainsString("inputTahun.addEventListener('change'", $monthlyReport->getContent());

        $monthlyExport = $this->get(route('prodi.rekap-dosen.export', [
            'tipe_periode' => 'bulan',
            'periode' => '2026-03',
        ]));
        $monthlyExport->assertDownload('rekap-keterlibatan-prodi-bulan-2026-03.csv');
        $this->assertStringContainsString('"Dosen Periode",1,1,0,2', $monthlyExport->streamedContent());

        $this->get(route('prodi.rekap-dosen', ['tipe_periode' => 'tahun', 'periode' => '2026']))
            ->assertOk()
            ->assertSee('Tahun 2026')
            ->assertSee('Dosen Periode');

        $yearlyExport = $this->get(route('prodi.rekap-dosen.export', [
            'tipe_periode' => 'tahun',
            'periode' => '2026',
        ]));
        $yearlyExport->assertDownload('rekap-keterlibatan-prodi-tahun-2026.csv');
        $this->assertStringContainsString('"Dosen Periode",2,1,1,4', $yearlyExport->streamedContent());
    }
}
