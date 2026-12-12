<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\HasAuditColumns;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Rappasoft\LaravelAuthenticationLog\Traits\AuthenticationLoggable;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use AuthenticationLoggable, HasAuditColumns, HasFactory, HasRoles, LogsActivity, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'unit_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'username'])
            ->logOnlyDirty();
    }

    /**
     * The organisational unit this person belongs to.
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Everyone sharing this person's unit.
     */
    public function colleagues(): HasMany
    {
        return $this->hasMany(self::class, 'unit_id', 'unit_id');
    }

    /**
     * The section head of this person's unit, i.e. the kepala_sub_bagian.
     */
    public function sectionHead(): ?self
    {
        if (! $this->unit) {
            return null;
        }

        return self::query()
            ->where('unit_id', $this->unit_id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'kepala_sub_bagian'))
            ->first();
    }

    /**
     * The department head above this person's unit.
     */
    public function departmentHead(): ?self
    {
        $department = $this->unit?->department();

        if (! $department) {
            return null;
        }

        return self::query()
            ->where('unit_id', $department->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'kepala_bagian'))
            ->first();
    }

    public function director(): ?self
    {
        return self::query()->whereHas('roles', fn ($q) => $q->where('name', 'direktur'))->first();
    }

    /** Minutes this user wrote. */
    public function notulensi(): HasMany
    {
        return $this->hasMany(Notulensi::class, 'notulis_id');
    }

    /** Minutes forwarded to this user as a participant. */
    public function sharedNotulensi(): BelongsToMany
    {
        return $this->belongsToMany(Notulensi::class, 'notulensi_user');
    }

    /**
     * Panel yang boleh dibuka pengguna ini.
     *
     * Dulu berbentuk canAccessPanel(Panel) milik Filament. Logikanya tidak
     * berubah — hanya tidak lagi bergantung pada kelas Panel.
     */
    public function canAccessPanel(string $panelId): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        foreach ($this->roles as $role) {
            if (is_array($role->panel_access) && in_array($panelId, $role->panel_access)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Panel utama yang harus dibuka setelah login.
     */
    public function homePanel(): string
    {
        foreach (['superadmin', 'admin', 'app'] as $panel) {
            if ($this->canAccessPanel($panel)) {
                return $panel;
            }
        }

        return 'app';
    }
}
