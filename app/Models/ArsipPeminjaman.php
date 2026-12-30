<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArsipPeminjaman extends Model
{
    protected $table = 'arsip_peminjamans';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_pinjam' => 'date',
        'rencana_kembali' => 'date',
        'tanggal_kembali' => 'date',
    ];

    public function arsip()
    {
        return $this->belongsTo(Arsip::class, 'arsip_id');
    }

    public function peminjam()
    {
        return $this->belongsTo(User::class, 'peminjam_id');
    }
}
