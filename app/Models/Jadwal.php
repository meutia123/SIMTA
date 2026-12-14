<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jadwal extends Model
{
    public const RUBRIC_WEIGHTS = [
        'nilai_sistematika' => 15,
        'nilai_konten' => 50,
        'nilai_presentasi' => 15,
        'nilai_pembimbing' => 20,
    ];

    public const REQUIRED_EXAM_DOCUMENTS = [
        'formulir' => [
            'nama' => 'Formulir Pengajuan Judul',
            'jenis' => 'Formulir',
        ],
        'proposal' => [
            'nama' => 'Proposal Skripsi',
            'jenis' => 'Proposal',
        ],
        'surat' => [
            'nama' => 'Surat Persyaratan',
            'jenis' => 'Administrasi',
        ],
        'transkrip' => [
            'nama' => 'Transkrip Nilai',
            'jenis' => 'Akademik',
        ],
        'kartu_bimbingan' => [
            'nama' => 'Kartu Bimbingan',
            'jenis' => 'Administrasi',
        ],
    ];

    protected $fillable = [
        'user_id',
        'tugas_akhir_id',
        'jenis',
        'waktu',
        'lokasi',
        'dosen_penguji',
        'status',
        'catatan',
        'sk_tim_penguji_nomor',
        'sk_tim_penguji_tanggal',
        'sk_tim_penguji_file',
        'sk_tim_penguji_diminta_at',
        'nilai',
        'hasil',
        'nilai_presentasi',
        'nilai_naskah',
        'nilai_penguasaan',
        'status_validasi_nilai',
        'catatan_validasi_nilai',
        'dosen_penilai_id',
        'sempro_repeat_approved_at',
        'sempro_repeat_approved_by',
    ];

    protected $casts = [
        'waktu' => 'datetime',
        'sk_tim_penguji_tanggal' => 'date',
        'sk_tim_penguji_diminta_at' => 'datetime',
        'nilai' => 'decimal:2',
        'nilai_presentasi' => 'decimal:2',
        'nilai_naskah' => 'decimal:2',
        'nilai_penguasaan' => 'decimal:2',
        'sempro_repeat_approved_at' => 'datetime',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tugasAkhir(): BelongsTo
    {
        return $this->belongsTo(TugasAkhir::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function penguji(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'jadwal_penguji', 'jadwal_id', 'dosen_id')
            ->withPivot('hadir');
    }

    public function dosenPenilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_penilai_id');
    }

    public function semproRepeatApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sempro_repeat_approved_by');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(JadwalPenilaian::class, 'jadwal_id');
    }

    public function isPembimbing(User $dosen): bool
    {
        $task = $this->relationLoaded('tugasAkhir')
            ? $this->tugasAkhir
            : $this->tugasAkhir()->first();

        return $task !== null
            && (
                (int) $task->dosen_pembimbing_1 === (int) $dosen->id
                || (int) $task->dosen_pembimbing_2 === (int) $dosen->id
            );
    }

    public function isPenguji(User $dosen): bool
    {
        if ($this->relationLoaded('penguji')) {
            if ($this->penguji->isNotEmpty()) {
                $penguji = $this->penguji->firstWhere('id', $dosen->id);

                return $penguji !== null && (bool) ($penguji->pivot->hadir ?? true);
            }
        } elseif ($this->penguji()->exists()) {
            return $this->penguji()
                ->where('users.id', $dosen->id)
                ->wherePivot('hadir', true)
                ->exists();
        }

        // Kompatibilitas jadwal lama yang menyimpan nama penguji sebagai teks.
        // Nama dosen dapat mengandung koma; pemisahnya adalah "/" atau ";".
        $namaPenguji = preg_split(
            '/\s*(?:\/|;|\r?\n)\s*/u',
            (string) $this->dosen_penguji,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        return collect($namaPenguji ?: [])->contains(
            fn ($name) => mb_strtolower(trim($name)) === mb_strtolower($dosen->name)
        );
    }

    public function hasilLulus(): bool
    {
        if ($this->jenis === 'sempro') {
            return in_array($this->hasil, [
                'A',
                'B',
                'C',
                'Diterima',
                'Diterima dengan Perbaikan',
                'Lulus', // kompatibilitas nilai lama
            ], true);
        }

        if ($this->jenis === 'sidang') {
            return in_array($this->hasil, ['A', 'B', 'C', 'Lulus'], true);
        }

        return $this->hasil === 'Lulus';
    }

    public function hasilPerluMengulang(): bool
    {
        if ($this->jenis === 'sempro') {
            return in_array($this->hasil, ['Ditolak', 'Mengulang'], true);
        }

        return $this->hasil === 'Mengulang';
    }

    public function nilaiTervalidasi(): bool
    {
        return $this->nilai !== null
            && $this->hasil !== null
            && in_array($this->status_validasi_nilai, [null, 'tervalidasi'], true);
    }
}
