<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class ProdiMonitoringController extends Controller
{
    public function progress(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'tahap' => 'nullable|in:pengajuan-judul,pembimbing,sempro,sidang,selesai',
        ]);
        $rows = $this->progressRows();

        if (!empty($filters['q'])) {
            $search = mb_strtolower(trim($filters['q']));
            $rows = $rows->filter(function (array $row) use ($search) {
                $student = $row['tugasAkhir']->mahasiswa;

                return str_contains(mb_strtolower($row['tugasAkhir']->judul), $search)
                    || str_contains(mb_strtolower($student->name), $search)
                    || str_contains(mb_strtolower((string) $student->nim), $search);
            });
        }

        if (!empty($filters['tahap'])) {
            $rows = $rows->where('tahap_key', $filters['tahap']);
        }

        return view('prodi.progres-mahasiswa', [
            'rows' => $rows->values(),
            'filters' => [
                'q' => $filters['q'] ?? '',
                'tahap' => $filters['tahap'] ?? 'semua',
            ],
        ]);
    }

    public function report(Request $request)
    {
        $allRows = $this->progressRows();
        $periods = $this->reportPeriods($allRows);
        $filters = $request->validate([
            'periode' => ['nullable', 'date_format:Y-m', Rule::in($periods->keys()->all())],
            'q' => 'nullable|string|max:255',
        ]);
        $periode = $filters['periode'] ?? $periods->keys()->first();
        $rows = $periode
            ? $allRows->filter(fn (array $row) => $this->periodForRow($row) === $periode)
            : $allRows;
        $rows = $this->filterRowsBySearch($rows, $filters['q'] ?? '');
        $cohortCounts = $rows
            ->groupBy(fn (array $row) => $row['tugasAkhir']->mahasiswa->angkatan ?: 'Belum diisi')
            ->map(function (Collection $cohortRows, string|int $cohort) {
                $total = $cohortRows->count();
                $completed = $cohortRows->where('tahap_key', 'selesai')->count();

                return [
                    'label' => is_numeric($cohort) ? 'Angkatan ' . $cohort : $cohort,
                    'total' => $total,
                    'completed' => $completed,
                    'percentage' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                ];
            })
            ->sortBy(fn (array $cohort) => $cohort['label'] === 'Belum diisi' ? PHP_INT_MAX : (int) str_replace('Angkatan ', '', $cohort['label']))
            ->values();

        return view('prodi.laporan', [
            'summary' => [
                'total' => $rows->count(),
                'disetujui' => $rows->where('tugasAkhir.status', 'Disetujui')->count(),
                'sempro_lulus' => $rows->filter(fn (array $row) => $row['sempro']?->nilaiTervalidasi() && $row['sempro']?->hasil === 'Lulus')->count(),
                'sidang_lulus' => $rows->filter(fn (array $row) => $row['sidang']?->nilaiTervalidasi() && $row['sidang']?->hasil === 'Lulus')->count(),
            ],
            'cohortCounts' => $cohortCounts,
            'periods' => $periods,
            'periode' => $periode,
            'q' => $filters['q'] ?? '',
        ]);
    }

    public function exportReport(Request $request)
    {
        $allRows = $this->progressRows();
        $periods = $this->reportPeriods($allRows);
        $filters = $request->validate([
            'periode' => ['nullable', 'date_format:Y-m', Rule::in($periods->keys()->all())],
            'q' => 'nullable|string|max:255',
        ]);
        $periode = $filters['periode'] ?? $periods->keys()->first();
        $rows = $periode
            ? $allRows->filter(fn (array $row) => $this->periodForRow($row) === $periode)
            : $allRows;
        $rows = $this->filterRowsBySearch($rows, $filters['q'] ?? '');
        $csvRows = $rows->map(function (array $row) {
            $task = $row['tugasAkhir'];
            $student = $task->mahasiswa;

            return [
                $student->nim,
                $student->name,
                $task->judul,
                $task->status,
                $task->dosenPembimbing1?->name,
                $task->dosenPembimbing2?->name,
                $row['sempro']?->status,
                $row['sempro']?->nilaiTervalidasi() ? $row['sempro']->hasil : null,
                $row['sempro']?->nilaiTervalidasi() ? $row['sempro']->nilai : null,
                $row['sidang']?->status,
                $row['sidang']?->nilaiTervalidasi() ? $row['sidang']->hasil : null,
                $row['sidang']?->nilaiTervalidasi() ? $row['sidang']->nilai : null,
                $row['progress'],
            ];
        })->map(fn (array $values) => array_map(function ($value) {
            $value = (string) ($value ?? '');

            return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
        }, $values))->all();

        return response()->streamDownload(function () use ($csvRows) {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'NIM',
                'Mahasiswa',
                'Judul',
                'Status Pengajuan',
                'Pembimbing 1',
                'Pembimbing 2',
                'Status Sempro',
                'Hasil Sempro',
                'Nilai Sempro',
                'Status Sidang/Komprehensif',
                'Hasil Sidang/Komprehensif',
                'Nilai Sidang/Komprehensif',
                'Progres',
            ]);

            foreach ($csvRows as $row) {
                fputcsv($stream, $row);
            }

            fclose($stream);
        }, 'laporan-progres-tugas-akhir' . ($periode ? '-' . $periode : '') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function lecturerInvolvement(Request $request)
    {
        return view('prodi.rekap-dosen', $this->lecturerInvolvementData($request));
    }

    public function exportLecturerInvolvement(Request $request)
    {
        $data = $this->lecturerInvolvementData($request);
        $rows = $data['lecturers']->map(function (array $row) {
            return [
                $row['dosen']->name,
                $row['pembimbing_1'],
                $row['pembimbing_2'],
                $row['penguji_sempro'],
                $row['penguji_sidang'],
            ];
        })->map(fn (array $values) => array_map(function ($value) {
            $value = (string) $value;

            return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
        }, $values))->all();

        return response()->streamDownload(function () use ($rows) {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'Dosen',
                'Pembimbing 1',
                'Pembimbing 2',
                'Penguji Sempro',
                'Penguji Sidang/Komprehensif',
            ]);

            foreach ($rows as $row) {
                fputcsv($stream, $row);
            }

            fclose($stream);
        }, 'rekap-keterlibatan-dosen' . ($data['periode'] ? '-' . $data['periode'] : '') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function lecturerInvolvementData(Request $request): array
    {
        $allRows = $this->progressRows();
        $periods = $this->reportPeriods($allRows);
        $filters = $request->validate([
            'periode' => ['nullable', 'date_format:Y-m', Rule::in($periods->keys()->all())],
            'q' => 'nullable|string|max:255',
        ]);
        $periode = $filters['periode'] ?? $periods->keys()->first();
        $periodStart = $periode ? \Carbon\Carbon::createFromFormat('Y-m', $periode)->startOfMonth() : null;
        $periodEnd = $periode ? \Carbon\Carbon::createFromFormat('Y-m', $periode)->endOfMonth() : null;
        $periodRows = $periode
            ? $allRows->filter(fn (array $row) => $this->periodForRow($row) === $periode)
            : $allRows;
        $lecturers = User::where('role', 'dosen')
            ->orderBy('name')
            ->get()
            ->map(function (User $lecturer) use ($periodRows, $periodStart, $periodEnd) {
                return [
                    'dosen' => $lecturer,
                    'pembimbing_1' => $periodRows->filter(fn (array $row) => $row['tugasAkhir']->dosen_pembimbing_1 === $lecturer->id)->pluck('tugasAkhir.user_id')->unique()->count(),
                    'pembimbing_2' => $periodRows->filter(fn (array $row) => $row['tugasAkhir']->dosen_pembimbing_2 === $lecturer->id)->pluck('tugasAkhir.user_id')->unique()->count(),
                    'penguji_sempro' => $this->examinerCount($lecturer, 'sempro', $periodStart, $periodEnd),
                    'penguji_sidang' => $this->examinerCount($lecturer, 'sidang', $periodStart, $periodEnd),
                ];
            })
            ->filter(fn (array $row) => empty($filters['q'])
                || str_contains(mb_strtolower($row['dosen']->name), mb_strtolower(trim($filters['q']))))
            ->values();

        return [
            'lecturers' => $lecturers,
            'periods' => $periods,
            'periode' => $periode,
            'q' => $filters['q'] ?? '',
        ];
    }

    private function filterRowsBySearch(Collection $rows, string $search): Collection
    {
        $search = mb_strtolower(trim($search));
        if ($search === '') {
            return $rows;
        }

        return $rows->filter(function (array $row) use ($search) {
            $task = $row['tugasAkhir'];
            $student = $task->mahasiswa;

            return str_contains(mb_strtolower($task->judul), $search)
                || str_contains(mb_strtolower($student->name), $search)
                || str_contains(mb_strtolower((string) $student->nim), $search);
        });
    }

    private function examinerCount(User $lecturer, string $jenis, $periodStart, $periodEnd): int
    {
        $query = Jadwal::with('penguji:id,name')->where('jenis', $jenis);
        if ($periodStart && $periodEnd) {
            $query->whereBetween('waktu', [$periodStart, $periodEnd]);
        }

        return $query->get()->filter(function (Jadwal $jadwal) use ($lecturer) {
            if ($jadwal->penguji->contains('id', $lecturer->id)) {
                return true;
            }

            $legacyLabel = mb_strtolower(preg_replace('/\s+/', ' ', (string) $jadwal->dosen_penguji));
            $lecturerName = mb_strtolower(preg_replace('/\s+/', ' ', $lecturer->name));

            return $lecturerName !== '' && str_contains($legacyLabel, $lecturerName);
        })->count();
    }

    private function progressRows(): Collection
    {
        return TugasAkhir::with([
            'mahasiswa',
            'dosenPembimbing1',
            'dosenPembimbing2',
            'jadwals' => fn ($query) => $query->latest(),
        ])->latest()->get()->map(function (TugasAkhir $tugasAkhir) {
            $sempro = $tugasAkhir->jadwals
                ->where('jenis', 'sempro')
                ->sortByDesc('created_at')
                ->first();
            $sidang = $tugasAkhir->jadwals
                ->where('jenis', 'sidang')
                ->sortByDesc('created_at')
                ->first();

            $stage = $this->progressStage($tugasAkhir, $sempro, $sidang);

            return [
                'tugasAkhir' => $tugasAkhir,
                'sempro' => $sempro,
                'sidang' => $sidang,
                'progress' => $this->progressLabel($tugasAkhir, $sempro, $sidang),
                ...$stage,
            ];
        });
    }

    private function reportPeriods(Collection $rows): Collection
    {
        $monthNames = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        return $rows->mapWithKeys(function (array $row) use ($monthNames) {
            $period = $this->periodForRow($row);
            $date = \Carbon\Carbon::createFromFormat('Y-m', $period);

            return [
                $period => 'Wisuda ' . $monthNames[(int) $date->format('n')] . ' ' . $date->format('Y'),
            ];
        })->sortKeysDesc();
    }

    private function periodForRow(array $row): string
    {
        $date = $row['sidang']?->waktu
            ?? $row['sempro']?->waktu
            ?? $row['tugasAkhir']->created_at;

        return $date->format('Y-m');
    }

    private function progressStage(TugasAkhir $tugasAkhir, ?Jadwal $sempro, ?Jadwal $sidang): array
    {
        if ($tugasAkhir->status !== 'Disetujui') {
            return ['tahap_key' => 'pengajuan-judul', 'tahap' => 'Pengajuan Judul', 'persentase' => 15];
        }

        if (
            !$tugasAkhir->dosen_pembimbing_1
            || !$tugasAkhir->dosen_pembimbing_2
            || !$sempro
        ) {
            return ['tahap_key' => 'pembimbing', 'tahap' => 'Pembimbing', 'persentase' => 30];
        }

        if (!$sempro->nilaiTervalidasi() || $sempro->hasil !== 'Lulus') {
            return ['tahap_key' => 'sempro', 'tahap' => 'Sempro', 'persentase' => 50];
        }

        if (!$sidang || !$sidang->nilaiTervalidasi() || $sidang->hasil !== 'Lulus') {
            return ['tahap_key' => 'sidang', 'tahap' => 'Sidang', 'persentase' => 80];
        }

        return ['tahap_key' => 'selesai', 'tahap' => 'Selesai', 'persentase' => 100];
    }

    private function progressLabel(TugasAkhir $tugasAkhir, ?Jadwal $sempro, ?Jadwal $sidang): string
    {
        if ($tugasAkhir->status === 'Menunggu') {
            return 'Menunggu Pemeriksaan Judul';
        }

        if ($tugasAkhir->status === 'Perlu Perbaikan') {
            return 'Menunggu Revisi Mahasiswa';
        }

        if ($tugasAkhir->status === 'Ditolak') {
            return 'Judul Ditolak';
        }

        if (!$tugasAkhir->dosen_pembimbing_1 || !$tugasAkhir->dosen_pembimbing_2) {
            return 'Menunggu Penetapan Pembimbing';
        }

        if (!$sempro) {
            return 'Menunggu Pendaftaran Sempro';
        }

        if ($sempro->status === 'ditolak') {
            return 'Pendaftaran Sempro Ditolak';
        }

        if ($sempro->status === 'menunggu') {
            return 'Menunggu Informasi Jadwal Sempro';
        }

        if ($sempro->status === 'terjadwal') {
            return 'Sempro Terjadwal';
        }

        if ($sempro->status === 'selesai' && $sempro->status_validasi_nilai === 'menunggu_validasi') {
            return 'Menunggu Validasi Nilai Sempro';
        }

        if ($sempro->status === 'selesai' && $sempro->status_validasi_nilai === 'dikembalikan') {
            return 'Nilai Sempro Dikembalikan ke Dosen';
        }

        if ($sempro->status !== 'selesai' || !$sempro->nilaiTervalidasi()) {
            return 'Menunggu Hasil Sempro';
        }

        if ($sempro->hasil === 'Mengulang') {
            return 'Perlu Mengulang Sempro';
        }

        if (!$sidang) {
            return 'Menunggu Pendaftaran Sidang/Komprehensif';
        }

        if ($sidang->status === 'ditolak') {
            return 'Pendaftaran Sidang/Komprehensif Ditolak';
        }

        if ($sidang->status === 'menunggu') {
            return 'Menunggu Informasi Jadwal Sidang/Komprehensif';
        }

        if ($sidang->status === 'terjadwal') {
            return 'Sidang/Komprehensif Terjadwal';
        }

        if ($sidang->status === 'selesai' && $sidang->status_validasi_nilai === 'menunggu_validasi') {
            return 'Menunggu Validasi Nilai Sidang/Komprehensif';
        }

        if ($sidang->status === 'selesai' && $sidang->status_validasi_nilai === 'dikembalikan') {
            return 'Nilai Sidang/Komprehensif Dikembalikan ke Dosen';
        }

        if ($sidang->status !== 'selesai' || !$sidang->nilaiTervalidasi()) {
            return 'Menunggu Hasil Sidang/Komprehensif';
        }

        return $sidang->hasil === 'Lulus' ? 'Selesai' : 'Perlu Mengulang Sidang/Komprehensif';
    }
}
