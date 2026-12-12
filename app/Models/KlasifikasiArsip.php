<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KlasifikasiArsip extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode', 'nama', 'keterangan', 'parent_id', 'level',
        'nilai_guna', 'retensi_aktif', 'retensi_inaktif', 'nasib_akhir', 'dasar_hukum',
    ];

    public function parent()
    {
        return $this->belongsTo(KlasifikasiArsip::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(KlasifikasiArsip::class, 'parent_id');
    }

    public function suratMasuks()
    {
        return $this->hasMany(SuratMasuk::class);
    }

    public function suratKeluars()
    {
        return $this->hasMany(SuratKeluar::class);
    }

    public function jadwalRetensiArsip()
    {
        return $this->hasOne(JadwalRetensiArsip::class, 'klasifikasi_arsip_id');
    }

    public function arsips()
    {
        return $this->hasMany(Arsip::class, 'klasifikasi_arsip_id');
    }
}
