<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master jenis naskah dinas.
 *
 * kelompok: Arahan | Korespondensi Internal | Korespondensi Eksternal | Khusus
 */
class JenisNaskah extends Model
{
    protected $table = 'jenis_naskahs';

    protected $fillable = ['kode', 'nama', 'kelompok', 'keterangan', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function getLabelAttribute(): string
    {
        return $this->nama.' ('.$this->kelompok.')';
    }
}
