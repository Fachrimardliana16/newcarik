<?php

namespace App\Services;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Decides who a given person is allowed to disposition a letter to.
 *
 * DisposisiResource used to offer `User::pluck('name','id')` — every employee in
 * the company. A staff member could send a letter straight to the director, and
 * a letter could be passed sideways into another department without its head ever
 * seeing it.
 *
 * The rules are derived from the unit tree, so they hold for any organisation
 * chart rather than a hardcoded list of names:
 *
 *   staff        -> peers and their own sub-department head
 *   kasubag      -> own sub-department, own department head, and the secretary
 *   kepala_bagian-> own sub-department heads, any other department head, and the
 *                   secretary
 *   kepala_cabang-> anyone inside their own branch, and the secretary
 *   sekretaris   -> anyone (the gatekeeper; see below)
 *   direktur     -> anyone
 *   admin / super_admin -> anyone
 *
 * THE SECRETARY IS A GATEKEEPER
 * -----------------------------
 * Kesekretariatan dan Kearsipan is an ordinary sub-department of Bagian Umum, but
 * its head holds the `sekretaris` role and that role changes the rules: no letter
 * reaches a director except through them, no matter who sent it or where it came
 * from — external mail, a branch, or another internal unit. Every escalation path
 * below therefore terminates at the secretary rather than at a director, and the
 * secretary then distributes onward.
 *
 * That is also why a department head cannot reach directly into a branch. The
 * branch head reports to the director, and the director is reached through the
 * secretary, so a letter bound for a branch from inside a department has to go
 * up to the secretary first. Skipping that hop is the exact level-skip the
 * hierarchy exists to prevent.
 *
 * A branch (Unit::TYPE_UNIT_CABANG) is a SIBLING of a sub-department, not its
 * child, and reports straight to the director. So a branch never hands a letter
 * to a department's sub-department, and a department never hands one to a
 * branch; both go up to the secretary, who decides where it lands.
 */
class DisposisiRoutingService
{
    /**
     * Roles that may route anywhere. These sit above the gateway: the secretary
     * because they ARE the gateway, the directors because they are the final
     * destination the gateway feeds, admin because they are system accounts
     * rather than participants in the letter flow.
     */
    private const GLOBAL_ROUTER_ROLES = ['direktur', 'sekretaris', 'super_admin', 'admin'];

    /**
     * Users in $from's unit that $from may send to.
     *
     * @return Collection<int, User>
     */
    public function allowedRecipients(User $from): Collection
    {
        if ($from->unit_id === null) {
            return $this->fallbackRecipients($from);
        }

        $fromUnit = $from->unit;

        if ($from->hasAnyRole(self::GLOBAL_ROUTER_ROLES)) {
            // The director, the secretary and the admin accounts are not inside a
            // department chain; they may route to anyone who can act on a letter.
            return $this->activeUsers()->get();
        }

        return $this->recipientsForRole($this->effectiveRole($from), $fromUnit)
            ->unique('id')
            ->values();
    }

    /**
     * @return Collection<int, User>
     */
    private function recipientsForRole(string $role, Unit $unit): Collection
    {
        // A branch head is the only leader inside a branch, so the branch's
        // internal recipients are its own staff regardless of their role.
        if ($unit->isBranch()) {
            return $this->recipientsWithinUnit($unit)->merge($this->secretaries());
        }

        return match ($role) {
            'kepala_cabang' => $this->recipientsWithinUnit($unit)->merge($this->secretaries()),

            'kepala_sub_bagian' => $this->recipientsWithinUnit($unit)
                ->merge($this->departmentHeadOf($unit))
                ->merge($this->secretaries()),

            'kepala_bagian' => $this->recipientsForDepartmentHead($unit)
                ->merge($this->secretaries()),

            'staff' => $this->recipientsWithinUnit($unit),

            default => $this->recipientsWithinUnit($unit),
        };
    }

    /**
     * Staff and sub-department heads stay inside their own sub-department.
     *
     * @return Collection<int, User>
     */
    private function recipientsWithinUnit(Unit $unit): Collection
    {
        return $this->activeUsers()
            ->where('unit_id', $unit->id)
            ->get();
    }

    /**
     * The department head that owns $unit, if any.
     *
     * @return Collection<int, User>
     */
    private function departmentHeadOf(Unit $unit): Collection
    {
        $department = $unit->department();

        if (! $department) {
            return collect();
        }

        return $this->activeUsers()
            ->where('unit_id', $department->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'kepala_bagian'))
            ->get();
    }

    /**
     * A department head may address:
     *   - the sub-department heads of their own department
     *   - any other department head (for cross-department hand-off)
     *   - the secretary
     *
     * They never address another department's staff or sub-department heads
     * directly: that hand-off goes through the receiving department head, so the
     * new department owns the decision. They never address a branch either — a
     * branch answers to the director, and the director is reached through the
     * secretary.
     *
     * @return Collection<int, User>
     */
    private function recipientsForDepartmentHead(Unit $unit): Collection
    {
        $department = $unit->department();

        if (! $department) {
            return collect();
        }

        $ownSubDepartmentHeads = $this->activeUsers()
            ->whereIn(
                'unit_id',
                $department->children()->where('type', Unit::TYPE_SUB_DEPARTEMENT)->pluck('id')
            )
            ->whereHas('roles', fn ($q) => $q->where('name', 'kepala_sub_bagian'))
            ->get();

        // Department heads live ON the department node, not under it. Searching
        // only the sub-department children silently returned nobody, which made
        // kabag -> kabag hand-off impossible outside a single department.
        $allDepartmentHeads = $this->activeUsers()
            ->whereHas('unit', fn ($q) => $q->where('type', Unit::TYPE_DEPARTEMENT))
            ->whereHas('roles', fn ($q) => $q->where('name', 'kepala_bagian'))
            ->get();

        return $ownSubDepartmentHeads->merge($allDepartmentHeads);
    }

    /**
     * The secretary, who every escalation path terminates at.
     *
     * @return Collection<int, User>
     */
    private function secretaries(): Collection
    {
        return $this->activeUsers()
            ->whereHas('roles', fn ($q) => $q->where('name', 'sekretaris'))
            ->get();
    }

    /**
     * Users with no unit assigned keep working rather than locking themselves out,
     * but only across the roles that participate in dispositioning.
     *
     * @return Collection<int, User>
     */
    private function fallbackRecipients(User $from): Collection
    {
        if ($from->hasAnyRole(self::GLOBAL_ROUTER_ROLES)) {
            return $this->activeUsers()->get();
        }

        return $this->activeUsers()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', [
                'direktur',
                'sekretaris',
                'kepala_bagian',
                'kepala_cabang',
                'kepala_sub_bagian',
            ]))
            ->get();
    }

    public function canRouteTo(User $from, User $to): bool
    {
        if ($from->id === $to->id) {
            return false;
        }

        return $this->allowedRecipients($from)->contains('id', $to->id);
    }

    /**
     * Human-readable reason for a rejected route, for form error messages.
     */
    public function explainRejection(User $from, User $to): ?string
    {
        if ($this->canRouteTo($from, $to)) {
            return null;
        }

        if ($from->id === $to->id) {
            return 'Tidak dapat mendisposisi ke diri sendiri.';
        }

        $fromUnit = $from->unit?->name ?? 'tanpa unit';
        $toUnit = $to->unit?->name ?? 'tanpa unit';

        if ($from->hasAnyRole(self::GLOBAL_ROUTER_ROLES)) {
            return 'Penerima tidak aktif atau tidak valid.';
        }

        $role = $this->effectiveRole($from);

        // The most common rejection is "why can't I reach the director", so it
        // gets its own message rather than the generic one.
        if ($this->isDirector($to) && ! $from->hasAnyRole(['direktur', 'admin', 'super_admin'])) {
            return "Semua surat yang akan naik ke direktur wajib melalui Kesekretariatan dan Kearsipan. "
                ."Continukan ke sekretaris; [{$fromUnit} → {$toUnit}] tidak diperbolehkan.";
        }

        if ($to->unit?->isBranch() && ! $from->unit?->isBranch()) {
            return "{$toUnit} melapor ke direktur, dan surat ke direktur wajib lewat sekretaris. "
                ."Continukan ke Kesekretariatan dan Kearsipan agar distribusi ditentukan di sana.";
        }

        if ($from->unit?->isBranch() && $to->unit && ! $to->unit->isBranch()) {
            return "Unit/cabang {$fromUnit} berdiri sejajar dengan sub bagian dan tidak berdisposisi langsung ke bagian. "
                ."Continukan ke sekretaris; [{$fromUnit} → {$toUnit}] tidak diperbolehkan.";
        }

        if ($role === 'kepala_bagian') {
            return "Sebagai kepala bagian, Anda hanya dapat mendisposisi ke kepala sub bagian "
                ."dari bagian Anda sendiri, ke kepala bagian lain, atau ke sekretaris. "
                ."[{$fromUnit} → {$toUnit}] tidak diperbolehkan.";
        }

        return "Penerima berada di luar alur yang boleh Anda disposisi. "
            ."[{$fromUnit} → {$toUnit}] tidak diperbolehkan.";
    }

    /**
     * Options for a Filament Select, with the unit each recipient belongs to so
     * the UI can show why someone is on the list.
     *
     * @return array<int|string, string>
     */
    public function recipientOptionsFor(User $from): array
    {
        return $this->allowedRecipients($from)
            ->map(function (User $to) use ($from) {
                $unit = $to->unit?->name;

                return $unit
                    ? "{$to->name} — {$unit}"
                    : $to->name;
            })
            ->sort()
            ->all();
    }

    /**
     * The role that drives routing. A user may hold several; the most senior one
     * wins, since a staff member who is also a section head routes as a section
     * head. `direktur` and `sekretaris` lead the list because both outrank every
     * internal role.
     */
    private function effectiveRole(User $user): string
    {
        $names = $user->roles->pluck('name');

        foreach (['direktur', 'sekretaris', 'kepala_bagian', 'kepala_cabang', 'kepala_sub_bagian', 'staff'] as $role) {
            if ($names->contains($role)) {
                return $role;
            }
        }

        return $names->first() ?? 'staff';
    }

    private function isDirector(User $user): bool
    {
        return $user->hasAnyRole('direktur');
    }

    private function activeUsers()
    {
        return User::query()
            ->whereNull('deleted_at')
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'inactive'))
            ->with(['unit', 'roles']);
    }
}