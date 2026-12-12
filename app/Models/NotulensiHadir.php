<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris daftar hadir rapat (dapat diisi peserta sendiri lewat tautan). */
class NotulensiHadir extends Model
{
    protected $table = 'notulensi_hadirs';

    protected $fillable = [
        'notulensi_id', 'user_id', 'nama', 'jabatan', 'unit',
        'kehadiran', 'tanda_tangan', 'dikonfirmasi_pada', 'token',
    ];

    protected $casts = ['dikonfirmasi_pada' => 'datetime'];
}
