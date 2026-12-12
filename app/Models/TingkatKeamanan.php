<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master tingkat keamanan naskah dinas.
 *
 * bobot menentukan urutan akses: makin besar makin ketat pembatasannya.
 * kode: SR / R / TK / B
 */
class TingkatKeamanan extends Model
{
    protected $table = 'tingkat_keamanans';

    protected $fillable = ['kode', 'nama', 'bobot', 'akibat', 'aktif'];

    protected $casts = ['aktif' => 'boolean', 'bobot' => 'integer'];

    public function getLabelAttribute(): string
    {
        return $this->kode.' — '.$this->nama;
    }
}
