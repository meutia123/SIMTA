<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Jadwal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Notifications\MahasiswaNotification;

class TuValidasiBerkasController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'jenis' => 'nullable|in:semua,sempro,sidang',
            'q' => 'nullable|string|max:255',
        ]);

        $query = Jadwal::with(['mahasiswa', 'tugasAkhir'])
            ->whereHas('tugasAkhir')
            ->whereExists(function ($subquery) {
                $subquery->selectRaw('1')
                    ->from('documents')
                    ->whereColumn('documents.user_id', 'jadwals.user_id')
                    ->whereColumn('documents.tugas_akhir_id', 'jadwals.tugas_akhir_id')
                    ->whereColumn('documents.uploaded_by', 'documents.user_id');
            });

        if (($filters['jenis'] ?? 'semua') !== 'semua') {
            $query->where('jenis', $filters['jenis']);
        }

        if (!empty($filters['q'])) {
            $search = trim($filters['q']);

            $query->whereHas('mahasiswa', function ($subquery) use ($search) {
                $subquery->where('name', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%");
            });
        }

        $pengajuan = $query->latest()->get();

        foreach ($pengajuan as $item) {
            $item->dokumen_validasi = Document::where('user_id', $item->user_id)
                ->where('tugas_akhir_id', $item->tugas_akhir_id)
                ->whereColumn('uploaded_by', 'user_id')
                ->latest()
                ->get();
        }

        return view('tu.validasi-berkas', [
            'pengajuan' => $pengajuan,
            'filters' => [
                'jenis' => $filters['jenis'] ?? 'semua',
                'q' => $filters['q'] ?? '',
            ],
        ]);
    }

    public function update(Request $request, Document $document)
    {
        // Pastikan dokumen berasal dari unggahan mahasiswa.
        abort_unless(
            (int) $document->uploaded_by === (int) $document->user_id,
            403,
            'Dokumen ini bukan dokumen unggahan mahasiswa.'
        );

        // Pastikan dokumen terkait dengan pengajuan Sempro atau Sidang.
        $terdaftar = Jadwal::where('user_id', $document->user_id)
            ->where('tugas_akhir_id', $document->tugas_akhir_id)
            ->exists();

        abort_unless($terdaftar, 404);

        $validated = $request->validate([
            'status' => 'required|in:diverifikasi,ditolak',
            'catatan' => 'required_if:status,ditolak|nullable|string|max:1000',
        ], [
            'catatan.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        $document->update([
            'status' => $validated['status'],
            'catatan' => $validated['status'] === 'ditolak'
                ? $validated['catatan']
                : null,
        ]);

        $pesan = $validated['status'] === 'diverifikasi'
            ? 'Dokumen "' . $document->nama_dokumen . '" telah disetujui oleh TU.'
            : 'Dokumen "' . $document->nama_dokumen . '" ditolak oleh TU. Alasan: ' . $validated['catatan'];

        $document->user->notify(new MahasiswaNotification(
            $pesan,
            route('dokumen')
        ));

        return back()->with('success', 'Status validasi dokumen berhasil diperbarui.');
    }
}