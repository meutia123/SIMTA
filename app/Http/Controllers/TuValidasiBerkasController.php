<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Jadwal;
use App\Notifications\MahasiswaNotification;
use Illuminate\Http\Request;

class TuValidasiBerkasController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'jenis' => 'nullable|in:semua,sempro,sidang',
            'q' => 'nullable|string|max:255',
        ]);

        $query = Jadwal::with(['mahasiswa', 'tugasAkhir', 'documents'])
            ->whereHas('tugasAkhir')
            ->where('status', 'menunggu_validasi_tu')
            ->whereHas('documents', function ($subquery) {
                $subquery->whereColumn('documents.user_id', 'jadwals.user_id')
                    ->whereColumn('documents.uploaded_by', 'jadwals.user_id')
                    ->whereIn('documents.nama_dokumen', array_column(Jadwal::REQUIRED_EXAM_DOCUMENTS, 'nama'));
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
            $item->dokumen_validasi = $item->documents
                ->where('user_id', $item->user_id)
                ->where('uploaded_by', $item->user_id)
                ->whereIn('nama_dokumen', array_column(Jadwal::REQUIRED_EXAM_DOCUMENTS, 'nama'))
                ->sortByDesc('id')
                ->values();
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

        $schedule = Jadwal::whereKey($document->jadwal_id)
            ->where('user_id', $document->user_id)
            ->where('tugas_akhir_id', $document->tugas_akhir_id)
            ->where('status', 'menunggu_validasi_tu')
            ->first();
        abort_unless(
            $schedule
            && (int) $document->uploaded_by === (int) $document->user_id
            && in_array($document->nama_dokumen, array_column(Jadwal::REQUIRED_EXAM_DOCUMENTS, 'nama'), true),
            404
        );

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

        $requiredDocuments = $schedule->documents()
            ->where('user_id', $schedule->user_id)
            ->where('uploaded_by', $schedule->user_id)
            ->whereIn('nama_dokumen', array_column(Jadwal::REQUIRED_EXAM_DOCUMENTS, 'nama'))
            ->orderByDesc('id')
            ->get()
            ->unique('nama_dokumen');
        $allReviewed = count(Jadwal::REQUIRED_EXAM_DOCUMENTS) === $requiredDocuments->count()
            && $requiredDocuments->every(fn (Document $item) => in_array($item->status, ['diverifikasi', 'ditolak'], true));
        $hasRejection = false;

        if ($allReviewed) {
            $hasRejection = $requiredDocuments->contains(fn (Document $item) => $item->status === 'ditolak');
            $schedule->update([
                'status' => $hasRejection ? 'perlu_perbaikan_berkas' : 'menunggu',
            ]);
        }

        $pesan = $validated['status'] === 'diverifikasi'
            ? 'Dokumen "' . $document->nama_dokumen . '" telah disetujui oleh TU.'
            : 'Dokumen "' . $document->nama_dokumen . '" ditolak oleh TU. Alasan: ' . $validated['catatan'];

        $document->user->notify(new MahasiswaNotification(
            $pesan,
            route($schedule->jenis === 'sempro' ? 'tugas-akhir.daftar-sempro' : 'tugas-akhir.daftar-sidang')
        ));

        if ($allReviewed) {
            $message = $hasRejection
                ? 'Berkas pendaftaran ujian perlu diperbaiki dan dikirim ulang.'
                : 'Seluruh berkas pendaftaran ujian telah diverifikasi TU dan diteruskan ke Prodi.';
            $document->user->notify(new MahasiswaNotification(
                $message,
                route($schedule->jenis === 'sempro' ? 'tugas-akhir.daftar-sempro' : 'tugas-akhir.daftar-sidang')
            ));
        }

        return back()->with('success', 'Status validasi dokumen berhasil diperbarui.');
    }
}