<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalRetensiArsip extends Model
{
    protected $guarded = ['id'];

    public function klasifikasiArsip()
    {
        return $this->belongsTo(KlasifikasiArsip::class, 'klasifikasi_arsip_id');
    }
}
