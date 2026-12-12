<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master kecepatan penyampaian naskah.
 *
 * Kolom `jam` dipakai menghitung tenggat penanganan otomatis
 * (Amat Segera 24 jam, Segera 48 jam, Biasa 120 jam).
 */
class KecepatanNaskah extends Model
{
    protected $table = 'kecepatan_naskahs';

    protected $fillable = ['kode', 'nama', 'jam', 'keterangan', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean', 'jam' => 'integer'];

    public function getLabelAttribute(): string
    {
        return $this->nama.' — '.$this->keterangan;
    }
}
