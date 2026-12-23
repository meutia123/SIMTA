
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DosenDashboardController;
use App\Http\Controllers\DosenNilaiController;
use App\Http\Controllers\DosenProfileController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\MahasiswaDashboardController;
use App\Http\Controllers\MahasiswaNotificationController;
use App\Http\Controllers\MahasiswaSearchController;
use App\Http\Controllers\ProdiDashboardController;
use App\Http\Controllers\ProdiJadwalController;
use App\Http\Controllers\ProdiMonitoringController;
use App\Http\Controllers\ProdiProfileController;
use App\Http\Controllers\ProdiTugasAkhirController;
use App\Http\Controllers\ProdiValidasiNilaiController;
use App\Http\Controllers\TuDocumentController;
use App\Http\Controllers\TuAccountApprovalController;
use App\Http\Controllers\TugasAkhirController;
use App\Http\Controllers\TuProfileController;
use App\Http\Controllers\TuSuratKeputusanController;
use App\Http\Controllers\TuValidasiBerkasController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::view('/forgot-password', 'auth.forgot-password')->name('forgot-password');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
    Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('verify-otp')->middleware('throttle:6,1');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('verify-otp.submit')->middleware('throttle:6,1');
    Route::get('/new-password', [AuthController::class, 'showOtpNewPassword'])->name('new-password')->middleware('throttle:6,1');
    Route::post('/new-password', [AuthController::class, 'resetPasswordFromOtp'])->name('new-password.update')->middleware('throttle:6,1');
    Route::view('/logout/success', 'auth.logout-success')->name('logout.success');
});

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::get('/account/status', [AuthController::class, 'accountStatus'])->name('account.status');
});

Route::middleware(['auth', 'account.active', 'role:mahasiswa'])->group(function () {
    Route::get('/dashboard', [MahasiswaDashboardController::class, 'index'])->name('dashboard');

    Route::get('/tugas-akhir', [TugasAkhirController::class, 'index'])->name('tugas-akhir');
    Route::post('/tugas-akhir', [TugasAkhirController::class, 'store'])->name('tugas-akhir.store');
    Route::get('/tugas-akhir/ajukan-judul', [TugasAkhirController::class, 'ajukanJudul'])->name('tugas-akhir.ajukan-judul');
    Route::get('/tugas-akhir/daftar-sempro', [TugasAkhirController::class, 'daftarSempro'])->name('tugas-akhir.daftar-sempro');
    Route::post('/tugas-akhir/daftar-sempro', [TugasAkhirController::class, 'ajukanSempro'])->name('tugas-akhir.daftar-sempro.store');
    Route::get('/tugas-akhir/daftar-sidang', [TugasAkhirController::class, 'daftarSidang'])->name('tugas-akhir.daftar-sidang');
    Route::post('/tugas-akhir/daftar-sidang', [TugasAkhirController::class, 'ajukanSidang'])->name('tugas-akhir.daftar-sidang.store');
    Route::get('/dokumen', [TugasAkhirController::class, 'dokumen'])->name('dokumen');
    Route::post('/dokumen/upload', [TugasAkhirController::class, 'uploadDokumen'])->name('dokumen.upload');
    Route::delete('/dokumen/{document}', [TugasAkhirController::class, 'hapusDokumen'])->name('dokumen.hapus');
    Route::get('/dokumen/{document}/download', [TugasAkhirController::class, 'downloadDokumen'])->name('dokumen.download');
    Route::get('/jadwal', [TugasAkhirController::class, 'jadwal'])->name('jadwal');
    Route::get('/profil', fn () => view('mahasiswa.pages.profil'))->name('profil');
    Route::put('/profil/data-diri', [AuthController::class, 'updateProfileData'])->name('profil.data-diri');
    Route::post('/profil/password', [AuthController::class, 'updatePassword'])->name('profil.password');
    Route::post('/profil/foto', [AuthController::class, 'updateProfilePhoto'])->name('profil.foto');
    Route::get('/cari', [MahasiswaSearchController::class, 'index'])->name('cari');
    Route::get('/notifikasi', [MahasiswaNotificationController::class, 'index'])->name('notifikasi');
});

Route::middleware(['auth', 'account.active', 'role:dosen'])->group(function () {
    Route::get('/dosen/dashboard', [DosenDashboardController::class, 'index'])->name('dosen.dashboard');
    Route::get('/dosen/mahasiswa', [DosenDashboardController::class, 'mahasiswa'])->name('dosen.mahasiswa');
    Route::get('/dosen/mahasiswa/{tugasAkhir}', [DosenDashboardController::class, 'detailMahasiswa'])->name('dosen.mahasiswa.show');
    Route::get('/dosen/jadwal', [DosenDashboardController::class, 'jadwal'])->name('dosen.jadwal');
    Route::get('/dosen/input-nilai', [DosenDashboardController::class, 'inputNilai'])->name('dosen.input-nilai');
    Route::get('/dosen/jadwal/{jadwal}/nilai/lihat', [DosenNilaiController::class, 'show'])->name('dosen.nilai.show');
    Route::get('/dosen/jadwal/{jadwal}/nilai', [DosenNilaiController::class, 'edit'])->name('dosen.nilai');
    Route::post('/dosen/jadwal/{jadwal}/nilai', [DosenNilaiController::class, 'store'])->name('dosen.nilai.store');
    Route::get('/dosen/keterlibatan', [DosenDashboardController::class, 'keterlibatan'])->name('dosen.keterlibatan');
    Route::get('/dosen/keterlibatan/export', [DosenDashboardController::class, 'exportKeterlibatan'])->name('dosen.keterlibatan.export');
    Route::get('/dosen/dokumen', [DosenDashboardController::class, 'dokumen'])->name('dosen.dokumen');
    Route::get('/dosen/dokumen/{document}/download', [DosenDashboardController::class, 'downloadDocument'])->name('dosen.dokumen.download');
    Route::get('/dosen/profil', [DosenProfileController::class, 'index'])->name('dosen.profil');
    Route::post('/dosen/profil/foto', [DosenProfileController::class, 'updatePhoto'])->name('dosen.profil.foto');
    Route::post('/dosen/profil/password', [DosenProfileController::class, 'updatePassword'])->name('dosen.profil.password');
});

Route::middleware(['auth', 'account.active', 'role:prodi'])->group(function () {
    Route::get('/prodi/dashboard', [ProdiDashboardController::class, 'index'])->name('prodi.dashboard');
    Route::get('/prodi/jadwal', [ProdiJadwalController::class, 'sempro'])->name('prodi.jadwal');
    Route::post('/prodi/jadwal', [ProdiJadwalController::class, 'store'])->name('prodi.jadwal.store');
    Route::put('/prodi/jadwal/{jadwal}/tetapkan', [ProdiJadwalController::class, 'tetapkan'])->name('prodi.jadwal.tetapkan');
    Route::get('/prodi/profil', [ProdiProfileController::class, 'index'])->name('prodi.profil');
    Route::post('/prodi/profil/foto', [ProdiProfileController::class, 'updatePhoto'])->name('prodi.profil.foto');
    Route::post('/prodi/profil/password', [ProdiProfileController::class, 'updatePassword'])->name('prodi.profil.password');
    Route::get('/prodi/progres-mahasiswa', [ProdiMonitoringController::class, 'progress'])->name('prodi.progres-mahasiswa');
    Route::get('/prodi/laporan', [ProdiMonitoringController::class, 'report'])->name('prodi.laporan');
    Route::get('/prodi/laporan/export', [ProdiMonitoringController::class, 'exportReport'])->name('prodi.laporan.export');
    Route::get('/prodi/rekap-dosen', [ProdiMonitoringController::class, 'lecturerInvolvement'])->name('prodi.rekap-dosen');
    Route::get('/prodi/rekap-dosen/export', [ProdiMonitoringController::class, 'exportLecturerInvolvement'])->name('prodi.rekap-dosen.export');
    Route::get('/prodi/validasi-nilai', [ProdiValidasiNilaiController::class, 'index'])->name('prodi.validasi-nilai');
    Route::get('/prodi/validasi-nilai/{jadwal}', [ProdiValidasiNilaiController::class, 'show'])->name('prodi.validasi-nilai.show');
    Route::patch('/prodi/validasi-nilai/{jadwal}/validate', [ProdiValidasiNilaiController::class, 'validateGrade'])->name('prodi.validasi-nilai.validate');
    Route::patch('/prodi/validasi-nilai/{jadwal}/return', [ProdiValidasiNilaiController::class, 'returnToLecturer'])->name('prodi.validasi-nilai.return');
    Route::get('/prodi/pengajuan-tugas-akhir', [ProdiTugasAkhirController::class, 'index'])->name('prodi.pengajuan-tugas-akhir');
    Route::get('/prodi/pengajuan-tugas-akhir/{tugasAkhir}/periksa', [ProdiTugasAkhirController::class, 'review'])->name('prodi.pengajuan-tugas-akhir.review');
    Route::get('/prodi/pengajuan-tugas-akhir/{tugasAkhir}/pembimbing', [ProdiTugasAkhirController::class, 'editPembimbing'])->name('prodi.pengajuan-tugas-akhir.pembimbing');
    Route::put('/prodi/pengajuan-tugas-akhir/{tugasAkhir}/pembimbing', [ProdiTugasAkhirController::class, 'assignPembimbing'])->name('prodi.pengajuan-tugas-akhir.pembimbing.update');
    Route::put('/prodi/pengajuan-tugas-akhir/{tugasAkhir}', [ProdiTugasAkhirController::class, 'update'])->name('prodi.pengajuan-tugas-akhir.update');
    Route::get('/prodi/sempro', [ProdiJadwalController::class, 'sempro'])->name('prodi.sempro');
    Route::post('/prodi/sempro/{jadwal}/penguji', [ProdiJadwalController::class, 'assignSemproExaminers'])->name('prodi.sempro.penguji');
    Route::get('/prodi/sempro/{jadwal}/jadwalkan', [ProdiJadwalController::class, 'editSemproSchedule'])->name('prodi.sempro.penjadwalan');
    Route::put('/prodi/sempro/{jadwal}/jadwalkan', [ProdiJadwalController::class, 'scheduleSempro'])->name('prodi.sempro.penjadwalan.store');
    Route::get('/prodi/sidang', [ProdiJadwalController::class, 'sidang'])->name('prodi.sidang');
    Route::post('/prodi/sidang/{jadwal}/penguji', [ProdiJadwalController::class, 'assignSidangExaminers'])->name('prodi.sidang.penguji');
    Route::get('/prodi/sidang/{jadwal}/jadwalkan', [ProdiJadwalController::class, 'editSidangSchedule'])->name('prodi.sidang.penjadwalan');
    Route::put('/prodi/sidang/{jadwal}/jadwalkan', [ProdiJadwalController::class, 'scheduleSidang'])->name('prodi.sidang.penjadwalan.store');
    Route::patch('/prodi/jadwal/{jadwal}/tolak', [ProdiJadwalController::class, 'tolak'])->name('prodi.jadwal.tolak');
    Route::patch('/prodi/jadwal/{jadwal}/selesai', [ProdiJadwalController::class, 'selesai'])->name('prodi.jadwal.selesai');
});

Route::middleware(['auth', 'account.active', 'role:tu'])->group(function () {
    Route::get('/tu/dashboard', [TuSuratKeputusanController::class, 'dashboard'])->name('tu.dashboard');
    Route::get('/tu/akun-pendaftar', [TuAccountApprovalController::class, 'index'])->name('tu.akun-pendaftar');
    Route::get('/tu/akun-pendaftar/{user}/ktm', [TuAccountApprovalController::class, 'downloadKtm'])->name('tu.akun-pendaftar.ktm');
    Route::patch('/tu/akun-pendaftar/{user}/setujui', [TuAccountApprovalController::class, 'approve'])->name('tu.akun-pendaftar.approve');
    Route::patch('/tu/akun-pendaftar/{user}/tolak', [TuAccountApprovalController::class, 'reject'])->name('tu.akun-pendaftar.reject');
    Route::get('/tu/dokumen', [TuDocumentController::class, 'index'])->name('tu.dokumen');
    Route::post('/tu/dokumen', [TuDocumentController::class, 'store'])->name('tu.dokumen.store');
    Route::get('/tu/dokumen/{document}/download', [TuDocumentController::class, 'download'])->name('tu.dokumen.download');
    Route::put('/tu/dokumen/{document}', [TuDocumentController::class, 'update'])->name('tu.dokumen.update');
    Route::delete('/tu/dokumen/{document}', [TuDocumentController::class, 'destroy'])->name('tu.dokumen.destroy');
    Route::get('/tu/validasi-berkas', [TuValidasiBerkasController::class, 'index'])
    ->name('tu.validasi-berkas');
    Route::put('/tu/validasi-berkas/{document}', [TuValidasiBerkasController::class, 'update'])
    ->name('tu.validasi-berkas.update');
    Route::get('/tu/administrasi-dokumen', [TuSuratKeputusanController::class, 'index'])->name('tu.administrasi-dokumen');
    Route::get('/tu/administrasi-sk', fn () => redirect()->route('tu.administrasi-dokumen'))->name('tu.administrasi-sk');
    Route::post('/tu/administrasi-dokumen/sidang/{jadwal}/berita-acara', [TuSuratKeputusanController::class, 'storeBeritaAcara'])
        ->name('tu.administrasi-dokumen.berita-acara.store');
    Route::get('/tu/proses-sk/{jenis}/{id}', [TuSuratKeputusanController::class, 'process'])
        ->whereNumber('id')
        ->name('tu.proses-sk');
    Route::post('/tu/proses-sk/{jenis}/{id}', [TuSuratKeputusanController::class, 'issue'])
        ->whereNumber('id')
        ->name('tu.proses-sk.store');
    Route::get('/tu/profil', [TuProfileController::class, 'index'])->name('tu.profil');
    Route::post('/tu/profil/foto', [TuProfileController::class, 'updatePhoto'])->name('tu.profil.foto');
    Route::post('/tu/profil/password', [TuProfileController::class, 'updatePassword'])->name('tu.profil.password');
});

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/surat-keputusan/{jenis}/{id}/unduh', [TuSuratKeputusanController::class, 'download'])
        ->whereNumber('id')
        ->name('surat-keputusan.download');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
