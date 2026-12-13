<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jadwal extends Model
{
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
        return $this->belongsToMany(User::class, 'jadwal_penguji', 'jadwal_id', 'dosen_id');
    }

    public function dosenPenilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_penilai_id');
    }

    public function semproRepeatApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sempro_repeat_approved_by');
    }

    public function nilaiTervalidasi(): bool
    {
        return $this->nilai !== null
            && $this->hasil !== null
            && in_array($this->status_validasi_nilai, [null, 'tervalidasi'], true);
    }
}
