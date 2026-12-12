<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BukuTamu extends Model
{
    protected $fillable = [
        'nama_lengkap',
        'instansi_asal',
        'no_hp',
        'tujuan_user_id',
        'nama_tujuan',
        'keperluan',
        'waktu_kunjungan',
        'status',
        'foto',
    ];

    protected $casts = [
        'waktu_kunjungan' => 'datetime',
    ];

    public function tujuanUser()
    {
        return $this->belongsTo(User::class, 'tujuan_user_id');
    }
}
