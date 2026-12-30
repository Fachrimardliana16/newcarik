<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NotaDinas extends Model
{
    protected $fillable = [
        'nomor_nota', 'tanggal', 'perihal', 'jenis', 'kategori_nota_dinas_id', 'status',
        'isi_nota', 'file_path', 'catatan_verifikator', 'tujuan_user_id',
        'original_name', 'mime_type', 'file_size', 'file_size_asli', 'file_hash',
        'qr_code', 'signature_hash', 'signed_at', 'actual_signer_id', 'tembusan',
        'created_by', 'updated_by',
    ];

    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    public const JENIS = [
        'permohonan_pengajuan' => 'Permohonan / Pengajuan',
        'pemberitahuan_informasi' => 'Pemberitahuan / Informasi',
        'undangan_internal' => 'Undangan Internal',
        'instruksi_penugasan' => 'Instruksi / Penugasan',
        'laporan' => 'Laporan',
        'tanggapan' => 'Tanggapan',
        'koordinasi' => 'Koordinasi',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'signed_at' => 'datetime',
    ];

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? ucfirst((string) $this->jenis);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (! $model->created_by) {
                $model->created_by = auth()->id();
            }
        });

        static::updating(function ($model) {
            $model->updated_by = auth()->id();
        });

        static::deleting(function ($model) {
            $model->deleted_by = auth()->id();
            $model->save();
        });
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function tujuanUser()
    {
        return $this->belongsTo(User::class, 'tujuan_user_id');
    }

    public function kategori()
    {
        return $this->belongsTo(KategoriNotaDinas::class, 'kategori_nota_dinas_id');
    }

    public function arsip(): HasOne
    {
        return $this->hasOne(Arsip::class, 'nota_dinas_id');
    }

    public function tembusanUsers(): MorphToMany
    {
        return $this->morphToMany(User::class, 'tembusanable', 'document_tembusans')->withTimestamps();
    }

    public function signer()
    {
        return $this->belongsTo(User::class, 'actual_signer_id');
    }
}
