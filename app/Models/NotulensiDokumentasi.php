<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Berkas dokumentasi rapat (foto, notula pindai, lampiran). */
class NotulensiDokumentasi extends Model
{
    protected $table = 'notulensi_dokumentasis';

    protected $fillable = [
        'notulensi_id', 'file_path', 'nama_asli', 'mime_type',
        'ukuran', 'keterangan', 'diunggah_oleh',
    ];
}
