<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\JadwalPenilaian;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DosenNilaiController extends Controller
{
    public function edit(Jadwal $jadwal)
    {
        $this->ensureCanSubmit($jadwal);
        $jadwal->load(['mahasiswa', 'tugasAkhir', 'penguji', 'penilaians.dosen']);

        return view('dosen.nilai', [
            'jadwal' => $jadwal,
            'readOnly' => false,
            'roleFlags' => $this->roleFlags($jadwal),
            'penilaianSaya' => $jadwal->penilaians->firstWhere('dosen_id', Auth::id()),
        ]);
    }

    public function show(Jadwal $jadwal)
    {
        $this->ensureInvolvement($jadwal);
        abort_unless($jadwal->nilai !== null && $jadwal->hasil !== null, 404);

        $jadwal->load(['mahasiswa', 'tugasAkhir', 'penguji', 'penilaians.dosen']);

        return view('dosen.nilai', [
            'jadwal' => $jadwal,
            'readOnly' => true,
            'roleFlags' => $this->roleFlags($jadwal),
            'penilaianSaya' => $jadwal->penilaians->firstWhere('dosen_id', Auth::id()),
        ]);
    }

    public function store(Request $request, Jadwal $jadwal)
    {
        $this->ensureCanSubmit($jadwal);
        $jadwal->load(['tugasAkhir', 'penguji']);
        $roleFlags = $this->roleFlags($jadwal);

        abort_unless($roleFlags['penguji'] || $roleFlags['pembimbing'], 403);

        $rules = [];
        if ($roleFlags['penguji']) {
            $rules += [
                'nilai_sistematika' => 'required|numeric|min:0|max:100',
                'nilai_konten' => 'required|numeric|min:0|max:100',
                'nilai_presentasi' => 'required|numeric|min:0|max:100',
            ];
        }
        if ($roleFlags['pembimbing']) {
            $rules['nilai_pembimbing'] = 'required|numeric|min:0|max:100';
        }

        $validated = $request->validate($rules);
        $data = [];

        if ($roleFlags['penguji']) {
            $data += [
                'nilai_sistematika' => $validated['nilai_sistematika'],
                'nilai_konten' => $validated['nilai_konten'],
                'nilai_presentasi' => $validated['nilai_presentasi'],
            ];
        }
        if ($roleFlags['pembimbing']) {
            $data['nilai_pembimbing'] = $validated['nilai_pembimbing'];
        }

        $lengkap = DB::transaction(function () use ($jadwal, $data) {
            JadwalPenilaian::updateOrCreate(
                ['jadwal_id' => $jadwal->id, 'dosen_id' => Auth::id()],
                $data
            );

            $jadwal->load(['tugasAkhir', 'penguji', 'penilaians']);

            return $this->hitungDanSimpanNilaiAkhir($jadwal);
        });

        $pesan = $lengkap
            ? 'Seluruh nilai penguji yang hadir (termasuk pembimbing) sudah terkumpul. Nilai akhir dikirim untuk menunggu validasi Prodi.'
            : 'Penilaian Anda berhasil disimpan. Sistem masih menunggu penilaian dosen lain yang diperlukan.';

        return redirect()->route('dosen.input-nilai')->with('success', $pesan);
    }

    private function hitungDanSimpanNilaiAkhir(Jadwal $jadwal): bool
    {
        $jadwal->loadMissing(['tugasAkhir', 'penguji', 'penilaians']);
        $pengujiIds = $this->pengujiHadirIds($jadwal);

        // Kedua pembimbing yang ditetapkan wajib mengisi komponen D.
        $pembimbingIds = collect([
            $jadwal->tugasAkhir?->dosen_pembimbing_1,
            $jadwal->tugasAkhir?->dosen_pembimbing_2,
        ])->filter()->map(fn ($id) => (int) $id)->unique()->values();

        $penilaianByDosen = $jadwal->penilaians->keyBy('dosen_id');

        $semuaPengujiSudahMenilai = $pengujiIds->isNotEmpty()
            && $pengujiIds->every(function ($id) use ($penilaianByDosen) {
                $penilaian = $penilaianByDosen->get($id);

                return $penilaian
                    && $penilaian->nilai_sistematika !== null
                    && $penilaian->nilai_konten !== null
                    && $penilaian->nilai_presentasi !== null;
            });

        $semuaPembimbingSudahMenilai = $pembimbingIds->isNotEmpty()
            && $pembimbingIds->every(function ($id) use ($penilaianByDosen) {
                $penilaian = $penilaianByDosen->get($id);

                return $penilaian && $penilaian->nilai_pembimbing !== null;
            });

        if (! $semuaPengujiSudahMenilai || ! $semuaPembimbingSudahMenilai) {
            $changes = [
                'nilai' => null,
                'hasil' => null,
                'dosen_penilai_id' => null,
            ];

            if ($jadwal->status_validasi_nilai !== 'dikembalikan') {
                $changes['status_validasi_nilai'] = null;
                $changes['catatan_validasi_nilai'] = null;
            }

            $jadwal->update($changes);

            return false;
        }

        $nilaiA = round($pengujiIds->map(
            fn ($id) => (float) $penilaianByDosen->get($id)->nilai_sistematika
        )->avg(), 2);
        $nilaiB = round($pengujiIds->map(
            fn ($id) => (float) $penilaianByDosen->get($id)->nilai_konten
        )->avg(), 2);
        $nilaiC = round($pengujiIds->map(
            fn ($id) => (float) $penilaianByDosen->get($id)->nilai_presentasi
        )->avg(), 2);
        $nilaiD = round($pembimbingIds->map(
            fn ($id) => (float) $penilaianByDosen->get($id)->nilai_pembimbing
        )->avg(), 2);

        $bobot = $jadwal->jenis === 'sempro'
            ? ['A' => 30, 'B' => 35, 'C' => 15, 'D' => 20]
            : ['A' => 15, 'B' => 50, 'C' => 15, 'D' => 20];

        $nilaiAkhir = round((
            $nilaiA * $bobot['A']
            + $nilaiB * $bobot['B']
            + $nilaiC * $bobot['C']
            + $nilaiD * $bobot['D']
        ) / 100, 2);

        if ($jadwal->jenis === 'sempro') {
            $hasil = $nilaiAkhir > 80
                ? 'Diterima'
                : ($nilaiAkhir >= 65 ? 'Diterima dengan Perbaikan' : 'Ditolak');
        } else {
            $hasil = $nilaiAkhir >= 85
                ? 'A'
                : ($nilaiAkhir >= 75 ? 'B' : 'Mengulang');
        }

        $jadwal->update([
            'nilai' => $nilaiAkhir,
            'hasil' => $hasil,
            'dosen_penilai_id' => null,
            'status_validasi_nilai' => 'menunggu_validasi',
            'catatan_validasi_nilai' => null,
        ]);

        return true;
    }

    private function pengujiHadirIds(Jadwal $jadwal)
    {
        $jadwal->loadMissing('penguji');

        if ($jadwal->penguji->isNotEmpty()) {
            $pengujiIds = $jadwal->penguji
                ->filter(fn (User $dosen) => (bool) ($dosen->pivot->hadir ?? true))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values();
        } else {
            // Kompatibilitas jadwal lama: nama dosen dipisahkan dengan "/" atau ";".
            $namaPenguji = preg_split(
                '/\s*(?:\/|;|\r?\n)\s*/u',
                (string) $jadwal->dosen_penguji,
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            $pengujiIds = empty($namaPenguji)
                ? collect()
                : User::where('role', 'dosen')
                    ->whereIn('name', array_map('trim', $namaPenguji))
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id);
        }

        $pembimbingIds = collect([
            $jadwal->tugasAkhir?->dosen_pembimbing_1,
            $jadwal->tugasAkhir?->dosen_pembimbing_2,
        ])->filter()->map(fn ($id) => (int) $id);

        return $pengujiIds
            ->merge($pembimbingIds)
            ->unique()
            ->values();
    }

    private function roleFlags(Jadwal $jadwal): array
    {
        $dosen = Auth::user();
        $pembimbing = $jadwal->isPembimbing($dosen);

        return [
            'penguji' => $jadwal->isPenguji($dosen) || $pembimbing,
            'pembimbing' => $pembimbing,
        ];
    }

    private function ensureCanSubmit(Jadwal $jadwal): void
    {
        $this->ensureInvolvement($jadwal);
        abort_if($jadwal->nilaiTervalidasi(), 403);
        abort_if($jadwal->status_validasi_nilai === 'menunggu_validasi', 403);
    }

    private function ensureInvolvement(Jadwal $jadwal): void
    {
        abort_unless(
            in_array($jadwal->jenis, ['sempro', 'sidang'], true)
                && $jadwal->status === 'selesai',
            404
        );

        $jadwal->loadMissing(['tugasAkhir', 'penguji']);
        $dosen = Auth::user();

        abort_unless(
            $jadwal->isPembimbing($dosen) || $jadwal->isPenguji($dosen),
            403
        );
    }
}
