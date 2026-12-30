<?php

namespace App\Models;

use App\Traits\HasAuditColumns;
use App\Services\DisposisiRoutingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Disposisi extends Model
{
    use HasAuditColumns, HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'surat_masuk_id',
        'surat_keluar_id',
        'dari_user_id',
        'kepada_user_id',
        'instruksi',
        'tembusan',
        'prioritas',
        'status',
        'batas_waktu',
        'dibaca_pada',
        'selesai_pada',
        'catatan_penyelesaian',
        'catatan_pengembalian',
        'dikembalikan_pada',
    ];

    protected $casts = [
        'batas_waktu' => 'date',
        'dibaca_pada' => 'datetime',
        'selesai_pada' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'instruksi'])
            ->logOnlyDirty();
    }

    public function suratMasuk()
    {
        return $this->belongsTo(SuratMasuk::class);
    }

    public function dariUser()
    {
        return $this->belongsTo(User::class, 'dari_user_id');
    }

    public function kepadaUser()
    {
        return $this->belongsTo(User::class, 'kepada_user_id');
    }

    public function suratKeluar()
    {
        return $this->belongsTo(SuratKeluar::class);
    }

    public function dariUnit()
    {
        return $this->belongsTo(Unit::class, 'dari_unit_id');
    }

    public function kepadaUnit()
    {
        return $this->belongsTo(Unit::class, 'kepada_unit_id');
    }

    public function tembusanUsers(): MorphToMany
    {
        return $this->morphToMany(User::class, 'tembusanable', 'document_tembusans')->withTimestamps();
    }

    /**
     * Enforce the hierarchy on every write, not just in the Filament form.
     *
     * The Select in the form is a convenience; this is the rule. Without it any
     * other write path (tinker, an API, a future action, a bulk operation) can
     * post a letter straight to the director and nobody notices until the audit
     * trail is read.
     */
    protected static function booted(): void
    {
        static::saving(function (self $disposisi): void {
            $from = $disposisi->dariUser;
            $to = $disposisi->kepadaUser;

            if (! $from || ! $to) {
                return;
            }

            $routing = app(DisposisiRoutingService::class);

            if (! $routing->canRouteTo($from, $to)) {
                throw ValidationException::withMessages([
                    'kepada_user_id' => $routing->explainRejection($from, $to)
                        ?? 'Penerima tidak dapat dipilih untuk alur disposisi ini.',
                ]);
            }

            // Per-hop unit snapshot: the org chart can change later, and the audit
            // trail must still say which units the letter crossed at the time.
            $disposisi->dari_unit_id = $from->unit_id;
            $disposisi->kepada_unit_id = $to->unit_id;
            $disposisi->step ??= static::nextStepFor($disposisi);
        });
    }

    private static function nextStepFor(self $disposisi): int
    {
        // Kedalaman rantai dihitung per surat (bukan per pengirim), supaya
        // disposisi tahap 2 pada surat yang sama benar-benar bernilai 2.
        $query = static::query()->whereNull('deleted_at');

        if ($disposisi->surat_masuk_id) {
            $query->where('surat_masuk_id', $disposisi->surat_masuk_id);
        } elseif ($disposisi->surat_keluar_id) {
            $query->where('surat_keluar_id', $disposisi->surat_keluar_id);
        } else {
            return 1;
        }

        return (int) $query->max('step') + 1;
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $inner) use ($user) {
            $inner->where('dari_user_id', $user->id)
                ->orWhere('kepada_user_id', $user->id);
        });
    }
}
