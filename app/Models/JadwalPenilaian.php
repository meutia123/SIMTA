<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPenilaian extends Model
{
    protected $table = 'jadwal_penilaians';

    protected $fillable = [
        'jadwal_id',
        'dosen_id',
        'nilai_sistematika',
        'nilai_konten',
        'nilai_presentasi',
        'nilai_pembimbing',
    ];

    protected $casts = [
        'nilai_sistematika' => 'decimal:2',
        'nilai_konten' => 'decimal:2',
        'nilai_presentasi' => 'decimal:2',
        'nilai_pembimbing' => 'decimal:2',
    ];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }
}
