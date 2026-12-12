<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Satu baris jejak persetujuan naskah (SRIKANDI/ANRI: wajib dapat diaudit).
 */
class ApprovalHistory extends Model
{
    protected $fillable = [
        'document_type',
        'document_id',
        'from_status_id',
        'to_status_id',
        'aksi',
        'actor_id',
        'actor_name',
        'plh_name',
        'catatan',
        'signature_hash',
        'terjadi_pada',
    ];

    protected $casts = [
        'terjadi_pada' => 'datetime',
    ];

    public function document(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function dariStatus(): BelongsTo
    {
        return $this->belongsTo(StatusSurat::class, 'from_status_id');
    }

    public function keStatus(): BelongsTo
    {
        return $this->belongsTo(StatusSurat::class, 'to_status_id');
    }

    /**
     * Catat satu peristiwa persetujuan.
     *
     * Kegagalan pencatatan tidak boleh menggagalkan aksi utamanya, tetapi juga
     * tidak boleh hilang diam-diam — karena itu error-nya dilaporkan lewat log.
     *
     * @param  array<string, mixed>  $tambahan
     */
    public static function catat(Model $dokumen, string $aksi, ?User $oleh = null, array $tambahan = []): ?self
    {
        try {
            return self::create(array_merge([
                'document_type' => $dokumen->getMorphClass(),
                'document_id' => $dokumen->getKey(),
                'from_status_id' => $dokumen->getOriginal('status_surat_id'),
                'to_status_id' => $dokumen->getAttribute('status_surat_id'),
                'aksi' => $aksi,
                'actor_id' => $oleh?->getKey(),
                'actor_name' => $oleh?->name,
                'terjadi_pada' => now(),
            ], $tambahan));
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
