<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Jadwal;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MahasiswaFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_submit_a_task_title_with_three_distinct_advisor_candidates(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $advisorOne = User::factory()->create(['role' => 'dosen']);
        $advisorTwo = User::factory()->create(['role' => 'dosen']);
        $advisorThree = User::factory()->create(['role' => 'dosen']);

        $this->actingAs($student)
            ->post(route('tugas-akhir.store'), [
                'judul' => 'Aplikasi Informasi Akademik',
                'topik' => 'Sistem Informasi',
                'deskripsi' => 'Pengembangan aplikasi akademik.',
                'calon_dosen_1' => $advisorOne->id,
                'calon_dosen_2' => $advisorTwo->id,
                'calon_dosen_3' => $advisorThree->id,
            ])
            ->assertRedirect(route('tugas-akhir'));

        $this->assertDatabaseHas('tugas_akhirs', [
            'user_id' => $student->id,
            'judul' => 'Aplikasi Informasi Akademik',
            'calon_dosen_1' => $advisorOne->id,
            'calon_dosen_2' => $advisorTwo->id,
            'calon_dosen_3' => $advisorThree->id,
            'status' => 'Menunggu',
        ]);
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_student_can_login_using_nim_and_logout(): void
    {
        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'nim' => '2417020000',
            'password' => Hash::make('Valid-pass-123'),
        ]);

        $this->post(route('login'), [
            'login' => $student->nim,
            'password' => 'Valid-pass-123',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();

        $this->post(route('logout'))
            ->assertRedirect(route('logout.success'));
        $this->assertGuest();
    }

    public function test_login_and_role_middleware_normalize_role_values(): void
    {
        $student = User::factory()->create([
            'role' => ' Mahasiswa ',
            'nim' => '2417020001',
            'password' => Hash::make('Valid-pass-123'),
        ]);

        $this->post(route('login'), [
            'login' => $student->nim,
            'password' => 'Valid-pass-123',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_wrong_dashboard_path_redirects_to_the_signed_in_role_dashboard(): void
    {
        $prodi = User::factory()->create(['role' => 'prodi']);

        $this->actingAs($prodi)
            ->get(route('dashboard'))
            ->assertRedirect(route('prodi.dashboard'));

        $this->get(route('prodi.dashboard'))->assertOk();
    }

    public function test_dashboard_displays_counts_from_the_signed_in_student_records(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);

        TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi',
            'topik' => 'Rekayasa Perangkat Lunak',
            'status' => 'Menunggu',
        ]);
        TugasAkhir::create([
            'user_id' => $otherStudent->id,
            'judul' => 'Data Mining',
            'topik' => 'Data',
            'status' => 'Menunggu',
        ]);
        Document::create([
            'user_id' => $student->id,
            'nama_dokumen' => 'Proposal',
            'jenis_dokumen' => 'Proposal',
            'file_path' => 'documents/proposal.pdf',
            'file_name' => 'proposal.pdf',
            'file_size' => 100,
            'mime_type' => 'application/pdf',
            'status' => 'diupload',
        ]);

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-testid="tugas-akhir-count">1</h2>', false)
            ->assertSee('data-testid="dokumen-count">1</h2>', false)
            ->assertSee('Menunggu');
    }

    public function test_student_schedule_page_shows_scheduled_records_and_demo_label(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        Jadwal::create([
            'user_id' => $student->id,
            'jenis' => 'sempro',
            'waktu' => now()->addDay(),
            'lokasi' => 'Ruang Dosen 204',
            'dosen_penguji' => 'Dosen Pembimbing',
            'status' => 'terjadwal',
            'catatan' => 'DEMO: Contoh jadwal.',
        ]);

        $this->actingAs($student)
            ->get(route('jadwal'))
            ->assertOk()
            ->assertSee('Ruang Dosen 204')
            ->assertSee('Data demo')
            ->assertSee('Terjadwal');
    }

    public function test_student_can_upload_an_additional_document_using_its_entered_name(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $response = $this->actingAs($student)->post(route('dokumen.upload'), [
            'nama_dokumen' => 'Lainnya',
            'nama_dokumen_lain' => 'Surat Pernyataan',
            'jenis_dokumen' => 'Administrasi',
            'file' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf'),
        ]);

        $response->assertRedirect(route('dokumen'));
        $document = Document::where('user_id', $student->id)->firstOrFail();
        $this->assertSame('Surat Pernyataan', $document->nama_dokumen);
        Storage::disk('public')->assertExists($document->file_path);
    }

    public function test_additional_document_requires_a_custom_name(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($student)
            ->post(route('dokumen.upload'), [
                'nama_dokumen' => 'Lainnya',
                'jenis_dokumen' => 'Administrasi',
                'file' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('nama_dokumen_lain');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_student_can_request_a_seminar_and_the_program_can_set_its_schedule(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $tu = User::factory()->create(['role' => 'tu']);
        $prodi = User::factory()->create(['role' => 'prodi']);
        $advisorOne = User::factory()->create(['role' => 'dosen']);
        $advisorTwo = User::factory()->create(['role' => 'dosen']);
        $tugasAkhir = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'JudulUjianBelumLolosValidasi',
            'topik' => 'Rekayasa Perangkat Lunak',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $advisorOne->id,
            'dosen_pembimbing_2' => $advisorTwo->id,
        ]);

        $this->actingAs($student)
            ->post(route('tugas-akhir.daftar-sempro.store'), $this->examDocumentUploads())
            ->assertRedirect(route('tugas-akhir.daftar-sempro'));
        $jadwal = Jadwal::where('user_id', $student->id)->firstOrFail();
        $this->assertSame('menunggu_validasi_tu', $jadwal->status);

        $this->actingAs($prodi)
            ->get(route('prodi.sempro'))
            ->assertOk()
            ->assertDontSee($tugasAkhir->judul);
        $this->put(route('prodi.jadwal.tetapkan', $jadwal), [
            'waktu' => now()->addDay()->format('Y-m-d\TH:i'),
            'lokasi' => 'Ruang Seminar 1',
            'dosen_penguji' => 'Tim Penguji',
        ])->assertSessionHasErrors();

        $this->actingAs($tu)
            ->get(route('tu.validasi-berkas', ['jenis' => 'sempro']))
            ->assertOk()
            ->assertSee($tugasAkhir->judul)
            ->assertDontSee('Bimbingan');
        foreach ($jadwal->documents as $document) {
            $this->put(route('tu.validasi-berkas.update', $document), [
                'status' => 'diverifikasi',
            ])->assertRedirect();
        }
        $this->assertSame('menunggu', $jadwal->fresh()->status);

        $this->actingAs($prodi)
            ->get(route('prodi.sempro'))
            ->assertOk()
            ->assertSee($tugasAkhir->judul);

        $this->actingAs($student)
            ->get(route('tugas-akhir.daftar-sempro'))
            ->assertOk()
            ->assertSee('Menunggu Prodi');
        $this->actingAs($student)
            ->get(route('tugas-akhir.daftar-sidang'))
            ->assertOk()
            ->assertSee('Sempro terbaru harus selesai dan dinyatakan diterima');
        $this->actingAs($prodi)
            ->get(route('prodi.sempro.penjadwalan', $jadwal))
            ->assertRedirect(route('prodi.sempro'))
            ->assertSessionHasErrors();

        $examiner = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Penguji Sempro']);
        $this->actingAs($prodi)
            ->post(route('prodi.sempro.penguji', $jadwal), [
                'dosen_penguji_ids' => [$examiner->id],
            ])
            ->assertRedirect(route('prodi.sempro.penjadwalan', $jadwal));

        $this->actingAs($prodi)
            ->get(route('prodi.sempro.penjadwalan', $jadwal))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee($examiner->name);

        $this->actingAs($prodi)
            ->put(route('prodi.sempro.penjadwalan.store', $jadwal), [
                'waktu' => now()->addDay()->format('Y-m-d\TH:i'),
                'lokasi' => 'Ruang Seminar 1',
            ])
            ->assertRedirect(route('prodi.sempro'));

        $this->assertDatabaseHas('jadwals', [
            'id' => $jadwal->id,
            'tugas_akhir_id' => $tugasAkhir->id,
            'status' => 'terjadwal',
            'lokasi' => 'Ruang Seminar 1',
        ]);
        $this->assertSame(6, $student->notifications()->count());
        $this->actingAs($student)
            ->get(route('jadwal'))
            ->assertOk()
            ->assertSee('Ruang Seminar 1')
            ->assertSee($examiner->name);
        $this->actingAs($examiner)
            ->get(route('dosen.jadwal'))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee('Ruang Seminar 1');
        $this->actingAs($prodi)->get(route('prodi.jadwal'))->assertOk();
    }

    public function test_prodi_can_assign_sidang_examiners_then_schedule_or_reschedule(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $prodi = User::factory()->create(['role' => 'prodi']);
        $examiner = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji Sidang']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi Persediaan',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => User::factory()->create(['role' => 'dosen'])->id,
            'dosen_pembimbing_2' => User::factory()->create(['role' => 'dosen'])->id,
        ]);
        $sidang = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sidang',
            'status' => 'menunggu',
        ]);

        $this->actingAs($prodi)
            ->get(route('prodi.sidang'))
            ->assertOk()
            ->assertSee('Kelola Sidang')
            ->assertSee('Tetapkan Dosen Penguji');
        $this->get(route('prodi.sidang.penjadwalan', $sidang))
            ->assertRedirect(route('prodi.sidang'))
            ->assertSessionHasErrors();

        $this->post(route('prodi.sidang.penguji', $sidang), [
            'dosen_penguji_ids' => [$examiner->id],
        ])->assertRedirect(route('prodi.sidang.penjadwalan', $sidang));

        $this->get(route('prodi.sidang.penjadwalan', $sidang))
            ->assertOk()
            ->assertSee('Penguji Sidang')
            ->assertSee('Tanggal dan waktu Sidang');

        $this->put(route('prodi.sidang.penjadwalan.store', $sidang), [
            'waktu' => now()->addDay()->format('Y-m-d\TH:i'),
            'lokasi' => 'Ruang Sidang 2',
        ])->assertRedirect(route('prodi.sidang'));

        $this->assertDatabaseHas('jadwals', [
            'id' => $sidang->id,
            'status' => 'terjadwal',
            'lokasi' => 'Ruang Sidang 2',
            'dosen_penguji' => $examiner->name,
        ]);
        $this->assertSame(1, $student->notifications()->count());
        $this->assertSame(1, $examiner->notifications()->count());

        $this->get(route('prodi.sidang'))
            ->assertOk()
            ->assertSee('Ubah Jadwal');

        $this->get(route('prodi.sidang.penjadwalan', $sidang))
            ->assertOk();
        $this->put(route('prodi.sidang.penjadwalan.store', $sidang), [
            'waktu' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'lokasi' => 'Ruang Sidang 3',
        ])->assertRedirect(route('prodi.sidang'));
        $this->assertDatabaseHas('jadwals', [
            'id' => $sidang->id,
            'status' => 'terjadwal',
            'lokasi' => 'Ruang Sidang 3',
        ]);
    }

    public function test_prodi_can_review_a_title_and_assign_advisors(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $prodi = User::factory()->create(['role' => 'prodi']);
        $advisorOne = User::factory()->create(['role' => 'dosen']);
        $advisorTwo = User::factory()->create(['role' => 'dosen']);
        $advisorThree = User::factory()->create(['role' => 'dosen']);
        $tugasAkhir = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi',
            'topik' => 'Rekayasa Perangkat Lunak',
            'calon_dosen_1' => $advisorOne->id,
            'calon_dosen_2' => $advisorTwo->id,
            'calon_dosen_3' => $advisorThree->id,
            'status' => 'Menunggu',
        ]);

        $this->actingAs($prodi)
            ->get(route('prodi.pengajuan-tugas-akhir', [
                'status' => 'Menunggu',
                'q' => 'Sistem Informasi',
            ]))
            ->assertOk()
            ->assertSee('Periksa')
            ->assertSee('Sistem Informasi');

        $this->actingAs($prodi)
            ->put(route('prodi.pengajuan-tugas-akhir.update', $tugasAkhir), [
                'status' => 'Disetujui',
                'dosen_pembimbing_1' => $advisorOne->id,
                'dosen_pembimbing_2' => $advisorTwo->id,
                'catatan_prodi' => 'Judul diterima.',
            ])
            ->assertRedirect(route('prodi.pengajuan-tugas-akhir'));

        $this->assertDatabaseHas('tugas_akhirs', [
            'id' => $tugasAkhir->id,
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $advisorOne->id,
            'dosen_pembimbing_2' => $advisorTwo->id,
            'catatan_prodi' => 'Judul diterima.',
        ]);
        $this->assertSame(1, $student->notifications()->count());
    }

    public function test_prodi_can_request_revisions_and_student_resubmits_the_same_application(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        $prodi = User::factory()->create(['role' => 'prodi']);
        $advisorOne = User::factory()->create(['role' => 'dosen']);
        $advisorTwo = User::factory()->create(['role' => 'dosen']);
        $advisorThree = User::factory()->create(['role' => 'dosen']);
        $application = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi Perpustakaan',
            'topik' => 'Sistem Informasi',
            'status' => 'Menunggu',
        ]);
        TugasAkhir::create([
            'user_id' => $otherStudent->id,
            'judul' => 'Sistem Informasi Perpustakaan Digital',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
        ]);

        $this->actingAs($prodi)
            ->get(route('prodi.pengajuan-tugas-akhir.review', $application))
            ->assertOk()
            ->assertSee('Sistem Informasi Perpustakaan Digital')
            ->assertSee('Kemiripan');

        $this->actingAs($prodi)
            ->put(route('prodi.pengajuan-tugas-akhir.update', $application), [
                'status' => 'Perlu Perbaikan',
                'catatan_prodi' => 'Perjelas ruang lingkup penelitian.',
            ])
            ->assertRedirect(route('prodi.pengajuan-tugas-akhir'));

        $this->actingAs($student)
            ->get(route('tugas-akhir.ajukan-judul'))
            ->assertOk()
            ->assertSee('Kirim Ulang Perbaikan')
            ->assertSee('Perjelas ruang lingkup penelitian.');

        $this->actingAs($student)
            ->post(route('tugas-akhir.store'), [
                'judul' => 'Sistem Informasi Perpustakaan Berbasis Web',
                'topik' => 'Sistem Informasi',
                'deskripsi' => 'Pengelolaan sirkulasi buku.',
                'calon_dosen_1' => $advisorOne->id,
                'calon_dosen_2' => $advisorTwo->id,
                'calon_dosen_3' => $advisorThree->id,
            ])
            ->assertRedirect(route('tugas-akhir'));

        $this->assertDatabaseCount('tugas_akhirs', 2);
        $this->assertDatabaseHas('tugas_akhirs', [
            'id' => $application->id,
            'judul' => 'Sistem Informasi Perpustakaan Berbasis Web',
            'status' => 'Menunggu',
            'catatan_prodi' => null,
        ]);
    }

    public function test_prodi_can_approve_a_title_then_assign_advisors_on_the_separate_screen(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $prodi = User::factory()->create(['role' => 'prodi']);
        $advisorOne = User::factory()->create(['role' => 'dosen']);
        $advisorTwo = User::factory()->create(['role' => 'dosen']);
        $advisorThree = User::factory()->create(['role' => 'dosen']);
        $otherAdvisor = User::factory()->create(['role' => 'dosen']);
        $application = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Analisis Data Akademik',
            'topik' => 'Data Mining',
            'calon_dosen_1' => $advisorOne->id,
            'calon_dosen_2' => $advisorTwo->id,
            'calon_dosen_3' => $advisorThree->id,
            'status' => 'Menunggu',
        ]);

        $this->actingAs($prodi)
            ->put(route('prodi.pengajuan-tugas-akhir.update', $application), [
                'status' => 'Disetujui',
                'dosen_pembimbing_1' => $advisorOne->id,
                'dosen_pembimbing_2' => $otherAdvisor->id,
            ])
            ->assertSessionHasErrors(['dosen_pembimbing_2']);
        $this->assertSame('Menunggu', $application->fresh()->status);

        $this->actingAs($prodi)
            ->put(route('prodi.pengajuan-tugas-akhir.update', $application), [
                'status' => 'Disetujui',
            ])
            ->assertRedirect(route('prodi.pengajuan-tugas-akhir'));

        $this->assertDatabaseHas('tugas_akhirs', [
            'id' => $application->id,
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => null,
            'dosen_pembimbing_2' => null,
            'sk_pembimbing_diminta_at' => null,
        ]);

        $tu = User::factory()->create(['role' => 'tu']);
        $this->actingAs($tu)
            ->get(route('tu.administrasi-dokumen', ['jenis' => 'pembimbing', 'status' => 'perlu']))
            ->assertOk()
            ->assertDontSee($application->judul);
        $this->get(route('tu.proses-sk', ['jenis' => 'pembimbing', 'id' => $application->id]))
            ->assertNotFound();

        $this->actingAs($prodi)
            ->get(route('prodi.pengajuan-tugas-akhir.pembimbing', $application))
            ->assertOk()
            ->assertSee('Penetapan Pembimbing')
            ->assertSee($advisorOne->name)
            ->assertSee($advisorTwo->name)
            ->assertDontSee($otherAdvisor->name);

        $this->put(route('prodi.pengajuan-tugas-akhir.pembimbing.update', $application), [
            'dosen_pembimbing_1' => $advisorOne->id,
            'dosen_pembimbing_2' => $otherAdvisor->id,
        ])->assertSessionHasErrors(['dosen_pembimbing_2']);

        $this->actingAs($prodi)
            ->put(route('prodi.pengajuan-tugas-akhir.pembimbing.update', $application), [
                'dosen_pembimbing_1' => $advisorOne->id,
                'dosen_pembimbing_2' => $advisorTwo->id,
            ])
            ->assertRedirect(route('prodi.pengajuan-tugas-akhir'));

        $this->assertDatabaseHas('tugas_akhirs', [
            'id' => $application->id,
            'dosen_pembimbing_1' => $advisorOne->id,
            'dosen_pembimbing_2' => $advisorTwo->id,
        ]);
        $this->assertNotNull($application->fresh()->sk_pembimbing_diminta_at);

        $this->actingAs($tu)
            ->get(route('tu.administrasi-dokumen', ['jenis' => 'pembimbing', 'status' => 'perlu']))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee(route('tu.proses-sk', ['jenis' => 'pembimbing', 'id' => $application->id]));
    }

    public function test_dosen_submits_sempro_score_and_student_sees_it_after_prodi_validation(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $prodi = User::factory()->create(['role' => 'prodi']);
        $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Penilai']);
        $advisorTwo = User::factory()->create(['role' => 'dosen']);
        $application = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Analisis Sentimen',
            'topik' => 'Data Mining',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $dosen->id,
            'dosen_pembimbing_2' => $advisorTwo->id,
        ]);
        $sempro = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $application->id,
            'jenis' => 'sempro',
            'waktu' => now()->subDay(),
            'status' => 'selesai',
        ]);
        $sempro->penguji()->attach($dosen->id, ['hadir' => true]);

        $this->actingAs($prodi)
            ->get(route('prodi.sempro'))
            ->assertOk()
            ->assertSee('Analisis Sentimen')
            ->assertSee('Menunggu nilai dari dosen');

        $this->actingAs($dosen)
            ->post(route('dosen.nilai.store', $sempro), [
                'nilai_sistematika' => 101,
                'nilai_konten' => 88,
                'nilai_presentasi' => 90,
                'nilai_pembimbing' => 80,
            ])->assertSessionHasErrors('nilai_sistematika');

        $this->actingAs($dosen)
            ->post(route('dosen.nilai.store', $sempro), [
                'nilai_sistematika' => 85,
                'nilai_konten' => 88,
                'nilai_presentasi' => 90,
                'nilai_pembimbing' => 80,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->assertNull($sempro->fresh()->nilai);
        $this->actingAs($advisorTwo)
            ->post(route('dosen.nilai.store', $sempro), [
                'nilai_sistematika' => 85,
                'nilai_konten' => 88,
                'nilai_presentasi' => 90,
                'nilai_pembimbing' => 80,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->assertSame('menunggu_validasi', $sempro->fresh()->status_validasi_nilai);
        $this->assertEquals(86.25, (float) $sempro->fresh()->nilai);

        $this->actingAs($student)
            ->get(route('tugas-akhir.daftar-sempro'))
            ->assertOk()
            ->assertSee('Menunggu Validasi Prodi')
            ->assertDontSee('86.25');

        $this->actingAs($prodi)
            ->get(route('prodi.validasi-nilai', ['status' => 'menunggu_validasi']))
            ->assertOk()
            ->assertSee('Dosen Penilai')
            ->assertSee('Periksa');

        $this->get(route('prodi.validasi-nilai.show', $sempro))
            ->assertOk()
            ->assertSee('Presentasi')
            ->assertSee('Lihat rubrik penilaian')
            ->assertSee('90,00')
            ->assertSee('88,00')
            ->assertSee('85,00');

        $this->patch(route('prodi.validasi-nilai.validate', $sempro))
            ->assertRedirect(route('prodi.validasi-nilai.show', $sempro));

        $this->assertSame('tervalidasi', $sempro->fresh()->status_validasi_nilai);
        $this->assertSame('A', $sempro->fresh()->hasil);
        $this->assertEquals(86.25, (float) $sempro->fresh()->nilai);
        $this->actingAs($student)
            ->get(route('tugas-akhir.daftar-sempro'))
            ->assertOk()
            ->assertSee('A')
            ->assertSee('86.25');
    }

    public function test_prodi_cannot_create_a_sempro_schedule_without_a_student_registration(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $prodi = User::factory()->create(['role' => 'prodi']);
        TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi',
            'topik' => 'Rekayasa Perangkat Lunak',
            'status' => 'Disetujui',
        ]);

        $this->actingAs($prodi)
            ->post(route('prodi.jadwal.store'), [
                'user_id' => $student->id,
                'jenis' => 'sempro',
                'waktu' => now()->addDay()->format('Y-m-d\TH:i'),
                'lokasi' => 'Ruang Seminar 1',
                'dosen_penguji' => 'Tim Penguji',
            ])
            ->assertSessionHasErrors('jenis');

        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_final_exam_registration_requires_a_passed_sempro(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $prodi = User::factory()->create(['role' => 'prodi']);
        $advisorOne = User::factory()->create(['role' => 'dosen']);
        $advisorTwo = User::factory()->create(['role' => 'dosen']);
        $tugasAkhir = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi',
            'topik' => 'Rekayasa Perangkat Lunak',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $advisorOne->id,
            'dosen_pembimbing_2' => $advisorTwo->id,
        ]);

        $this->actingAs($student)
            ->post(route('tugas-akhir.daftar-sidang.store'))
            ->assertSessionHasErrors();
        $this->assertDatabaseCount('jadwals', 0);

        $sempro = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $tugasAkhir->id,
            'jenis' => 'sempro',
            'waktu' => now()->subDay(),
            'lokasi' => 'Ruang Seminar 1',
            'dosen_penguji' => 'Tim Penguji',
            'status' => 'terjadwal',
        ]);
        $sempro->penguji()->attach([$advisorOne->id, $advisorTwo->id]);

        $this->actingAs($prodi)
            ->patch(route('prodi.jadwal.selesai', $sempro))
            ->assertSessionHasErrors('penguji_hadir');
        $this->assertSame('terjadwal', $sempro->fresh()->status);

        $this->patch(route('prodi.jadwal.selesai', $sempro), [
            'penguji_hadir' => [$advisorOne->id],
        ])
            ->assertRedirect(route('prodi.sempro'));
        $this->assertDatabaseHas('jadwals', [
            'id' => $sempro->id,
            'status' => 'selesai',
        ]);
        $this->assertDatabaseHas('jadwal_penguji', [
            'jadwal_id' => $sempro->id,
            'dosen_id' => $advisorOne->id,
            'hadir' => true,
        ]);
        $this->assertDatabaseHas('jadwal_penguji', [
            'jadwal_id' => $sempro->id,
            'dosen_id' => $advisorTwo->id,
            'hadir' => false,
        ]);

        $this->actingAs($student)
            ->post(route('tugas-akhir.daftar-sidang.store'))
            ->assertSessionHasErrors();
        $this->assertDatabaseMissing('jadwals', [
            'user_id' => $student->id,
            'jenis' => 'sidang',
        ]);

        $this->actingAs($advisorOne)
            ->post(route('dosen.nilai.store', $sempro), [
                'nilai_sistematika' => 70,
                'nilai_konten' => 70,
                'nilai_presentasi' => 70,
                'nilai_pembimbing' => 70,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->actingAs($advisorTwo)
            ->post(route('dosen.nilai.store', $sempro), [
                'nilai_sistematika' => 70,
                'nilai_konten' => 70,
                'nilai_presentasi' => 70,
                'nilai_pembimbing' => 70,
            ])
            ->assertRedirect(route('dosen.input-nilai'));

        $this->assertSame('C', $sempro->fresh()->hasil);
        $this->assertTrue($sempro->fresh()->hasilLulus());

        $this->actingAs($student)
            ->post(route('tugas-akhir.daftar-sidang.store'))
            ->assertSessionHasErrors();

        $this->actingAs($prodi)
            ->patch(route('prodi.validasi-nilai.validate', $sempro));

        $this->actingAs($student)
            ->post(route('tugas-akhir.daftar-sidang.store'), $this->examDocumentUploads())
            ->assertRedirect(route('tugas-akhir.daftar-sidang'));
        $this->assertDatabaseHas('jadwals', [
            'user_id' => $student->id,
            'jenis' => 'sidang',
            'status' => 'menunggu_validasi_tu',
        ]);
    }

    public function test_student_can_register_for_sempro_again_after_a_manual_result_of_mengulang(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $advisorOne = User::factory()->create(['role' => 'dosen']);
        $advisorTwo = User::factory()->create(['role' => 'dosen']);
        $application = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Analisis Sistem Akademik',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $advisorOne->id,
            'dosen_pembimbing_2' => $advisorTwo->id,
        ]);
        $failedSempro = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $application->id,
            'jenis' => 'sempro',
            'status' => 'selesai',
            'nilai' => 55,
            'hasil' => 'Mengulang',
            'status_validasi_nilai' => 'tervalidasi',
        ]);

        $this->actingAs($student)
            ->get(route('tugas-akhir.daftar-sempro'))
            ->assertOk()
            ->assertSee('tinjau kembali hasil penilaian')
            ->assertSee('Daftar Ulang Sempro');

        $this->post(route('tugas-akhir.daftar-sempro.store'))
            ->assertSessionHasErrors();

        $this->actingAs($student)
            ->get(route('tugas-akhir.daftar-sempro'))
            ->assertOk()
            ->assertSee('Daftar Ulang Sempro');
        $this->post(route('tugas-akhir.daftar-sempro.store'), $this->examDocumentUploads())
            ->assertRedirect(route('tugas-akhir.daftar-sempro'));

        $this->assertDatabaseCount('jadwals', 2);
        $this->assertDatabaseHas('jadwals', [
            'user_id' => $student->id,
            'jenis' => 'sempro',
            'status' => 'menunggu_validasi_tu',
        ]);
    }

    public function test_exam_documents_must_pass_tu_validation_before_prodi_can_schedule(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $tu = User::factory()->create(['role' => 'tu']);
        $prodi = User::factory()->create(['role' => 'prodi']);
        $advisorOne = User::factory()->create(['role' => 'dosen']);
        $advisorTwo = User::factory()->create(['role' => 'dosen']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi Pengelolaan Arsip',
            'topik' => 'Sistem Informasi',
            'status' => 'Disetujui',
            'dosen_pembimbing_1' => $advisorOne->id,
            'dosen_pembimbing_2' => $advisorTwo->id,
        ]);

        $this->actingAs($student)
            ->post(route('tugas-akhir.daftar-sempro.store'))
            ->assertSessionHasErrors();
        $this->assertDatabaseCount('jadwals', 0);

        $this->post(route('tugas-akhir.daftar-sempro.store'), $this->examDocumentUploads())
            ->assertRedirect(route('tugas-akhir.daftar-sempro'));
        $schedule = Jadwal::where('user_id', $student->id)->firstOrFail();
        $this->assertSame('menunggu_validasi_tu', $schedule->status);
        $this->assertSame(4, $schedule->documents()->count());

        $this->actingAs($prodi)
            ->get(route('prodi.sempro'))
            ->assertOk()
            ->assertDontSee($task->judul);
        $this->put(route('prodi.jadwal.tetapkan', $schedule), [
            'waktu' => now()->addDay()->format('Y-m-d\TH:i'),
            'lokasi' => 'Ruang Seminar 1',
            'dosen_penguji' => 'Tim Penguji',
        ])->assertSessionHasErrors();

        $this->actingAs($tu)
            ->get(route('tu.validasi-berkas', ['jenis' => 'sempro']))
            ->assertOk()
            ->assertSee($task->judul)
            ->assertDontSee('Bimbingan');
        foreach ($schedule->documents as $document) {
            $rejected = $document->nama_dokumen === 'Proposal Skripsi';
            $this->put(route('tu.validasi-berkas.update', $document), [
                'status' => $rejected ? 'ditolak' : 'diverifikasi',
                'catatan' => $rejected ? 'Mohon lengkapi halaman persetujuan.' : null,
            ])->assertRedirect();
        }

        $this->assertSame('perlu_perbaikan_berkas', $schedule->fresh()->status);
        $this->actingAs($student)
            ->get(route('tugas-akhir.daftar-sempro'))
            ->assertOk()
            ->assertSee('Perlu Perbaikan Berkas')
            ->assertSee('Mohon lengkapi halaman persetujuan.');

        $this->post(route('tugas-akhir.daftar-sempro.store'), $this->examDocumentUploads())
            ->assertRedirect(route('tugas-akhir.daftar-sempro'));
        $this->assertSame($schedule->id, Jadwal::where('user_id', $student->id)->firstOrFail()->id);
        $this->assertSame(4, $schedule->fresh()->documents()->count());
        $this->assertSame('menunggu_validasi_tu', $schedule->fresh()->status);

        $this->actingAs($tu);
        foreach ($schedule->fresh()->documents as $document) {
            $this->put(route('tu.validasi-berkas.update', $document), [
                'status' => 'diverifikasi',
            ])->assertRedirect();
        }
        $this->assertSame('menunggu', $schedule->fresh()->status);

        $this->actingAs($prodi)
            ->get(route('prodi.sempro'))
            ->assertOk()
            ->assertSee($task->judul);
        $examiner = User::factory()->create(['role' => 'dosen']);
        $this->post(route('prodi.sempro.penguji', $schedule), [
            'dosen_penguji_ids' => [$examiner->id],
        ])->assertRedirect(route('prodi.sempro.penjadwalan', $schedule));
        $this->put(route('prodi.sempro.penjadwalan.store', $schedule), [
            'waktu' => now()->addDay()->format('Y-m-d\TH:i'),
            'lokasi' => 'Ruang Seminar 1',
        ])->assertRedirect(route('prodi.sempro'));

        $this->assertDatabaseHas('jadwals', [
            'id' => $schedule->id,
            'status' => 'terjadwal',
        ]);
    }

    public function test_prodi_cannot_schedule_exam_with_past_time(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $prodi = User::factory()->create(['role' => 'prodi']);
        $examiner = User::factory()->create(['role' => 'dosen']);
        $task = TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Sistem Informasi Pengujian Jadwal',
            'status' => 'Disetujui',
        ]);
        $schedule = Jadwal::create([
            'user_id' => $student->id,
            'tugas_akhir_id' => $task->id,
            'jenis' => 'sempro',
            'status' => 'menunggu',
        ]);
        $schedule->penguji()->attach($examiner->id);

        $this->actingAs($prodi)
            ->put(route('prodi.sempro.penjadwalan.store', $schedule), [
                'waktu' => now()->subDay()->format('Y-m-d\TH:i'),
                'lokasi' => 'Ruang Seminar 1',
            ])
            ->assertSessionHasErrors('waktu');

        $this->assertNotSame('terjadwal', $schedule->fresh()->status);
    }

    public function test_search_only_returns_the_signed_in_students_records(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        TugasAkhir::create([
            'user_id' => $student->id,
            'judul' => 'Penelitian Saya',
            'topik' => 'Sistem Informasi',
            'status' => 'Menunggu',
        ]);
        TugasAkhir::create([
            'user_id' => $otherStudent->id,
            'judul' => 'Rahasia Mahasiswa Lain',
            'topik' => 'Sistem Informasi',
            'status' => 'Menunggu',
        ]);

        $this->actingAs($student)
            ->get(route('cari', ['q' => 'Sistem Informasi']))
            ->assertOk()
            ->assertSee('Penelitian Saya')
            ->assertDontSee('Rahasia Mahasiswa Lain');
    }

    public function test_student_can_change_password_after_confirming_current_password(): void
    {
        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'password' => Hash::make('Current-pass-123'),
        ]);

        $response = $this->actingAs($student)->post(route('profil.password'), [
            'current_password' => 'Current-pass-123',
            'password' => 'New-pass-456',
            'password_confirmation' => 'New-pass-456',
        ]);

        $response->assertRedirect(route('profil'));
        $this->assertTrue(Hash::check('New-pass-456', $student->fresh()->password));
    }

    public function test_student_can_save_profile_details_and_keep_phone_leading_zeroes(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($student)
            ->put(route('profil.data-diri'), [
                'angkatan' => 2024,
                'program_studi' => 'Sistem Informasi',
                'no_hp' => '0895340309099',
            ])
            ->assertRedirect(route('profil'));

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'angkatan' => 2024,
            'program_studi' => 'Sistem Informasi',
            'no_hp' => '0895340309099',
        ]);
        $this->actingAs($student)
            ->get(route('profil'))
            ->assertOk()
            ->assertSee('value="2024"', false)
            ->assertSee('value="0895340309099"', false)
            ->assertSee('value="Sistem Informasi"', false);
    }

    public function test_student_can_upload_a_profile_photo(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($student)
            ->post(route('profil.foto'), [
                'foto' => UploadedFile::fake()->createWithContent(
                    'profile.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
                ),
            ])
            ->assertRedirect(route('profil'));

        $this->assertNotNull($student->fresh()->foto_path);
        Storage::disk('public')->assertExists($student->fresh()->foto_path);
    }

    public function test_password_reset_otp_flow_updates_password(): void
    {
        Notification::fake();
        $student = User::factory()->create([
            'email' => 'otp-mahasiswa@example.test',
            'password' => Hash::make('Old-pass-123'),
        ]);

        $response = $this->post(route('password.email'), ['email' => $student->email]);
        $response->assertRedirect(route('verify-otp'));

        Notification::assertSentTo($student, \App\Notifications\PasswordResetOtp::class);

        // Get the sent OTP notification
        $sent = Notification::sent($student, \App\Notifications\PasswordResetOtp::class);
        $this->assertNotEmpty($sent);

        $otp = null;
        foreach ($sent as $notification) {
            $mail = $notification->toMail($student);
            foreach ($mail->introLines as $line) {
                if (preg_match('/^\d{6}$/', trim($line))) {
                    $otp = trim($line);
                    break 2;
                }
            }
        }
        $this->assertNotNull($otp, 'OTP should be found in notification');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);

        $this->post(route('verify-otp.submit'), ['otp' => $otp])
            ->assertRedirect(route('new-password'));

        $this->post(route('new-password.update'), [
            'password' => 'Otp-pass-456',
            'password_confirmation' => 'Otp-pass-456',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('Otp-pass-456', $student->fresh()->password));
    }

    public function test_password_reset_link_and_reset_token_update_the_password(): void
    {
        Notification::fake();
        $student = User::factory()->create([
            'email' => 'mahasiswa@example.test',
            'password' => Hash::make('Old-pass-123'),
        ]);

        $this->post(route('password.email'), ['email' => $student->email])
            ->assertRedirect()
            ->assertSessionHas('status');
        Notification::assertSentTo($student, ResetPassword::class);

        $token = Password::createToken($student);
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $student->email,
            'password' => 'Reset-pass-456',
            'password_confirmation' => 'Reset-pass-456',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('Reset-pass-456', $student->fresh()->password));
    }

    private function examDocumentUploads(): array
    {
        $uploads = [];
        foreach (Jadwal::REQUIRED_EXAM_DOCUMENTS as $key => $document) {
            $uploads[$key] = UploadedFile::fake()->create(
                str_replace(' ', '-', strtolower($document['nama'])) . '.pdf',
                10,
                'application/pdf'
            );
        }

        return ['dokumen' => $uploads];
    }

}
