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

class SuratKeluar extends Model
{
    use GuardsApprovalChain, HasAuditColumns, HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'nomor_surat',
        'tanggal_surat',
        'tujuan',
        'is_internal',
        'tujuan_user_id',
        'perihal',
        'sifat',
        'status',
        'isi_surat',
        'data_template',
        'verifikator_id', 'verified_by_id', 'verified_at', 'catatan_verifikasi',
        'sent_at', 'sent_to', 'delivery_method', 'dokumen_template_path',
        'tembusan',
        'file_path',
        'penandatangan_id',
        'qr_code',
        'signature_hash',
        'signed_at',
        'actual_signer_id',
        'signed_by_plh',
        'template_id', // Added this line
        'klasifikasi_arsip_id',
        'status_surat_id',
        'tampilkan_header',
        'original_name', 'mime_type', 'file_size', 'file_size_asli', 'file_hash',
        'kode_fungsi', 'keamanan', 'kecepatan', 'jenis_naskah', 'tenggat',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'signed_at' => 'datetime',
            'data_template' => 'array',
            'verified_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nomor_surat', 'status', 'perihal'])
            ->logOnlyDirty();
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penandatangan_id');
    }

    public function klasifikasiArsip(): BelongsTo
    {
        return $this->belongsTo(KlasifikasiArsip::class);
    }

    public function statusSurat(): BelongsTo
    {
        return $this->belongsTo(StatusSurat::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(TemplateSurat::class);
    }

    public function splaners(): HasMany
    {
        return $this->hasMany(Splaner::class);
    }

    public function tujuanUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tujuan_user_id');
    }

    public function disposisis(): HasMany
    {
        return $this->hasMany(Disposisi::class);
    }

    public function suratMasuk(): HasOne
    {
        return $this->hasOne(SuratMasuk::class, 'surat_keluar_id');
    }

    public function arsip(): HasOne
    {
        return $this->hasOne(Arsip::class, 'surat_keluar_id');
    }

    public function tembusanUsers(): MorphToMany
    {
        return $this->morphToMany(User::class, 'tembusanable', 'document_tembusans')->withTimestamps();
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikator_id');
    }

    /**
     * Pembuat naskah — titik awal rantai persetujuan.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
