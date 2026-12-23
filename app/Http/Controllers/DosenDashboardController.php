<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Jadwal;
use App\Models\TugasAkhir;
use App\Models\User;
use App\Notifications\MahasiswaNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DosenDashboardController extends Controller
{
    public function index()
    {
        $dosen = Auth::user();
        $jadwalHariIni = $this->schedulesFor($dosen)
            ->whereDate('waktu', today())
            ->count();
        $mahasiswaRows = $this->studentRows($dosen);
        $mahasiswaTerbaru = $mahasiswaRows->take(5);
        $jadwalMendatang = $this->schedulesFor($dosen)
            ->with(['mahasiswa', 'tugasAkhir', 'penguji'])
            ->where('status', 'terjadwal')
            ->where('waktu', '>=', now())
            ->orderBy('waktu')
            ->take(6)
            ->get();
        $jadwalMendatang->each(function (Jadwal $jadwal) use ($dosen) {
            $jadwal->peran_dosen = $this->scheduleRole($jadwal, $dosen);
        });
        $suratPembimbing = $this->adviseesFor($dosen)
            ->with('mahasiswa')
            ->whereNotNull('sk_pembimbing_file')
            ->get()
            ->map(fn (TugasAkhir $record) => [
                'id' => $record->id,
                'jenis' => 'pembimbing',
                'label' => 'SK Pembimbing',
                'mahasiswa' => $record->mahasiswa->name,
            ]);
        $suratPenguji = $this->examinerSchedulesFor($dosen)
            ->with('mahasiswa')
            ->whereNotNull('sk_tim_penguji_file')
            ->get()
            ->map(fn (Jadwal $record) => [
                'id' => $record->id,
                'jenis' => 'penguji',
                'label' => 'SK Tim Penguji',
                'mahasiswa' => $record->mahasiswa->name,
            ]);

        return view('dosen.dashboard', [
            'mahasiswaSaya' => $mahasiswaRows->count(),
            'pengujiSempro' => $this->examinerSchedulesFor($dosen)->where('jenis', 'sempro')->count(),
            'pengujiSidang' => $this->examinerSchedulesFor($dosen)->where('jenis', 'sidang')->count(),
            'jadwalHariIni' => $jadwalHariIni,
            'mahasiswaTerbaru' => $mahasiswaTerbaru,
            'suratKeputusan' => $suratPembimbing->concat($suratPenguji),
            'jadwalMendatang' => $jadwalMendatang,
        ]);
    }

    public function jadwal(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'jenis' => 'nullable|in:semua,sempro,sidang',
        ]);
        $query = $this->schedulesFor(Auth::user())
            ->with(['mahasiswa', 'tugasAkhir', 'penguji', 'dosenPenilai']);

        if (($filters['jenis'] ?? 'semua') !== 'semua') {
            $query->where('jenis', $filters['jenis']);
        }

        if (! empty($filters['q'])) {
            $search = trim($filters['q']);
            $query->where(function (Builder $query) use ($search) {
                $query->whereHas('mahasiswa', function (Builder $query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('nim', 'like', '%'.$search.'%');
                })->orWhereHas('tugasAkhir', function (Builder $query) use ($search) {
                    $query->where('judul', 'like', '%'.$search.'%');
                });
            });
        }

        $jadwal = $query->orderByRaw('CASE WHEN waktu IS NULL THEN 1 ELSE 0 END')
            ->orderBy('waktu')
            ->get();
        $jadwal->each(function (Jadwal $item) {
            $item->peran_dosen = $this->scheduleRole($item, Auth::user());
        });

        return view('dosen.jadwal', [
            'jadwal' => $jadwal,
            'search' => $filters['q'] ?? '',
            'jenis' => $filters['jenis'] ?? 'semua',
        ]);
    }

    public function mahasiswa(Request $request)
    {
        $filters = $request->validate([
            'jenis' => 'nullable|in:semua,pembimbing,penguji',
            'q' => 'nullable|string|max:255',
        ]);
        $dosen = Auth::user();
        $rows = $this->studentRows($dosen, $filters['jenis'] ?? 'semua', $filters['q'] ?? '');

        return view('dosen.mahasiswa', [
            'rows' => $rows,
            'jenis' => $filters['jenis'] ?? 'semua',
            'search' => $filters['q'] ?? '',
        ]);
    }

    public function detailMahasiswa(TugasAkhir $tugasAkhir)
    {
        $dosen = Auth::user();
        abort_unless($this->isInvolvedInTask($tugasAkhir, $dosen), 403);
        $tugasAkhir->load([
            'mahasiswa',
            'dosenPembimbing1',
            'dosenPembimbing2',
            'jadwals' => fn ($query) => $query->with('penguji')->latest(),
        ]);
        $roles = $this->taskRoles($tugasAkhir, $dosen);
        $sempro = $tugasAkhir->jadwals->where('jenis', 'sempro')->first();
        $sidang = $tugasAkhir->jadwals->where('jenis', 'sidang')->first();
        $steps = [
            ['label' => 'Pengajuan Judul', 'done' => true],
            ['label' => 'Penetapan Pembimbing', 'done' => (bool) ($tugasAkhir->dosen_pembimbing_1 && $tugasAkhir->dosen_pembimbing_2)],
            ['label' => 'Sempro', 'done' => $sempro?->nilaiTervalidasi() && $sempro?->hasilLulus()],
            ['label' => 'Sidang', 'done' => $sidang?->nilaiTervalidasi() && $sidang?->hasilLulus()],
        ];
        $suratKeputusan = collect();
        if (
            $tugasAkhir->sk_pembimbing_file
            && (in_array('Pembimbing I', $roles, true) || in_array('Pembimbing II', $roles, true))
        ) {
            $suratKeputusan->push([
                'label' => 'SK Pembimbing',
                'jenis' => 'pembimbing',
                'id' => $tugasAkhir->id,
            ]);
        }
        foreach ($tugasAkhir->jadwals as $jadwal) {
            if (
                $jadwal->sk_tim_penguji_file
                && $jadwal->isPenguji($dosen)
                && ! in_array('Pembimbing I', $roles, true)
                && ! in_array('Pembimbing II', $roles, true)
            ) {
                $suratKeputusan->push([
                    'label' => 'SK Tim Penguji - '.($jadwal->jenis === 'sidang' ? 'Sidang' : 'Sempro'),
                    'jenis' => 'penguji',
                    'id' => $jadwal->id,
                ]);
            }
        }

        return view('dosen.detail-mahasiswa', compact(
            'tugasAkhir',
            'roles',
            'steps',
            'suratKeputusan',
            'sempro'
        ));
    }

    public function inputNilai(Request $request)
    {
        $filters = $request->validate([
            'jenis' => 'nullable|in:semua,sempro,sidang',
        ]);
        $jadwal = $this->schedulesFor(Auth::user())
            ->where('status', 'selesai')
            ->with(['mahasiswa', 'tugasAkhir', 'penguji'])
            ->latest('waktu')
            ->get();
        $jenis = $filters['jenis'] ?? 'semua';

        if ($jenis !== 'semua') {
            $jadwal = $jadwal->where('jenis', $jenis)->values();
        }

        $jadwal->each(function (Jadwal $item) {
            $item->peran_dosen = $this->scheduleRole($item, Auth::user());
        });

        return view('dosen.input-nilai', compact('jadwal', 'jenis'));
    }

    public function dokumen(Request $request)
    {
        $filters = $request->validate([
            'jenis' => 'nullable|in:semua,pembimbing,penguji',
        ]);
        $dosen = Auth::user();
        $studentIds = $this->studentRows($dosen)->pluck('tugasAkhir.mahasiswa.id')->unique()->values();
        $documents = Document::with(['user', 'tugasAkhir'])
            ->whereIn('user_id', $studentIds)
            ->latest()
            ->get();
        $skPembimbing = $this->adviseesFor($dosen)
            ->with('mahasiswa')
            ->whereNotNull('sk_pembimbing_file')
            ->get()
            ->map(fn (TugasAkhir $task) => [
                'id' => $task->id,
                'jenis' => 'pembimbing',
                'label' => 'SK Pembimbing',
                'mahasiswa' => $task->mahasiswa->name,
                'nomor' => $task->sk_pembimbing_nomor,
            ]);
        $skPenguji = $this->examinerSkSchedulesFor($dosen)
            ->with('mahasiswa')
            ->whereNotNull('sk_tim_penguji_file')
            ->get()
            ->map(fn (Jadwal $item) => [
                'id' => $item->id,
                'jenis' => 'penguji',
                'label' => 'SK Tim Penguji',
                'mahasiswa' => $item->mahasiswa->name,
                'nomor' => $item->sk_tim_penguji_nomor,
            ]);
        $jenis = $filters['jenis'] ?? 'semua';
        $suratKeputusan = $skPembimbing->concat($skPenguji);

        if ($jenis !== 'semua') {
            $suratKeputusan = $suratKeputusan->where('jenis', $jenis)->values();
        }

        return view('dosen.dokumen', [
            'documents' => $documents,
            'suratKeputusan' => $suratKeputusan,
            'jenis' => $jenis,
        ]);
    }

    public function downloadDocument(Document $document)
    {
        $dosen = Auth::user();
        $allowed = $this->studentRows($dosen)
            ->contains(fn (array $row) => (int) $row['tugasAkhir']->user_id === (int) $document->user_id);
        abort_unless($allowed, 403);
        abort_unless(Storage::disk('public')->exists($document->file_path), 404);

        return Storage::disk('public')->download($document->file_path, $document->file_name);
    }

    public function profil()
    {
        return view('dosen.profil');
    }

    public function keterlibatan(Request $request)
    {
        $dosen = Auth::user();
        $period = $this->keterlibatanPeriod($request);
        $data = $this->keterlibatanData($dosen, $period);
        $allRows = $this->keterlibatanData($dosen, ['type' => 'semua', 'start' => null, 'end' => null]);
        $periods = $this->reportPeriods($allRows['rows']);

        return view('dosen.keterlibatan', [
            ...$data,
            'period' => $period,
            'periods' => $periods,
        ]);
    }

    public function exportKeterlibatan(Request $request)
    {
        $period = $this->keterlibatanPeriod($request);
        $rows = $this->keterlibatanData(Auth::user(), $period)['rows'];
        $filename = $period['type'] === 'semua'
            ? 'rekap-keterlibatan-semua-data.csv'
            : 'rekap-keterlibatan-'.$period['type'].'-'.$period['value'].'.csv';

        return response()->streamDownload(function () use ($period, $rows) {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                throw new \RuntimeException('Gagal membuat berkas ekspor rekap keterlibatan.');
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Periode', $period['label']]);
            fputcsv($stream, []);
            fputcsv($stream, ['Tanggal', 'Kategori', 'Peran/Jenis', 'Mahasiswa', 'Judul Tugas Akhir', 'SK terkait', 'Keterangan', 'Tautan']);

            foreach ($rows as $row) {
                $skDetails = collect($row['sk'] ?? [])
                    ->map(function (array $sk) {
                        $date = $sk['tanggal']?->format('Y-m-d') ?? '-';
                        $link = $sk['download_url'] ? '; Unduh: '.url($sk['download_url']) : '';

                        return $sk['label'].'; Nomor: '.$sk['nomor'].'; Tanggal: '.$date.$link;
                    })
                    ->implode(' | ');
                $values = [
                    $row['tanggal']->format('Y-m-d'),
                    $row['kategori'],
                    $row['peran'],
                    $row['mahasiswa'],
                    $row['judul'],
                    $skDetails,
                    $row['keterangan'],
                    $row['download_url'] ? url($row['download_url']) : '',
                ];

                fputcsv($stream, array_map(
                    fn (string $value) => $this->csvSafeValue($value),
                    $values
                ));
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function keterlibatanPeriod(Request $request): array
    {
        $type = $request->input('tipe_periode', 'bulan');
        $rules = [
            'tipe_periode' => ['nullable', Rule::in(['bulan', 'tahun', 'semua'])],
            'periode' => $type === 'tahun'
                ? ['nullable', 'integer', 'digits:4', 'between:1900,2100']
                : ($type === 'semua' ? ['nullable'] : ['nullable', 'date_format:Y-m']),
        ];
        $filters = $request->validate($rules);
        $type = $filters['tipe_periode'] ?? 'bulan';
        if ($type === 'semua') {
            return [
                'type' => 'semua',
                'value' => 'semua',
                'start' => null,
                'end' => null,
                'label' => 'Seluruh Periode',
            ];
        }

        $value = $filters['periode'] ?? ($type === 'tahun' ? now()->format('Y') : now()->format('Y-m'));
        $monthNames = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        if ($type === 'tahun') {
            $start = Carbon::createFromDate((int) $value, 1, 1)->startOfDay();
            $end = (clone $start)->endOfYear();
            $label = 'Tahun '.$value;
        } else {
            $start = Carbon::createFromFormat('Y-m', $value)->startOfMonth();
            $end = (clone $start)->endOfMonth();
            $label = 'Bulan '.$monthNames[(int) $start->format('n')].' '.$start->format('Y');
        }

        return compact('type', 'value', 'start', 'end', 'label');
    }

    private function reportPeriods(\Illuminate\Support\Collection $rows): \Illuminate\Support\Collection
    {
        $monthNames = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        return $rows->mapWithKeys(function (array $row) use ($monthNames) {
            $date = $row['tanggal'];
            if (!$date) {
                return [];
            }
            $period = $date->format('Y-m');

            return [
                $period => 'Bulan ' . $monthNames[(int) $date->format('n')] . ' ' . $date->format('Y'),
            ];
        })->sortKeysDesc();
    }

    private function keterlibatanData(User $dosen, array $period): array
    {
        $studentRows = $this->studentRows($dosen);
        $studentTaskIds = $studentRows
            ->map(fn (array $row) => $row['tugasAkhir']->id)
            ->unique()
            ->values();
        $jadwalQuery = $this->schedulesFor($dosen)
            ->with(['mahasiswa', 'tugasAkhir', 'penguji']);
        if ($period['start'] && $period['end']) {
            $jadwalQuery->whereNotNull('waktu')
                ->whereBetween('waktu', [$period['start'], $period['end']]);
        }
        $rows = collect();
        $skIds = collect();
        $taskIdsInPeriod = [];
        $scheduleIdsInPeriod = [];
        $taskSkAttached = [];

        foreach ($jadwalQuery->orderBy('waktu')->get() as $item) {
            $task = $item->tugasAkhir;
            $roles = [];

            if ((int) $task?->dosen_pembimbing_1 === (int) $dosen->id) {
                $roles[] = 'Pembimbing I';
            }
            if ((int) $task?->dosen_pembimbing_2 === (int) $dosen->id) {
                $roles[] = 'Pembimbing II';
            }
            if (
                $item->isPenguji($dosen)
            ) {
                $roles[] = $item->jenis === 'sidang' ? 'Penguji Sidang' : 'Penguji Sempro';
            }

            if ($roles === []) {
                continue;
            }

            $taskId = $task?->id;
            $taskIdsInPeriod[$taskId] = true;
            $scheduleIdsInPeriod[$item->id] = true;
            $supervisorRoleIndex = array_search('Pembimbing I', $roles, true);
            if ($supervisorRoleIndex === false) {
                $supervisorRoleIndex = array_search('Pembimbing II', $roles, true);
            }
            $examinerRole = $item->jenis === 'sidang' ? 'Penguji Sidang' : 'Penguji Sempro';
            $examinerRoleIndex = array_search($examinerRole, $roles, true);
            $taskSk = null;
            $scheduleSk = null;

            if ($task?->sk_pembimbing_file && ! isset($taskSkAttached[$task->id])) {
                $skKey = 'pembimbing-'.$task->id;
                $skIds->put($skKey, true);
                $taskSkAttached[$task->id] = true;
                $taskSk = [
                    'label' => 'SK Pembimbing',
                    'nomor' => $task->sk_pembimbing_nomor ?: '-',
                    'tanggal' => $task->sk_pembimbing_tanggal,
                    'download_url' => route('surat-keputusan.download', [
                        'jenis' => 'pembimbing',
                        'id' => $task->id,
                    ]),
                ];
            }
            $isSupervisor = (int) $task?->dosen_pembimbing_1 === (int) $dosen->id
                || (int) $task?->dosen_pembimbing_2 === (int) $dosen->id;
            if ($item->sk_tim_penguji_file && $item->isPenguji($dosen) && ! $isSupervisor) {
                $skKey = 'penguji-'.$item->id;
                $skIds->put($skKey, true);
                $scheduleSk = [
                    'label' => 'SK Tim Penguji',
                    'nomor' => $item->sk_tim_penguji_nomor ?: '-',
                    'tanggal' => $item->sk_tim_penguji_tanggal,
                    'download_url' => route('surat-keputusan.download', [
                        'jenis' => 'penguji',
                        'id' => $item->id,
                    ]),
                ];
            }

            foreach ($roles as $index => $role) {
                $roleSk = [];
                if ($taskSk && $supervisorRoleIndex !== false && $index === $supervisorRoleIndex) {
                    $roleSk[] = $taskSk;
                }
                if ($scheduleSk && $examinerRoleIndex !== false && $index === $examinerRoleIndex) {
                    $roleSk[] = $scheduleSk;
                }

                $rows->push([
                    'kategori' => 'Jadwal',
                    'peran' => $role,
                    'mahasiswa' => $item->mahasiswa?->name ?? '-',
                    'judul' => $task?->judul ?? '-',
                    'keterangan' => trim(ucfirst($item->jenis).' · '.(string) $item->lokasi, ' ·'),
                    'tanggal' => $item->waktu ?? $item->sk_tim_penguji_tanggal?->startOfDay() ?? $item->created_at,
                    'download_url' => null,
                    'sk' => $roleSk,
                    'task_id' => $taskId,
                    'sk_schedule_id' => $item->id,
                ]);
            }
        }

        $taskSkQuery = TugasAkhir::with('mahasiswa')
            ->whereIn('id', $studentTaskIds)
            ->whereNotNull('sk_pembimbing_file');
        if ($period['start'] && $period['end']) {
            $taskSkQuery->whereBetween('sk_pembimbing_tanggal', [
                $period['start']->toDateString(),
                $period['end']->toDateString(),
            ]);
        }
        $taskSkQuery->get()
            ->each(function (TugasAkhir $task) use ($rows, $skIds, $taskIdsInPeriod) {
                $skKey = 'pembimbing-'.$task->id;
                $skIds->put($skKey, true);
                $sk = [
                    'label' => 'SK Pembimbing',
                    'nomor' => $task->sk_pembimbing_nomor ?: '-',
                    'tanggal' => $task->sk_pembimbing_tanggal ?? $task->created_at,
                    'download_url' => route('surat-keputusan.download', [
                        'jenis' => 'pembimbing',
                        'id' => $task->id,
                    ]),
                ];

                if (isset($taskIdsInPeriod[$task->id])) {
                    $index = $rows->search(fn (array $row) => $row['task_id'] === $task->id
                        && in_array($row['peran'], ['Pembimbing I', 'Pembimbing II'], true));
                    if ($index !== false) {
                        if (! collect($rows[$index]['sk'])->contains('label', 'SK Pembimbing')) {
                            $rows[$index]['sk'][] = $sk;
                        }

                        return;
                    }
                }

                $rows->push([
                    'kategori' => 'SK',
                    'peran' => 'SK Pembimbing',
                    'mahasiswa' => $task->mahasiswa?->name ?? '-',
                    'judul' => $task->judul ?? '-',
                    'keterangan' => '',
                    'tanggal' => $task->sk_pembimbing_tanggal ?? $task->created_at,
                    'download_url' => null,
                    'sk' => [$sk],
                    'task_id' => $task->id,
                ]);
            });

        $examinerSkQuery = $this->examinerSkSchedulesFor($dosen)
            ->with(['mahasiswa', 'tugasAkhir'])
            ->whereNotNull('sk_tim_penguji_file');
        if ($period['start'] && $period['end']) {
            $examinerSkQuery->whereBetween('sk_tim_penguji_tanggal', [
                $period['start']->toDateString(),
                $period['end']->toDateString(),
            ]);
        }
        $examinerSkQuery->get()
            ->each(function (Jadwal $item) use ($rows, $skIds, $scheduleIdsInPeriod) {
                $skKey = 'penguji-'.$item->id;
                $skIds->put($skKey, true);
                $sk = [
                    'label' => 'SK Tim Penguji',
                    'nomor' => $item->sk_tim_penguji_nomor ?: '-',
                    'tanggal' => $item->sk_tim_penguji_tanggal ?? $item->waktu ?? $item->created_at,
                    'download_url' => route('surat-keputusan.download', [
                        'jenis' => 'penguji',
                        'id' => $item->id,
                    ]),
                ];

                if (isset($scheduleIdsInPeriod[$item->id])) {
                    $examinerRole = $item->jenis === 'sidang' ? 'Penguji Sidang' : 'Penguji Sempro';
                    $index = $rows->search(fn (array $row) => ($row['sk_schedule_id'] ?? null) === $item->id
                        && $row['peran'] === $examinerRole);
                    if ($index !== false) {
                        if (! collect($rows[$index]['sk'])->contains('label', 'SK Tim Penguji')) {
                            $rows[$index]['sk'][] = $sk;
                        }

                        return;
                    }
                }

                $rows->push([
                    'kategori' => 'SK',
                    'peran' => 'SK Tim Penguji',
                    'mahasiswa' => $item->mahasiswa?->name ?? '-',
                    'judul' => $item->tugasAkhir?->judul ?? '-',
                    'keterangan' => '',
                    'tanggal' => $item->sk_tim_penguji_tanggal ?? $item->waktu ?? $item->created_at,
                    'download_url' => null,
                    'sk' => [$sk],
                    'task_id' => $item->tugas_akhir_id,
                ]);
            });

        $studentIds = $studentRows
            ->map(fn (array $row) => $row['tugasAkhir']->user_id)
            ->merge($this->schedulesFor($dosen)->whereNotNull('user_id')->pluck('user_id'))
            ->unique()
            ->values();
        $documentsQuery = Document::with(['user', 'tugasAkhir'])
            ->whereIn('user_id', $studentIds);
        if ($period['start'] && $period['end']) {
            $documentsQuery->whereBetween('created_at', [$period['start'], $period['end']]);
        }
        $documentsQuery->orderBy('created_at')
            ->get()
            ->each(function (Document $document) use ($rows) {
                $rows->push([
                    'kategori' => 'Dokumen',
                    'peran' => $document->nama_dokumen,
                    'mahasiswa' => $document->user?->name ?? '-',
                    'judul' => $document->tugasAkhir?->judul ?? '-',
                    'keterangan' => $document->file_name.' · '.ucfirst($document->status),
                    'tanggal' => $document->created_at,
                    'download_url' => route('dosen.dokumen.download', $document),
                    'sk' => [],
                    'task_id' => $document->tugas_akhir_id,
                ]);
            });

        $rows = $rows->sortBy(fn (array $row) => $row['tanggal']?->timestamp ?? 0)->values();

        return [
            'rows' => $rows,
            'summary' => [
                'pembimbing_1' => $rows->where('peran', 'Pembimbing I')->count(),
                'pembimbing_2' => $rows->where('peran', 'Pembimbing II')->count(),
                'penguji_sempro' => $rows->where('peran', 'Penguji Sempro')->count(),
                'penguji_sidang' => $rows->where('peran', 'Penguji Sidang')->count(),
                'sk' => $skIds->count(),
                'dokumen' => $rows->where('kategori', 'Dokumen')->count(),
            ],
        ];
    }

    private function csvSafeValue(string $value): string
    {
        return preg_match('/^\s*[=+\-@]/u', $value) ? "'".$value : $value;
    }

    private function adviseesFor(User $dosen): Builder
    {
        return TugasAkhir::where(function (Builder $query) use ($dosen) {
            $query->where('dosen_pembimbing_1', $dosen->id)
                ->orWhere('dosen_pembimbing_2', $dosen->id);
        });
    }

    private function examinerSchedulesFor(User $dosen): Builder
    {
        $legacyScheduleIds = $this->legacyExaminerScheduleIds($dosen);

        return Jadwal::whereIn('jenis', ['sempro', 'sidang'])
            ->where(function (Builder $query) use ($dosen, $legacyScheduleIds) {
                $query->whereHas('penguji', fn (Builder $query) => $query->where('users.id', $dosen->id))
                    ->orWhereIn('id', $legacyScheduleIds);
            });
    }

    private function examinerSkSchedulesFor(User $dosen): Builder
    {
        return $this->examinerSchedulesFor($dosen)
            ->whereDoesntHave('tugasAkhir', function (Builder $query) use ($dosen) {
                $query->where('dosen_pembimbing_1', $dosen->id)
                    ->orWhere('dosen_pembimbing_2', $dosen->id);
            });
    }

    private function schedulesFor(User $dosen): Builder
    {
        $legacyScheduleIds = $this->legacyExaminerScheduleIds($dosen);

        return Jadwal::whereIn('jenis', ['sempro', 'sidang'])
            ->where(function (Builder $query) use ($dosen, $legacyScheduleIds) {
                $query->whereHas('penguji', fn (Builder $query) => $query->where('users.id', $dosen->id))
                    ->orWhereIn('id', $legacyScheduleIds)
                    ->orWhereHas('tugasAkhir', function (Builder $query) use ($dosen) {
                        $query->where('dosen_pembimbing_1', $dosen->id)
                            ->orWhere('dosen_pembimbing_2', $dosen->id);
                    });
            });
    }

    private function legacyExaminerScheduleIds(User $dosen): array
    {
        return Jadwal::whereIn('jenis', ['sempro', 'sidang'])
            ->whereNotNull('dosen_penguji')
            ->whereRaw('LOWER(dosen_penguji) LIKE ?', ['%'.mb_strtolower($dosen->name).'%'])
            ->with('penguji')
            ->get()
            ->filter(fn (Jadwal $schedule) => $schedule->isPenguji($dosen))
            ->pluck('id')
            ->all();
    }

    private function studentRows(User $dosen, string $jenis = 'semua', string $search = '')
    {
        $examinerSchedules = $this->examinerSchedulesFor($dosen)
            ->whereNotNull('tugas_akhir_id')
            ->get(['tugas_akhir_id', 'jenis'])
            ->groupBy('tugas_akhir_id');
        $examinerTaskIds = $examinerSchedules->keys()->all();
        $query = TugasAkhir::with([
            'mahasiswa',
            'dosenPembimbing1',
            'dosenPembimbing2',
            'jadwals' => fn ($query) => $query->latest(),
        ]);

        if ($jenis === 'pembimbing') {
            $query->where(function (Builder $query) use ($dosen) {
                $query->where('dosen_pembimbing_1', $dosen->id)
                    ->orWhere('dosen_pembimbing_2', $dosen->id);
            });
        } elseif ($jenis === 'penguji') {
            $query->whereIn('id', $examinerTaskIds);
        } else {
            $query->where(function (Builder $query) use ($dosen, $examinerTaskIds) {
                $query->where('dosen_pembimbing_1', $dosen->id)
                    ->orWhere('dosen_pembimbing_2', $dosen->id)
                    ->orWhereIn('id', $examinerTaskIds);
            });
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->whereHas('mahasiswa', function (Builder $query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('nim', 'like', '%'.$search.'%');
                })->orWhere('judul', 'like', '%'.$search.'%');
            });
        }

        return $query->latest()->get()->map(function (TugasAkhir $task) use ($dosen, $examinerSchedules) {
            $examinerTypes = $examinerSchedules->get($task->id, collect())
                ->pluck('jenis')
                ->unique()
                ->all();
            $roles = $this->taskRoles(
                $task,
                $dosen,
                $examinerTypes
            );
            $sempro = $task->jadwals->where('jenis', 'sempro')->first();
            $sidang = $task->jadwals->where('jenis', 'sidang')->first();

            return [
                'tugasAkhir' => $task,
                'roles' => $roles,
                'status' => $this->studentStatus($task, $sempro, $sidang),
            ];
        })->values();
    }

    private function taskRoles(TugasAkhir $task, User $dosen, ?array $examinerTypes = null): array
    {
        $roles = [];
        if ((int) $task->dosen_pembimbing_1 === (int) $dosen->id) {
            $roles[] = 'Pembimbing I';
        }
        if ((int) $task->dosen_pembimbing_2 === (int) $dosen->id) {
            $roles[] = 'Pembimbing II';
        }
        $examinerTypes ??= $this->examinerSchedulesFor($dosen)
            ->where('tugas_akhir_id', $task->id)
            ->pluck('jenis')
            ->all();
        foreach (array_unique($examinerTypes) as $jenis) {
            if (in_array($jenis, ['sempro', 'sidang'], true)) {
                $roles[] = $jenis === 'sidang' ? 'Penguji Sidang' : 'Penguji Sempro';
            }
        }

        return $roles;
    }

    private function isInvolvedInTask(TugasAkhir $task, User $dosen): bool
    {
        return (int) $task->dosen_pembimbing_1 === (int) $dosen->id
            || (int) $task->dosen_pembimbing_2 === (int) $dosen->id
            || $this->examinerSchedulesFor($dosen)->where('tugas_akhir_id', $task->id)->exists();
    }

    private function studentStatus(TugasAkhir $task, ?Jadwal $sempro, ?Jadwal $sidang): string
    {
        if ($task->status !== 'Disetujui') {
            return 'Pengajuan Judul';
        }
        if (! $task->dosen_pembimbing_1 || ! $task->dosen_pembimbing_2) {
            return 'Pembimbing Ditetapkan';
        }
        if ($sidang) {
            return 'Sidang';
        }
        if ($sempro) {
            return 'Sempro';
        }

        return 'Pembimbing Ditetapkan';
    }

    private function scheduleRole(Jadwal $jadwal, User $dosen): string
    {
        $roles = [];
        $isPembimbing = (int) $jadwal->tugasAkhir?->dosen_pembimbing_1 === (int) $dosen->id
            || (int) $jadwal->tugasAkhir?->dosen_pembimbing_2 === (int) $dosen->id;

        if ((int) $jadwal->tugasAkhir?->dosen_pembimbing_1 === (int) $dosen->id) {
            $roles[] = 'Pembimbing I';
        }
        if ((int) $jadwal->tugasAkhir?->dosen_pembimbing_2 === (int) $dosen->id) {
            $roles[] = 'Pembimbing II';
        }
        if ($isPembimbing || $jadwal->penguji->contains('id', $dosen->id)
            || trim((string) $jadwal->dosen_penguji) === $dosen->name) {
            $roles[] = 'Penguji';
        }

        return implode(', ', $roles) ?: 'Pembimbing';
    }
}
