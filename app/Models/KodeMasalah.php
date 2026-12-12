<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master kode masalah (fungsi) tata naskah dinas.
 *
 * Fasilitatif = penunjang (HK/000, KU/900, …); substantif = tugas pokok
 * instansi. Surat masuk dan surat keluar memakai skema yang sama.
 */
class KodeMasalah extends Model
{
    protected $table = 'kode_masalahs';

    protected $fillable = ['kode', 'nama', 'kelompok', 'keterangan', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    /** Label untuk dropdown: "HK/000 — Hukum / Umum". */
    public function getLabelAttribute(): string
    {
        return $this->kode.' — '.$this->nama;
    }
}
