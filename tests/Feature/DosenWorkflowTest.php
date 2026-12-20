<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Jadwal;
use App\Models\TugasAkhir;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DosenWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dosen_can_view_assigned_schedules_advisees_and_involvement(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Pembimbing']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Bimbingan']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi Perpustakaan',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $dosen->id,
            'dosen_pembimbing_2' => User::factory()->create(['role' => 'dosen'])->id,
        ]);
        $sempro = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sempro',
            'waktu' => now()->addDay(),
            'lokasi' => 'Ruang Seminar',
            'status' => 'terjadwal',
        ]);
        $sempro->penguji()->attach($dosen->id);

        $this->actingAs($dosen)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Mahasiswa Bimbingan')
            ->assertSee('Sistem Informasi Perpustakaan')
            ->assertSee('Jadwal Hari Ini')
            ->assertDontSee('Jadwal Terdekat')
            ->assertDontSee('Pengumuman');

        $this->get(route('dosen.jadwal'))
            ->assertOk()
            ->assertSee('Ruang Seminar')
            ->assertSee('Mahasiswa Bimbingan');

        $this->get(route('dosen.keterlibatan'))
            ->assertOk()
            ->assertSee('Rincian Keterlibatan')
            ->assertSee('Sistem Informasi Perpustakaan')
            ->assertSee('Pembimbing I')
            ->assertSee('Penguji Sempro');

        $this->get(route('dosen.profil'))->assertOk()->assertSee($dosen->name);
    }

    public function test_advisor_sees_supervisor_sk_but_not_examiner_sk_in_dosen_pages(): void
    {
        Storage::fake('public');
        $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Pembimbing']);
        $examiner = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Penguji']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Dia Febi Ayu']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Judul Tugas Akhir Dia Febi',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $advisor->id,
            'dosen_pembimbing_2' => $examiner->id,
            'sk_pembimbing_nomor' => 'SK-PEMBIMBING-DIA',
            'sk_pembimbing_file' => 'surat-keputusan/pembimbing/dia-febi.pdf',
            'sk_pembimbing_tanggal' => now()->toDateString(),
        ]);
        $schedule = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sempro',
            'waktu' => now()->subDay(),
            'status' => 'selesai',
            'sk_tim_penguji_nomor' => 'DEMO/SK-PENGUJI/SEMPro/2417020076/2026',
            'sk_tim_penguji_file' => 'surat-keputusan/penguji/dia-febi.pdf',
            'sk_tim_penguji_tanggal' => now()->subDays(2)->toDateString(),
        ]);
        $schedule->penguji()->attach($examiner->id);
        Storage::disk('public')->put('surat-keputusan/pembimbing/dia-febi.pdf', 'demo SK pembimbing');
        Storage::disk('public')->put('surat-keputusan/penguji/dia-febi.pdf', 'demo SK');
        Storage::disk('public')->put('documents/student/dia-febi.pdf', 'demo document');
        Document::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'nama_dokumen' => 'Laporan Sempro',
            'jenis_dokumen' => 'Laporan',
            'file_path' => 'documents/student/dia-febi.pdf',
            'file_name' => 'dia-febi.pdf',
            'status' => 'diupload',
        ]);

        $this->actingAs($advisor)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Dia Febi Ayu')
            ->assertSee('SK Terkait')
            ->assertSee('SK Pembimbing');

        $this->get(route('dosen.dokumen'))
            ->assertOk()
            ->assertSee('Dia Febi Ayu')
            ->assertSee('SK-PEMBIMBING-DIA')
            ->assertDontSee('DEMO/SK-PENGUJI/SEMPro/2417020076/2026')
            ->assertSee('dia-febi.pdf');

        $this->get(route('dosen.mahasiswa.show', $task))
            ->assertOk()
            ->assertSee('SK Pembimbing')
            ->assertDontSee('SK Tim Penguji - Sempro');

        $this->get(route('surat-keputusan.download', ['jenis' => 'penguji', 'id' => $schedule->id]))
            ->assertForbidden();
    }

    public function test_rekap_does_not_show_examiner_sk_to_a_supervisor(): void
    {
        Storage::fake('public');
        $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Pembimbing dan Penguji']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Dua Peran']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Judul Tugas Akhir',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $dosen->id,
            'dosen_pembimbing_2' => User::factory()->create(['role' => 'dosen'])->id,
            'sk_pembimbing_nomor' => 'SK-PEMBIMBING-DUA-PERAN',
            'sk_pembimbing_file' => 'surat-keputusan/pembimbing/dua-peran.pdf',
            'sk_pembimbing_tanggal' => now()->toDateString(),
        ]);
        $schedule = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sidang',
            'waktu' => now()->subHour(),
            'status' => 'selesai',
            'sk_tim_penguji_nomor' => 'SK-PENGUJI-DUA-PERAN',
            'sk_tim_penguji_file' => 'surat-keputusan/penguji/dua-peran.pdf',
            'sk_tim_penguji_tanggal' => now()->toDateString(),
        ]);
        $schedule->penguji()->attach($dosen->id);

        $report = $this->actingAs($dosen)
            ->get(route('dosen.keterlibatan', [
                'tipe_periode' => 'bulan',
                'periode' => now()->format('Y-m'),
            ]))
            ->assertOk();
        preg_match_all('/<tr\\b[^>]*>.*?<\\/tr>/s', $report->getContent(), $matches);

        $advisorRow = collect($matches[0])->first(
            fn (string $row) => str_contains($row, 'Pembimbing I') && str_contains($row, $student->name)
        );
        $examinerRow = collect($matches[0])->first(
            fn (string $row) => str_contains($row, 'Penguji Sidang') && str_contains($row, $student->name)
        );

        $this->assertIsString($advisorRow);
        $this->assertStringContainsString('SK Pembimbing', $advisorRow);
        $this->assertStringNotContainsString('SK Tim Penguji', $advisorRow);
        $this->assertIsString($examinerRow);
        $this->assertStringNotContainsString('SK Tim Penguji', $examinerRow);
        $this->assertStringNotContainsString('SK Pembimbing', $examinerRow);
        $this->assertStringNotContainsString('SK-PENGUJI-DUA-PERAN', $report->getContent());
    }

    public function test_dosen_can_filter_students_by_role_and_only_open_assigned_student_details(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Terlibat']);
        $otherDosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Lain']);
        $advisorStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Bimbingan']);
        $examStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Penguji']);
        $unrelatedStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Lain']);
        $advisorTask = TugasAkhir::create([
            'user_id' => $advisorStudent->id,
            'judul' => 'Judul Bimbingan',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $dosen->id,
            'dosen_pembimbing_2' => $otherDosen->id,
        ]);
        $examTask = TugasAkhir::create([
            'user_id' => $examStudent->id,
            'judul' => 'Judul Penguji',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $otherDosen->id,
            'dosen_pembimbing_2' => User::factory()->create(['role' => 'dosen'])->id,
        ]);
        $examSchedule = Jadwal::create([
            'user_id' => $examStudent->id,
            'tugas_akhir_id' => $examTask->id,
            'jenis' => 'sempro',
            'waktu' => now()->addDay(),
            'status' => 'terjadwal',
        ]);
        $examSchedule->penguji()->attach($dosen->id);
        $unrelatedTask = TugasAkhir::create([
            'user_id' => $unrelatedStudent->id,
            'judul' => 'Judul Tidak Terkait',
            'topik' => 'Sistem Informasi',
            'status' => 'Menunggu',
        ]);

        $this->actingAs($dosen)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Mahasiswa Bimbingan')
            ->assertSee('Mahasiswa Penguji')
            ->assertDontSee('Mahasiswa Lain');

        $this->get(route('dosen.mahasiswa'))
            ->assertOk()
            ->assertSee('Mahasiswa Bimbingan')
            ->assertSee('Mahasiswa Penguji')
            ->assertDontSee('Mahasiswa Lain');

        $this->get(route('dosen.mahasiswa', ['jenis' => 'pembimbing']))
            ->assertOk()
            ->assertSee('Mahasiswa Bimbingan')
            ->assertDontSee('Mahasiswa Penguji');

        $this->get(route('dosen.mahasiswa', ['jenis' => 'penguji']))
            ->assertOk()
            ->assertSee('Mahasiswa Penguji')
            ->assertDontSee('Mahasiswa Bimbingan');

        $this->get(route('dosen.mahasiswa.show', $examTask))
            ->assertOk()
            ->assertSee('Dosen Pembimbing')
            ->assertSee('Penguji');

        $this->get(route('dosen.mahasiswa.show', $unrelatedTask))->assertForbidden();
    }

    public function test_dosen_can_filter_schedule_and_access_related_documents(): void
    {
        Storage::fake('public');
        $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Penilai']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Ujian']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Judul Ujian',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => User::factory()->create(['role' => 'dosen'])->id,
            'dosen_pembimbing_2' => User::factory()->create(['role' => 'dosen'])->id,
            'sk_pembimbing_nomor' => 'SK/PEMBIMBING/01',
            'sk_pembimbing_file' => 'surat-keputusan/pembimbing/sk.pdf',
        ]);
        $sempro = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sempro',
            'waktu' => now()->subHour(),
            'lokasi' => 'Ruang Seminar',
            'status' => 'selesai',
            'sk_tim_penguji_nomor' => 'SK/PENGUJI/01',
            'sk_tim_penguji_file' => 'surat-keputusan/penguji/sk.pdf',
        ]);
        $sempro->penguji()->attach($dosen->id);
        $sidang = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sidang',
            'waktu' => now()->addDay(),
            'lokasi' => 'Ruang Sidang',
            'status' => 'terjadwal',
        ]);
        $sidang->penguji()->attach($dosen->id);
        Storage::disk('public')->put('documents/student/proposal.pdf', 'proposal');
        $document = Document::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'nama_dokumen' => 'Proposal',
            'jenis_dokumen' => 'Proposal',
            'file_path' => 'documents/student/proposal.pdf',
            'file_name' => 'proposal.pdf',
            'status' => 'diupload',
        ]);

        $this->actingAs($dosen)
            ->get(route('dosen.jadwal', ['jenis' => 'sempro']))
            ->assertOk()
            ->assertSee('Ruang Seminar')
            ->assertDontSee('Ruang Sidang')
            ->assertSee('Penguji');

        $this->get(route('dosen.input-nilai'))
            ->assertOk()
            ->assertSee('Mahasiswa Ujian')
            ->assertSee('Input Nilai')
            ->assertSee('Nilai Akhir')
            ->assertSee('Peran Saya');

        $this->get(route('dosen.input-nilai', ['jenis' => 'sidang']))
            ->assertOk()
            ->assertDontSee('Mahasiswa Ujian');

        $this->get(route('dosen.keterlibatan', ['periode' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('Per bulan')
            ->assertSee('Penguji Sempro')
            ->assertSee('Mahasiswa Ujian');

        $this->get(route('dosen.dokumen'))
            ->assertOk()
            ->assertSee('Proposal')
            ->assertSee('Mahasiswa Ujian')
            ->assertSee('SK Pembimbing')
            ->assertSee('SK Tim Penguji');

        $this->get(route('dosen.dokumen', ['jenis' => 'penguji']))
            ->assertOk()
            ->assertSee('SK Tim Penguji')
            ->assertDontSee('SK/PEMBIMBING/01');

        $this->get(route('dosen.dokumen.download', $document))
            ->assertOk();
    }

    public function test_dosen_can_filter_rekap_by_month_and_year_and_export_related_documents(): void
    {
        Storage::fake('public');
        $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Rekap']);
        $otherDosen = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Rekap']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Judul Rekap Keterlibatan',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $dosen->id,
            'dosen_pembimbing_2' => $otherDosen->id,
            'sk_pembimbing_nomor' => 'SK-PEMBIMBING-2026',
            'sk_pembimbing_file' => 'surat-keputusan/pembimbing/rekap.pdf',
            'sk_pembimbing_tanggal' => '2026-03-10',
        ]);
        $schedule = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sempro',
            'waktu' => '2026-03-12 10:00:00',
            'lokasi' => 'Ruang Seminar',
            'status' => 'terjadwal',
            'sk_tim_penguji_nomor' => 'SK-PENGUJI-2026',
            'sk_tim_penguji_file' => 'surat-keputusan/penguji/rekap.pdf',
            'sk_tim_penguji_tanggal' => '2026-03-11',
        ]);
        $schedule->penguji()->attach($otherDosen->id);

        $legacyStudent = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Mahasiswa Jadwal Lama',
        ]);
        $legacySchedule = Jadwal::create([
            'user_id' => $legacyStudent->id,
            'jenis' => 'sidang',
            'waktu' => '2026-03-20 10:00:00',
            'lokasi' => 'Ruang Sidang',
            'status' => 'selesai',
            'dosen_penguji' => 'Dosen Lain; '.$dosen->name,
            'sk_tim_penguji_nomor' => 'SK-PENGUJI-LAMA-2026',
            'sk_tim_penguji_file' => 'surat-keputusan/penguji/legacy.pdf',
            'sk_tim_penguji_tanggal' => '2026-03-19',
        ]);
        Storage::disk('public')->put('surat-keputusan/penguji/legacy.pdf', 'demo SK lama');
        $legacyDocument = Document::create([
            'user_id' => $legacyStudent->id,
            'nama_dokumen' => 'Laporan Sidang',
            'jenis_dokumen' => 'Laporan',
            'file_path' => 'documents/student/laporan-sidang.pdf',
            'file_name' => 'laporan-sidang.pdf',
            'status' => 'diupload',
        ]);
        $legacyDocument->forceFill(['created_at' => Carbon::parse('2026-03-21 12:00:00')])->saveQuietly();

        $marchDocument = Document::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'nama_dokumen' => 'Proposal',
            'jenis_dokumen' => 'Proposal',
            'file_path' => 'documents/student/proposal.pdf',
            'file_name' => 'proposal.pdf',
            'status' => 'diupload',
        ]);
        $marchDocument->forceFill(['created_at' => Carbon::parse('2026-03-15 12:00:00')])->saveQuietly();
        Storage::disk('public')->put('surat-keputusan/penguji/rekap.pdf', 'demo SK');

        $nextYearDocument = Document::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'nama_dokumen' => 'Arsip Tahun Berikutnya',
            'jenis_dokumen' => 'Lampiran',
            'file_path' => 'documents/student/arsip.pdf',
            'file_name' => 'arsip.pdf',
            'status' => 'diupload',
        ]);
        $nextYearDocument->forceFill(['created_at' => Carbon::parse('2027-01-15 12:00:00')])->saveQuietly();

        $marchReport = $this->actingAs($dosen)
            ->get(route('dosen.keterlibatan', ['tipe_periode' => 'bulan', 'periode' => '2026-03']))
            ->assertOk()
            ->assertSee('Bulan Maret 2026')
            ->assertSee('SK-PEMBIMBING-2026')
            ->assertDontSee('SK-PENGUJI-2026')
            ->assertSee('Mahasiswa Jadwal Lama')
            ->assertSee('SK-PENGUJI-LAMA-2026')
            ->assertSee('Proposal')
            ->assertSee('laporan-sidang.pdf')
            ->assertDontSee('Arsip Tahun Berikutnya');
        $this->assertStringNotContainsString('>Tampilkan</button>', $marchReport->getContent());
        $this->assertStringContainsString("tipePeriode.addEventListener('change'", $marchReport->getContent());
        $this->assertStringContainsString("inputBulan.addEventListener('change'", $marchReport->getContent());
        $this->assertStringContainsString("inputTahun.addEventListener('change'", $marchReport->getContent());
        preg_match_all('/<tr\\b[^>]*>.*?<\\/tr>/s', $marchReport->getContent(), $reportRows);
        $supervisorRow = collect($reportRows[0])->first(
            fn (string $row) => str_contains($row, 'Mahasiswa Rekap') && str_contains($row, 'Pembimbing I')
        );
        $examinerSkRow = collect($reportRows[0])->first(
            fn (string $row) => str_contains($row, 'Mahasiswa Jadwal Lama') && str_contains($row, 'SK Tim Penguji')
        );
        $this->assertIsString($supervisorRow);
        $this->assertStringContainsString('SK Pembimbing', $supervisorRow);
        $this->assertStringNotContainsString('SK Tim Penguji', $supervisorRow);
        $this->assertIsString($examinerSkRow);
        $this->assertStringContainsString('SK Tim Penguji', $examinerSkRow);
        $this->get(route('surat-keputusan.download', ['jenis' => 'penguji', 'id' => $schedule->id]))
            ->assertForbidden();
        $this->get(route('surat-keputusan.download', ['jenis' => 'penguji', 'id' => $legacySchedule->id]))
            ->assertOk();

        $unrelatedDosen = User::factory()->create(['role' => 'dosen']);
        $this->actingAs($unrelatedDosen)
            ->get(route('surat-keputusan.download', ['jenis' => 'penguji', 'id' => $schedule->id]))
            ->assertForbidden();

        $this->actingAs($dosen);
        $this->get(route('dosen.keterlibatan', ['tipe_periode' => 'tahun', 'periode' => '2026']))
            ->assertOk()
            ->assertSee('Tahun 2026')
            ->assertSee('Proposal')
            ->assertDontSee('Arsip Tahun Berikutnya');

        $export = $this->get(route('dosen.keterlibatan.export', [
            'tipe_periode' => 'tahun',
            'periode' => '2026',
        ]));
        $export->assertOk()->assertDownload('rekap-keterlibatan-tahun-2026.csv');
        $this->assertStringContainsString('SK terkait', $export->streamedContent());
        $this->assertStringContainsString('SK-PEMBIMBING-2026', $export->streamedContent());
        $this->assertStringNotContainsString('SK-PENGUJI-2026', $export->streamedContent());
        $this->assertStringContainsString('SK-PENGUJI-LAMA-2026', $export->streamedContent());
        $this->assertStringContainsString('proposal.pdf', $export->streamedContent());
        $this->assertStringContainsString('laporan-sidang.pdf', $export->streamedContent());
        $this->assertStringNotContainsString('Arsip Tahun Berikutnya', $export->streamedContent());

        $this->get(route('dosen.keterlibatan', ['tipe_periode' => 'semua']))
            ->assertOk()
            ->assertSee('Seluruh Periode')
            ->assertSee('Arsip Tahun Berikutnya');
        $allPeriodsExport = $this->get(route('dosen.keterlibatan.export', ['tipe_periode' => 'semua']));
        $allPeriodsExport->assertOk()->assertDownload('rekap-keterlibatan-semua-data.csv');
        $this->assertStringContainsString('SK-PEMBIMBING-2026', $allPeriodsExport->streamedContent());
        $this->assertStringContainsString('proposal.pdf', $allPeriodsExport->streamedContent());
        $this->assertStringContainsString('arsip.pdf', $allPeriodsExport->streamedContent());
        $this->assertStringContainsString('Arsip Tahun Berikutnya', $allPeriodsExport->streamedContent());
    }
}
