<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable implements MustVerifyEmailContract
{
    use HasFactory, Notifiable;

    protected $attributes = [
        'account_status' => 'approved',
    ];

    protected $fillable = [
        'name',
        'nim',
        'email',
        'password',
        'role',
        'ktm_path',
        'account_status',
        'account_approved_at',
        'account_approved_by',
        'account_rejection_reason',
        'foto_path',
        'angkatan',
        'program_studi',
        'no_hp',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function jadwalsAsPenguji(): BelongsToMany
    {
        return $this->belongsToMany(Jadwal::class, 'jadwal_penguji', 'dosen_id', 'jadwal_id');
    }
}