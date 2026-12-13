<?php

namespace App\Http\Controllers;

use App\Models\TugasAkhir;
use App\Models\User;
use App\Notifications\MahasiswaNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class ProdiTugasAkhirController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => 'nullable|in:semua,Menunggu,Disetujui,Perlu Perbaikan,Ditolak',
            'q' => 'nullable|string|max:255',
        ]);

        $query = TugasAkhir::with([
            'mahasiswa',
            'calonDosen1',
            'calonDosen2',
            'calonDosen3',
            'dosenPembimbing1',
            'dosenPembimbing2',
        ]);

        if (($filters['status'] ?? 'semua') !== 'semua') {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['q'])) {
            $search = trim($filters['q']);
            $query->where(function ($query) use ($search) {
                $query->where('judul', 'like', '%' . $search . '%')
                    ->orWhereHas('mahasiswa', function ($query) use ($search) {
                        $query->where('name', 'like', '%' . $search . '%')
                            ->orWhere('nim', 'like', '%' . $search . '%');
                    });
            });
        }

        $pengajuan = $query->latest()->get();
        $statusCounts = TugasAkhir::query()
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return view('prodi.pengajuan-tugas-akhir', [
            'pengajuan' => $pengajuan,
            'filters' => [
                'status' => $filters['status'] ?? 'semua',
                'q' => $filters['q'] ?? '',
            ],
            'statusCounts' => $statusCounts,
        ]);
    }

    public function review(Request $request, TugasAkhir $tugasAkhir)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
        ]);
        $tugasAkhir->load(['mahasiswa', 'calonDosen1', 'calonDosen2', 'calonDosen3', 'dosenPembimbing1', 'dosenPembimbing2']);

        return view('prodi.periksa-judul', [
            'tugasAkhir' => $tugasAkhir,
            'judulSerupa' => $this->findSimilarTitles($tugasAkhir, $filters['q'] ?? ''),
            'search' => $filters['q'] ?? '',
        ]);
    }

    public function editPembimbing(TugasAkhir $tugasAkhir)
    {
        abort_unless($tugasAkhir->status === 'Disetujui', 404);

        $tugasAkhir->load(['mahasiswa', 'calonDosen1', 'calonDosen2', 'calonDosen3']);
        $suggestedIds = collect([
            $tugasAkhir->calon_dosen_1,
            $tugasAkhir->calon_dosen_2,
            $tugasAkhir->calon_dosen_3,
        ])->filter()->unique()->values();
        $rekomendasi = User::where('role', 'dosen')
            ->whereIn('id', $suggestedIds)
            ->get()
            ->sortBy(fn (User $item) => $suggestedIds->search($item->id))
            ->values();
        $dosen = $rekomendasi;
        $advisorWorkloads = $rekomendasi->mapWithKeys(function (User $advisor) {
            $count = TugasAkhir::where(function ($query) use ($advisor) {
                $query->where('dosen_pembimbing_1', $advisor->id)
                    ->orWhere('dosen_pembimbing_2', $advisor->id);
            })->distinct('user_id')->count('user_id');

            return [$advisor->id => $count];
        });

        return view('prodi.tetapkan-pembimbing', compact('tugasAkhir', 'dosen', 'rekomendasi', 'advisorWorkloads'));
    }

    public function update(Request $request, TugasAkhir $tugasAkhir)
    {
        if ($tugasAkhir->status !== 'Menunggu') {
            return back()->withErrors('Pengajuan ini tidak lagi menunggu pemeriksaan.');
        }

        $candidateIds = $this->candidateIds($tugasAkhir);
        $validated = $request->validate([
            'status' => 'required|in:Disetujui,Perlu Perbaikan,Ditolak',
            'dosen_pembimbing_1' => ['nullable', 'exists:users,id', Rule::in($candidateIds)],
            'dosen_pembimbing_2' => ['nullable', 'different:dosen_pembimbing_1', 'exists:users,id', Rule::in($candidateIds)],
            'catatan_prodi' => 'required_if:status,Perlu Perbaikan|nullable|string|max:2000',
        ]);

        if (
            !empty($validated['dosen_pembimbing_1'])
            !== !empty($validated['dosen_pembimbing_2'])
        ) {
            return back()->withErrors('Pilih kedua dosen pembimbing atau kosongkan keduanya.')->withInput();
        }

        if ($validated['status'] === 'Disetujui' && !empty($validated['dosen_pembimbing_1'])) {
            $this->ensureSelectedAdvisorsAreDosen($tugasAkhir, $validated);
        }

        $changes = [
            'status' => $validated['status'],
            'catatan_prodi' => $validated['catatan_prodi'] ?? null,
            'dosen_pembimbing_1' => $validated['dosen_pembimbing_1'] ?? null,
            'dosen_pembimbing_2' => $validated['dosen_pembimbing_2'] ?? null,
        ];

        if (
            $validated['status'] === 'Disetujui'
            && !empty($changes['dosen_pembimbing_1'])
            && ! $tugasAkhir->sk_pembimbing_diminta_at
        ) {
            $changes['sk_pembimbing_diminta_at'] = now();
        }

        $tugasAkhir->update($changes);
        $this->notifyStudentOfReview($tugasAkhir, $validated['status']);

        return redirect()->route('prodi.pengajuan-tugas-akhir')
            ->with('success', 'Hasil pemeriksaan judul berhasil disimpan.');
    }

    public function assignPembimbing(Request $request, TugasAkhir $tugasAkhir)
    {
        abort_unless($tugasAkhir->status === 'Disetujui', 404);

        $candidateIds = $this->candidateIds($tugasAkhir);
        $validated = $request->validate([
            'dosen_pembimbing_1' => ['required', 'different:dosen_pembimbing_2', 'exists:users,id', Rule::in($candidateIds)],
            'dosen_pembimbing_2' => ['required', 'different:dosen_pembimbing_1', 'exists:users,id', Rule::in($candidateIds)],
        ]);
        $this->ensureSelectedAdvisorsAreDosen($tugasAkhir, $validated);

        $changes = [
            ...$validated,
            'sk_pembimbing_diminta_at' => $tugasAkhir->sk_pembimbing_diminta_at ?? now(),
        ];
        $tugasAkhir->update($changes);
        $tugasAkhir->mahasiswa->notify(new MahasiswaNotification(
            'Dosen pembimbing tugas akhir telah ditetapkan.',
            route('tugas-akhir')
        ));

        return redirect()->route('prodi.pengajuan-tugas-akhir')
            ->with('success', 'Dosen pembimbing berhasil ditetapkan. Permintaan SK Pembimbing otomatis diteruskan ke TU.');
    }

    private function ensureSelectedAdvisorsAreDosen(TugasAkhir $tugasAkhir, array $validated): void
    {
        $candidateIds = $this->candidateIds($tugasAkhir);

        foreach (['dosen_pembimbing_1', 'dosen_pembimbing_2'] as $field) {
            if (
                isset($validated[$field])
                && (
                    !in_array((int) $validated[$field], $candidateIds, true)
                    || !User::where('id', $validated[$field])->where('role', 'dosen')->exists()
                )
            ) {
                abort(422, 'Pembimbing harus dipilih dari tiga calon dosen yang diusulkan mahasiswa.');
            }
        }
    }

    private function candidateIds(TugasAkhir $tugasAkhir): array
    {
        return collect([
            $tugasAkhir->calon_dosen_1,
            $tugasAkhir->calon_dosen_2,
            $tugasAkhir->calon_dosen_3,
        ])->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    private function findSimilarTitles(TugasAkhir $current, string $search = ''): Collection
    {
        $normalize = fn (string $title) => preg_replace(
            '/[^\pL\pN\s]/u',
            ' ',
            mb_strtolower($title)
        );
        $currentTitle = preg_replace('/\s+/', ' ', trim($normalize($current->judul)));
        $search = preg_replace('/\s+/', ' ', trim($normalize($search)));
        $matches = collect();

        TugasAkhir::with('mahasiswa')
            ->where('id', '!=', $current->id)
            ->get()
            ->each(function (TugasAkhir $item) use ($currentTitle, $search, $normalize, $matches) {
                $candidateTitle = preg_replace('/\s+/', ' ', trim($normalize($item->judul)));
                if ($search !== '' && !str_contains($candidateTitle, $search)) {
                    return;
                }

                similar_text($currentTitle, $candidateTitle, $similarity);

                if ($search !== '' || $similarity >= 80) {
                    $matches->push([
                        'judul' => $item->judul,
                        'mahasiswa' => $item->mahasiswa->name,
                        'similarity' => round($similarity),
                    ]);
                }
            });

        return $matches->sortByDesc('similarity')->take(5)->values();
    }

    private function notifyStudentOfReview(TugasAkhir $tugasAkhir, string $status): void
    {
        $message = $status === 'Perlu Perbaikan'
            ? 'Pengajuan judul perlu diperbaiki: ' . $tugasAkhir->catatan_prodi
            : ($status === 'Disetujui'
                ? 'Judul tugas akhir telah disetujui.'
                : 'Pengajuan judul tugas akhir ditolak.');

        $tugasAkhir->mahasiswa->notify(new MahasiswaNotification(
            $message,
            route('tugas-akhir')
        ));
    }
}
