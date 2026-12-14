<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\TugasAkhir;
use App\Models\User;
use App\Notifications\MahasiswaNotification;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProdiJadwalController extends Controller
{
    public function index()
    {
        $jadwal = Jadwal::with(['mahasiswa', 'tugasAkhir', 'penguji'])
            ->whereNotIn('status', ['menunggu_validasi_tu', 'perlu_perbaikan_berkas'])
            ->latest()
            ->get();
        $mahasiswa = User::where('role', 'mahasiswa')
            ->whereIn('id', TugasAkhir::select('user_id')->distinct())
            ->orderBy('name')
            ->get();

        return view('prodi.jadwal', compact('jadwal', 'mahasiswa'));
    }

    public function sempro(Request $request)
    {
        return $this->indexByJenis($request, 'sempro');
    }

    public function sidang(Request $request)
    {
        return $this->indexByJenis($request, 'sidang');
    }

    private function indexByJenis(Request $request, string $jenis)
    {
        $validated = $request->validate([
            'q' => 'nullable|string|max:255',
        ]);
        $query = Jadwal::with(['mahasiswa', 'tugasAkhir', 'penguji'])
            ->where('jenis', $jenis)
            ->whereNotIn('status', ['menunggu_validasi_tu', 'perlu_perbaikan_berkas']);

        if (!empty($validated['q'])) {
            $search = trim($validated['q']);
            $query->where(function (Builder $query) use ($search) {
                $query->whereHas('mahasiswa', function (Builder $query) use ($search) {
                    $query->where('name', 'like', '%' . $search . '%')
                        ->orWhere('nim', 'like', '%' . $search . '%');
                })->orWhereHas('tugasAkhir', function (Builder $query) use ($search) {
                    $query->where('judul', 'like', '%' . $search . '%');
                });
            });
        }

        $jadwal = $query->latest()->get();
        $judul = $jenis === 'sempro' ? 'Kelola Sempro' : 'Kelola Sidang';
        $description = $jenis === 'sempro'
            ? 'Kelola pendaftaran, jadwal, dan hasil seminar proposal.'
            : 'Kelola pendaftaran, jadwal, dan hasil Sidang/Komprehensif.';
        $dosen = User::where('role', 'dosen')->orderBy('name')->get();

        return view('prodi.kelola-ujian', compact('jadwal', 'jenis', 'judul', 'description', 'dosen'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'jenis' => 'required|in:bimbingan',
            'waktu' => 'required|date|after:now',
            'lokasi' => 'required|string|max:255',
            'dosen_penguji' => 'required|string|max:255',
        ]);

        $mahasiswa = User::where('role', 'mahasiswa')->find($validated['user_id']);
        if (!$mahasiswa) {
            return back()->withErrors(['user_id' => 'Pilih akun mahasiswa yang valid.'])->withInput();
        }

        $tugasAkhir = TugasAkhir::where('user_id', $mahasiswa->id)->latest()->first();
        if (!$tugasAkhir) {
            return back()->withErrors(['user_id' => 'Mahasiswa harus memiliki pengajuan tugas akhir.'])->withInput();
        }

        $jadwal = Jadwal::create([
            ...$validated,
            'tugas_akhir_id' => $tugasAkhir->id,
            'status' => 'terjadwal',
        ]);
        $mahasiswa->notify(new MahasiswaNotification(
            'Jadwal ' . $jadwal->jenis . ' telah ditetapkan.',
            route('jadwal')
        ));

        return redirect()->route('prodi.jadwal')->with('success', 'Jadwal berhasil dibuat.');
    }

    public function tetapkan(Request $request, Jadwal $jadwal)
    {
        if ($jadwal->jenis === 'sempro') {
            return $this->scheduleSempro($request, $jadwal);
        }

        if (in_array($jadwal->status, ['ditolak', 'selesai'], true)) {
            return back()->withErrors('Pendaftaran yang ditolak atau selesai tidak dapat diubah.');
        }

        if ($jadwal->jenis === 'sidang' && !in_array($jadwal->status, ['menunggu', 'terjadwal'], true)) {
            return back()->withErrors('Pendaftaran hanya dapat dijadwalkan setelah berkas disetujui TU.');
        }

        $validated = $request->validate([
            'waktu' => 'required|date|after:now',
            'lokasi' => 'required|string|max:255',
        ]);
        $examiners = $this->validateExaminers($request);

        $changes = [
            ...$validated,
            'dosen_penguji' => $examiners['label'],
            'status' => 'terjadwal',
            'catatan' => null,
        ];

        if ($jadwal->jenis === 'sidang' && ! $jadwal->sk_tim_penguji_diminta_at) {
            $changes['sk_tim_penguji_diminta_at'] = now();
        }

        $jadwal->update($changes);
        if ($examiners['ids'] !== null) {
            $jadwal->penguji()->sync($examiners['ids']);
        }
        $jadwal->mahasiswa->notify(new MahasiswaNotification(
            'Jadwal ' . $jadwal->jenis . ' telah ditetapkan atau diperbarui.',
            route('jadwal')
        ));

        return $this->redirectToStage($jadwal, 'Jadwal berhasil ditetapkan.', $request->input('return_to'));
    }

    public function assignSemproExaminers(Request $request, Jadwal $jadwal)
    {
        return $this->assignExaminerTeam($request, $jadwal, 'sempro');
    }

    public function assignSidangExaminers(Request $request, Jadwal $jadwal)
    {
        return $this->assignExaminerTeam($request, $jadwal, 'sidang');
    }

    private function assignExaminerTeam(Request $request, Jadwal $jadwal, string $jenis)
    {
        abort_unless($jadwal->jenis === $jenis, 404);

        if ($jadwal->status !== 'menunggu') {
            return back()->withErrors('Tim penguji hanya dapat ditetapkan setelah berkas disetujui TU dan sebelum jadwal dibuat.');
        }
        $request->validate([
            'dosen_penguji_ids' => 'required|array|min:1',
        ]);
        $examiners = $this->validateExaminers($request);

        $jadwal->update(['dosen_penguji' => $examiners['label']]);
        $jadwal->penguji()->sync($examiners['ids']);
        $scheduleRoute = $jenis === 'sempro'
            ? 'prodi.sempro.penjadwalan'
            : 'prodi.sidang.penjadwalan';

        return redirect()->route($scheduleRoute, $jadwal)
            ->with('success', 'Tim penguji ditetapkan. Lengkapi waktu dan lokasi ujian.');
    }

    public function editSemproSchedule(Jadwal $jadwal)
    {
        return $this->editExamSchedule($jadwal, 'sempro');
    }

    public function editSidangSchedule(Jadwal $jadwal)
    {
        return $this->editExamSchedule($jadwal, 'sidang');
    }

    private function editExamSchedule(Jadwal $jadwal, string $jenis)
    {
        abort_unless($jadwal->jenis === $jenis, 404);
        if (!in_array($jadwal->status, ['menunggu', 'terjadwal'], true)) {
            return redirect()->route($jenis === 'sempro' ? 'prodi.sempro' : 'prodi.sidang')
                ->withErrors('Pendaftaran ujian ini tidak dapat dijadwalkan.');
        }

        $jadwal->load(['mahasiswa', 'tugasAkhir', 'penguji']);

        if ($jadwal->penguji->isEmpty() && blank($jadwal->dosen_penguji)) {
            return redirect()->route($jenis === 'sempro' ? 'prodi.sempro' : 'prodi.sidang')
                ->withErrors('Tetapkan tim penguji sebelum membuka penjadwalan ujian.');
        }

        $jenisLabel = $jenis === 'sempro' ? 'Seminar Proposal' : 'Sidang/Komprehensif';

        return view('prodi.penjadwalan-ujian', compact('jadwal', 'jenis', 'jenisLabel'));
    }

    public function scheduleSempro(Request $request, Jadwal $jadwal)
    {
        return $this->scheduleExam($request, $jadwal, 'sempro');
    }

    public function scheduleSidang(Request $request, Jadwal $jadwal)
    {
        return $this->scheduleExam($request, $jadwal, 'sidang');
    }

    private function scheduleExam(Request $request, Jadwal $jadwal, string $jenis)
    {
        abort_unless($jadwal->jenis === $jenis, 404);
        if (!in_array($jadwal->status, ['menunggu', 'terjadwal'], true)) {
            return back()->withErrors('Pendaftaran ujian ini tidak dapat dijadwalkan.');
        }

        $jadwal->loadMissing(['mahasiswa', 'penguji']);
        if ($jadwal->penguji->isEmpty() && blank($jadwal->dosen_penguji)) {
            return redirect()->route($jenis === 'sempro' ? 'prodi.sempro' : 'prodi.sidang')
                ->withErrors('Tetapkan tim penguji sebelum menyimpan jadwal ujian.');
        }

        $validated = $request->validate([
            'waktu' => 'required|date|after:now',
            'lokasi' => 'required|string|max:255',
        ]);
        $isReschedule = $jadwal->status === 'terjadwal';
        $changes = [
            ...$validated,
            'status' => 'terjadwal',
            'catatan' => null,
        ];

        if (!$jadwal->sk_tim_penguji_diminta_at) {
            $changes['sk_tim_penguji_diminta_at'] = now();
        }

        $jadwal->update($changes);
        $jenisLabel = $jenis === 'sempro' ? 'Seminar Proposal' : 'Sidang/Komprehensif';
        $jadwal->mahasiswa->notify(new MahasiswaNotification(
            $isReschedule ? 'Jadwal '.$jenisLabel.' diperbarui.' : 'Jadwal '.$jenisLabel.' telah ditetapkan.',
            route('jadwal')
        ));

        foreach ($jadwal->penguji as $penguji) {
            $penguji->notify(new MahasiswaNotification(
                $isReschedule ? 'Jadwal '.$jenisLabel.' diperbarui.' : 'Anda ditetapkan sebagai penguji '.$jenisLabel.'.',
                route('dosen.jadwal')
            ));
        }

        return redirect()->route($jenis === 'sempro' ? 'prodi.sempro' : 'prodi.sidang')
            ->with('success', $isReschedule ? 'Jadwal '.$jenisLabel.' berhasil diperbarui.' : 'Jadwal '.$jenisLabel.' berhasil disimpan dan dibagikan.');
    }

    public function tolak(Request $request, Jadwal $jadwal)
    {
        if ($jadwal->status !== 'menunggu') {
            return back()->withErrors('Hanya pendaftaran yang menunggu yang dapat ditolak.');
        }

        $validated = $request->validate([
            'catatan' => 'nullable|string|max:2000',
        ]);

        $jadwal->update([
            'status' => 'ditolak',
            'catatan' => $validated['catatan'] ?? null,
        ]);
        $jadwal->mahasiswa->notify(new MahasiswaNotification(
            'Pendaftaran ' . $jadwal->jenis . ' ditolak oleh Prodi.',
            route($jadwal->jenis === 'sempro' ? 'tugas-akhir.daftar-sempro' : 'tugas-akhir.daftar-sidang')
        ));

        return $this->redirectToStage($jadwal, 'Pendaftaran ditolak.', $request->input('return_to'));
    }

    public function selesai(Request $request, Jadwal $jadwal)
    {
        if ($jadwal->status !== 'terjadwal' || !$jadwal->waktu || $jadwal->waktu->isFuture()) {
            return back()->withErrors('Jadwal hanya dapat ditandai selesai setelah waktu pelaksanaan.');
        }

        $examinerIds = $jadwal->penguji()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
        $validated = $request->validate([
            'penguji_hadir' => $examinerIds
                ? ['required', 'array', 'min:1']
                : ['nullable', 'array'],
            'penguji_hadir.*' => ['integer', 'distinct', Rule::in($examinerIds)],
        ], [
            'penguji_hadir.required' => 'Pilih setidaknya satu penguji yang hadir sebelum menyelesaikan ujian.',
            'penguji_hadir.min' => 'Pilih setidaknya satu penguji yang hadir sebelum menyelesaikan ujian.',
        ]);
        $presentExaminerIds = array_map('intval', $validated['penguji_hadir'] ?? []);

        DB::transaction(function () use ($jadwal, $examinerIds, $presentExaminerIds) {
            if ($examinerIds) {
                $attendance = collect($examinerIds)
                    ->mapWithKeys(fn (int $id) => [$id => ['hadir' => in_array($id, $presentExaminerIds, true)]])
                    ->all();
                $jadwal->penguji()->sync($attendance);
            }

            $jadwal->update(['status' => 'selesai']);
        });
        $jadwal->mahasiswa->notify(new MahasiswaNotification(
            'Jadwal ' . $jadwal->jenis . ' telah ditandai selesai.',
            route($jadwal->jenis === 'sempro' ? 'tugas-akhir.daftar-sempro' : ($jadwal->jenis === 'sidang' ? 'tugas-akhir.daftar-sidang' : 'jadwal'))
        ));

        return $this->redirectToStage($jadwal, 'Jadwal ditandai selesai.', $request->input('return_to'));
    }

    private function redirectToStage(Jadwal $jadwal, string $message, ?string $returnTo = null)
    {
        $route = $returnTo === $jadwal->jenis
            ? ($jadwal->jenis === 'sempro' ? 'prodi.sempro' : 'prodi.sidang')
            : 'prodi.jadwal';

        return redirect()->route($route)->with('success', $message);
    }

    private function validateExaminers(Request $request): array
    {
        $validated = $request->validate([
            'dosen_penguji' => 'nullable|string|max:255',
            'dosen_penguji_ids' => 'nullable|array|min:1',
            'dosen_penguji_ids.*' => 'required|distinct|exists:users,id',
        ]);
        $ids = $validated['dosen_penguji_ids'] ?? null;

        if (!$ids) {
            if (empty($validated['dosen_penguji'])) {
                throw ValidationException::withMessages([
                    'dosen_penguji' => 'Pilih tim penguji dari dosen atau masukkan nama tim penguji.',
                ]);
            }

            return ['label' => $validated['dosen_penguji'], 'ids' => null];
        }

        $lecturers = User::where('role', 'dosen')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        if ($lecturers->count() !== count(array_unique($ids))) {
            throw ValidationException::withMessages([
                'dosen_penguji_ids' => 'Semua anggota tim penguji harus berasal dari akun dosen.',
            ]);
        }

        $names = collect($ids)->map(fn ($id) => $lecturers->get($id)->name);

        return ['label' => $names->implode(', '), 'ids' => $ids];
    }
}
