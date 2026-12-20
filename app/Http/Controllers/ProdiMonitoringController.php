<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\TugasAkhir;
use App\Models\User;
use Carbon\Carbon;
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
                'sempro_lulus' => $rows->filter(fn (array $row) => $row['sempro']?->nilaiTervalidasi() && $row['sempro']?->hasilLulus())->count(),
                'sidang_lulus' => $rows->filter(fn (array $row) => $row['sidang']?->nilaiTervalidasi() && $row['sidang']?->hasilLulus())->count(),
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
                'Status Sidang',
                'Hasil Sidang',
                'Nilai Sidang',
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
        $rows = $data['lecturers']->map(fn (array $row) => array_map(
            fn ($value) => $this->safeCsvValue((string) $value),
            [
                $row['dosen']->name,
                $row['pembimbing_1'],
                $row['pembimbing_2'],
                $row['penguji_sempro'],
                $row['penguji_sidang'],
                $row['total'],
            ]
        ))->all();

        return response()->streamDownload(function () use ($data, $rows) {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                throw new \RuntimeException('Gagal membuat berkas ekspor rekap keterlibatan Prodi.');
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Rekap Keterlibatan Dosen', $data['period']['label']]);
            fputcsv($stream, []);
            fputcsv($stream, [
                'Dosen',
                'Pembimbing 1',
                'Pembimbing 2',
                'Penguji Sempro',
                'Penguji Sidang',
                'Total Keterlibatan',
            ]);

            foreach ($rows as $row) {
                fputcsv($stream, $row);
            }

            fclose($stream);
        }, 'rekap-keterlibatan-dosen-'.$data['periode'].'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function lecturerInvolvementData(Request $request): array
    {
        $allRows = $this->progressRows();
        $periods = $this->reportPeriods($allRows);
        $filters = $request->validate([
            'periode' => ['nullable', 'date_format:Y-m'],
            'q' => 'nullable|string|max:255',
        ]);
        $periode = $filters['periode'] ?? $periods->keys()->first() ?? now()->format('Y-m');
        $periodStart = Carbon::createFromFormat('Y-m', $periode)->startOfMonth();
        $periodEnd = (clone $periodStart)->endOfMonth();
        $monthNames = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $period = [
            'type' => 'bulan',
            'value' => $periode,
            'start' => $periodStart,
            'end' => $periodEnd,
            'label' => 'Bulan '.$monthNames[(int) $periodStart->format('n')].' '.$periodStart->format('Y'),
        ];
        $periodSchedules = Jadwal::with('penguji')
            ->whereIn('jenis', ['sempro', 'sidang'])
            ->whereBetween('waktu', [$periodStart, $periodEnd])
            ->get();
        $periodStudentIds = $periodSchedules->pluck('user_id')->filter()->unique()->values();
        $periodTasks = TugasAkhir::where(function ($query) use ($periodStudentIds, $periodStart, $periodEnd) {
            $query->whereIn('user_id', $periodStudentIds)
                ->orWhere(function ($query) use ($periodStart, $periodEnd) {
                    $query->whereBetween('created_at', [$periodStart, $periodEnd])
                        ->whereDoesntHave('jadwals');
                });
        })->get();
        $lecturers = User::where('role', 'dosen')
            ->orderBy('name')
            ->get()
            ->map(function (User $lecturer) use ($periodTasks, $periodSchedules) {
                $pembimbingSatu = $periodTasks
                    ->where('dosen_pembimbing_1', $lecturer->id)
                    ->pluck('user_id')
                    ->unique()
                    ->count();
                $pembimbingDua = $periodTasks
                    ->where('dosen_pembimbing_2', $lecturer->id)
                    ->pluck('user_id')
                    ->unique()
                    ->count();
                $pengujiSempro = $periodSchedules
                    ->where('jenis', 'sempro')
                    ->filter(fn (Jadwal $jadwal) => $jadwal->isPenguji($lecturer))
                    ->count();
                $pengujiSidang = $periodSchedules
                    ->where('jenis', 'sidang')
                    ->filter(fn (Jadwal $jadwal) => $jadwal->isPenguji($lecturer))
                    ->count();

                return [
                    'dosen' => $lecturer,
                    'pembimbing_1' => $pembimbingSatu,
                    'pembimbing_2' => $pembimbingDua,
                    'penguji_sempro' => $pengujiSempro,
                    'penguji_sidang' => $pengujiSidang,
                    'total' => $pembimbingSatu + $pembimbingDua + $pengujiSempro + $pengujiSidang,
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
            'period' => $period,
        ];
    }

    private function safeCsvValue(string $value): string
    {
        return preg_match('/^\s*[=+\-@]/u', $value) ? "'".$value : $value;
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
            $date = Carbon::createFromFormat('Y-m', $period);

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

        if (!$sempro->nilaiTervalidasi() || !$sempro->hasilLulus()) {
            return ['tahap_key' => 'sempro', 'tahap' => 'Sempro', 'persentase' => 50];
        }

        if (!$sidang || !$sidang->nilaiTervalidasi() || !$sidang->hasilLulus()) {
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

        if ($sempro->hasilPerluMengulang()) {
            return 'Perlu Mengulang Sempro';
        }

        if (!$sidang) {
            return 'Menunggu Pendaftaran Sidang';
        }

        if ($sidang->status === 'ditolak') {
            return 'Pendaftaran Sidang Ditolak';
        }

        if ($sidang->status === 'menunggu') {
            return 'Menunggu Informasi Jadwal Sidang';
        }

        if ($sidang->status === 'terjadwal') {
            return 'Sidang Terjadwal';
        }

        if ($sidang->status === 'selesai' && $sidang->status_validasi_nilai === 'menunggu_validasi') {
            return 'Menunggu Validasi Nilai Sidang';
        }

        if ($sidang->status === 'selesai' && $sidang->status_validasi_nilai === 'dikembalikan') {
            return 'Nilai Sidang Dikembalikan ke Dosen';
        }

        if ($sidang->status !== 'selesai' || !$sidang->nilaiTervalidasi()) {
            return 'Menunggu Hasil Sidang';
        }

        return $sidang->hasilLulus() ? 'Selesai' : 'Perlu Mengulang Sidang';
    }
}
