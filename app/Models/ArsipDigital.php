<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArsipDigital extends Model
{
    use HasFactory;

    protected $fillable = [
        'judul',
        'nomor_arsip',
        'kategori',
        'klasifikasi_arsip_id',
        'tingkat_perkembangan',
        'sifat_arsip',
        'status_arsip',
        'lokasi_fisik',
        'file_path',
        'original_name',
        'original_size',
        'mime_type',
        'is_compressed',
        'deskripsi',
        'tanggal_arsip',
        'uploaded_by',
    ];

    protected $casts = [
        'tanggal_arsip' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function klasifikasiArsip()
    {
        return $this->belongsTo(KlasifikasiArsip::class, 'klasifikasi_arsip_id');
    }
}
