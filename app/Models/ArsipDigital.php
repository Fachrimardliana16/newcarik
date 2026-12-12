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
}
