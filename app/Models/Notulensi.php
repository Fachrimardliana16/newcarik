<?php

namespace App\Models;

use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Notulensi extends Model
{
    use HasAuditColumns, LogsActivity, SoftDeletes;

    protected $fillable = [
        'tanggal',
        'tempat',
        'agenda',
        'pimpinan_rapat',
        'notulis_id',
        'peserta',
        'isi_notulensi',
        'file_path',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected static function booted(): void
    {
        // Tautan daftar hadir online harus selalu ada agar bisa dibagikan.
        static::creating(function (self $n) {
            $n->token_hadir ??= \Illuminate\Support\Str::random(40);
        });
    }

    protected $casts = [
        'tanggal' => 'date',
        'peserta' => 'array',
        'approved_at' => 'datetime',
        'signed_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['agenda', 'status'])
            ->logOnlyDirty();
    }

    public function notulis()
    {
        return $this->belongsTo(User::class, 'notulis_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function sharedUsers()
    {
        return $this->belongsToMany(User::class, 'notulensi_user');
    }

    /** Daftar hadir online. */
    public function daftarHadir(): HasMany
    {
        return $this->hasMany(NotulensiHadir::class, 'notulensi_id');
    }

    /** Dokumentasi rapat. */
    public function dokumentasi(): HasMany
    {
        return $this->hasMany(NotulensiDokumentasi::class, 'notulensi_id');
    }
}
