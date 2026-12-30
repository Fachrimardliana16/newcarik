<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Arsip extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_cipta' => 'date',
        'dipindahkan_pada' => 'datetime',
        'musnah_pada' => 'datetime',
        'diserahkan_pada' => 'datetime',
        'berita_acara_tanggal' => 'date',
    ];

    public function peminjamans()
    {
        return $this->hasMany(ArsipPeminjaman::class, 'arsip_id');
    }

    public function peminjamanAktif()
    {
        return $this->hasOne(ArsipPeminjaman::class, 'arsip_id')->where('status', 'Dipinjam');
    }

    public function klasifikasiArsip()
    {
        return $this->belongsTo(KlasifikasiArsip::class, 'klasifikasi_arsip_id');
    }

    public function suratMasuk()
    {
        return $this->belongsTo(SuratMasuk::class);
    }

    public function suratKeluar()
    {
        return $this->belongsTo(SuratKeluar::class);
    }

    public function notaDinas()
    {
        return $this->belongsTo(NotaDinas::class);
    }

    // Accessor for dynamic retention status based on ANRI JRA
    public function getFaseRetensiAttribute()
    {
        if (! $this->klasifikasiArsip || ! $this->klasifikasiArsip->jadwalRetensiArsip) {
            return 'Tidak Ada JRA';
        }

        $jra = $this->klasifikasiArsip->jadwalRetensiArsip;
        $tahunCipta = $this->tanggal_cipta ? $this->tanggal_cipta->year : now()->year;
        $tahunSekarang = now()->year;
        $umur = $tahunSekarang - $tahunCipta;

        if ($umur <= $jra->retensi_aktif) {
            return 'Aktif';
        } elseif ($umur <= ($jra->retensi_aktif + $jra->retensi_inaktif)) {
            return 'Inaktif';
        } else {
            return 'Usul '.$jra->keterangan_penyusutan;
        }
    }
}
