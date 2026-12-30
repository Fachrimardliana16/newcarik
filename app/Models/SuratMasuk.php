<?php

namespace App\Models;

use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\GuardsApprovalChain;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class SuratMasuk extends Model
{
    use GuardsApprovalChain, HasAuditColumns, HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'surat_keluar_id',
        'nomor_surat',
        'nomor_agenda',
        'tanggal_surat',
        'tanggal_diterima',
        'pengirim',
        'tujuan_user_id',
        'perihal',
        'sifat',
        'status',
        'isi_ringkas',
        'tembusan',
        'file_path',
        'klasifikasi_arsip_id',
        'status_surat_id',
        'original_name', 'mime_type', 'file_size', 'file_size_asli', 'file_hash',
        'kode_fungsi', 'keamanan', 'kecepatan', 'jenis_naskah', 'tenggat',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'tanggal_diterima' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nomor_surat', 'status', 'perihal'])
            ->logOnlyDirty();
    }

    public function tujuanUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tujuan_user_id');
    }

    public function disposisis(): HasMany
    {
        return $this->hasMany(Disposisi::class);
    }

    public function suratKeluar(): BelongsTo
    {
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id');
    }

    public function arsip(): HasOne
    {
        return $this->hasOne(Arsip::class, 'surat_masuk_id');
    }

    public function tembusanUsers(): MorphToMany
    {
        return $this->morphToMany(User::class, 'tembusanable', 'document_tembusans')->withTimestamps();
    }

    public function klasifikasiArsip(): BelongsTo
    {
        return $this->belongsTo(KlasifikasiArsip::class);
    }

    public function statusSurat(): BelongsTo
    {
        return $this->belongsTo(StatusSurat::class);
    }

    public function splaners(): HasMany
    {
        return $this->hasMany(Splaner::class);
    }

    /**
     * Pembuat naskah — titik awal rantai persetujuan.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
