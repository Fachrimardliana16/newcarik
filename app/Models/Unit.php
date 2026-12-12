<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A node in the organisational tree.
 *
 * type is one of:
 *   direksi          — level 1, the director's office
 *   departement      — level 2, a department (kepala_bagian lives here)
 *   sub_department   — level 3, a sub-department (kepala_sub_bagian lives here)
 *   unit_cabang      — level 3, a branch: peer of a sub-department, parented by
 *                      the directorate, so it reports straight to the director
 *   seksi            — level 4, a section under a branch (kepala_seksi lives here)
 *
 * Two facts about the tree are easy to get wrong and both matter to routing:
 *
 *   1. A branch is a SIBLING of a sub-department, not its child. Its parent is
 *      the direksi node. Anything that walks the tree as "parent == my
 *      supervisor" is wrong for branches.
 *   2. A section (seksi) only exists under a branch, never under a department.
 *      Nothing else in the organisation has a fourth level.
 */
class Unit extends Model
{
    use HasFactory;

    public const TYPE_DIREKSI = 'direksi';

    public const TYPE_DEPARTEMENT = 'departement';

    public const TYPE_SUB_DEPARTEMENT = 'sub_departement';

    /** Branch / unit, peer-rank with a sub-department but reporting to the director. */
    public const TYPE_UNIT_CABANG = 'unit_cabang';

    /** Section under a branch. Only level in the tree that sits below level 3. */
    public const TYPE_SEKSI = 'seksi';

    public const LEVEL_DIREKSI = 1;

    public const LEVEL_DEPARTEMENT = 2;

    public const LEVEL_SUB_DEPARTEMENT = 3;

    public const LEVEL_UNIT_CABANG = 3;

    public const LEVEL_SEKSI = 4;

    /** Unit types that hold staff members, i.e. anything below the head office. */
    public const WORKING_TYPES = [
        self::TYPE_SUB_DEPARTEMENT,
        self::TYPE_UNIT_CABANG,
        self::TYPE_SEKSI,
    ];

    protected $fillable = [
        'name',
        'code',
        'type',
        'parent_id',
        'level',
    ];

    protected $casts = [
        'level' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * The department this unit sits under, whether that is its parent (for a
     * sub-department) or itself (for a department).
     *
     * A branch and a section have NO department — that is the point of them.
     * Returning null keeps every "walk up to my department" caller from
     * silently treating the directorate as a department.
     */
    public function department(): ?self
    {
        return match ($this->type) {
            self::TYPE_SUB_DEPARTEMENT => $this->parent,
            self::TYPE_DEPARTEMENT => $this,
            default => null,
        };
    }

    /**
     * The directorate, i.e. the top of the tree.
     */
    public function direksi(): ?self
    {
        $node = $this;

        while ($node?->parent) {
            $node = $node->parent;
        }

        return $node;
    }

    /**
     * The node this unit escalates to: the parent for a department or
     * sub-department, the directorate for a branch.
     */
    public function supervisorUnit(): ?self
    {
        return $this->type === self::TYPE_DIREKSI ? null : $this->parent;
    }

    public function isBranch(): bool
    {
        return $this->type === self::TYPE_UNIT_CABANG;
    }

    public function isSection(): bool
    {
        return $this->type === self::TYPE_SEKSI;
    }

    public function reportsToDirector(): bool
    {
        return $this->isBranch() || $this->type === self::TYPE_DIREKSI;
    }

    /**
     * All sub-departments under this unit.
     */
    public function subDepartments(): HasMany
    {
        return $this->children()->where('type', self::TYPE_SUB_DEPARTEMENT);
    }

    /**
     * Branches report to the director, not into a department.
     */
    public function branches(): HasMany
    {
        return $this->children()->where('type', self::TYPE_UNIT_CABANG);
    }

    /**
     * Sections exist only under a branch. The filter is defensive on purpose:
     * a malformed tree should read as "this branch has no sections" rather
     * than quietly treating some department's sub-departments as sections.
     */
    public function sections(): HasMany
    {
        return $this->children()->where('type', self::TYPE_SEKSI);
    }

    public function isSameDepartmentAs(?self $other): bool
    {
        return $other !== null
            && $this->department()?->id === $other->department()?->id;
    }
}