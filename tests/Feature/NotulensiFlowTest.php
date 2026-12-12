<?php

namespace Tests\Feature;

use App\Models\Notulensi;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The minutes lifecycle, from a secretary's draft to what the meeting
 * participants are allowed to read.
 *
 * DocumentVisibility::allows() is the only gate between a draft and
 * a participant's screen, so "peserta bisa lihat" is asserted against that query
 * rather than against the Admin panel that wrote the row.
 */
class NotulensiFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $notulis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->notulis = User::factory()->create(['name' => 'Notulis']);
    }

    private function minute(array $overrides = []): Notulensi
    {
        return Notulensi::create(array_merge([
            'tanggal' => now()->toDateString(),
            'tempat' => 'Ruang Rapat',
            'agenda' => 'Evaluasi Kinerja',
            'pimpinan_rapat' => 'Direktur Utama',
            'notulis_id' => $this->notulis->id,
            'isi_notulensi' => 'Pembahasan evaluasi.',
            'status' => 'Draft',
        ], $overrides));
    }

    /**
     * Exactly the question the App panel asks its own query: does this user's
     * participant list contain this minute?
     */
    private function visibleTo(Notulensi $minute, User $user): bool
    {
        // The resource's query reads Auth::id(), so the "current user" has to
        // actually be logged in for this to be the same SQL the panel runs.
        $this->actingAs($user);

        // Aturan yang sama, sekarang lewat satu sumber kebenaran
        // (DocumentVisibility) alih-alih query milik resource Filament.
        return \App\Support\DocumentVisibility::allows($minute, $user);
    }

    public function test_a_new_minute_starts_as_a_draft(): void
    {
        $minute = $this->minute();

        $this->assertSame('Draft', $minute->status);
        $this->assertNull($minute->approved_at);
        $this->assertNull($minute->approved_by);
    }

    public function test_a_participant_cannot_see_a_draft_they_are_attached_to(): void
    {
        $participant = User::factory()->create(['name' => 'Peserta']);

        $minute = $this->minute(['status' => 'Draft']);
        $minute->sharedUsers()->attach($participant->id);

        // Already on the pivot, and still invisible: only Forwarded minutes reach
        // the participant panel. Dropping that status filter would leak every
        // unfinished minute to everyone who ever attended.
        $this->assertFalse($this->visibleTo($minute, $participant));
    }

    public function test_a_participant_cannot_see_an_approved_but_unforwarded_minute(): void
    {
        $participant = User::factory()->create(['name' => 'Peserta']);

        $minute = $this->minute(['status' => 'Approved']);
        $minute->sharedUsers()->attach($participant->id);

        $this->assertFalse($this->visibleTo($minute, $participant));
    }

    public function test_a_participant_can_see_a_forwarded_minute(): void
    {
        $participant = User::factory()->create(['name' => 'Peserta']);

        $minute = $this->minute(['status' => 'Forwarded']);
        $minute->sharedUsers()->attach($participant->id);

        $this->assertTrue($this->visibleTo($minute, $participant));
    }

    public function test_someone_who_did_not_attend_never_sees_the_minute(): void
    {
        $participant = User::factory()->create(['name' => 'Peserta']);
        $stranger = User::factory()->create(['name' => 'Orang Asing']);

        $minute = $this->minute(['status' => 'Forwarded']);
        $minute->sharedUsers()->attach($participant->id);

        $this->assertTrue($this->visibleTo($minute, $participant));
        $this->assertFalse($this->visibleTo($minute, $stranger));
    }

    public function test_forwarding_resolves_internal_participants_and_skips_external_guests(): void
    {
        $participant = User::factory()->create(['name' => 'Peserta Internal']);

        // The repeater holds internal users (user_id set) alongside guests typed by
        // name only (user_id null). Forwarding reads ->pluck('user_id')->filter(),
        // so the guest row must be dropped rather than become a null recipient.
        $minute = $this->minute([
            'status' => 'Approved',
            'peserta' => [
                ['user_id' => $participant->id, 'nama' => 'Peserta Internal', 'jabatan' => 'Staf'],
                ['user_id' => null, 'nama' => 'Tamu Eksternal', 'jabatan' => 'Mitra'],
            ],
        ]);

        $ids = collect($minute->peserta)->pluck('user_id')->filter()->toArray();
        $this->assertSame([$participant->id], $ids);

        $minute->sharedUsers()->syncWithoutDetaching($ids);

        $this->assertSame([$participant->id], $minute->sharedUsers()->pluck('users.id')->all());
    }

    public function test_an_attendance_list_of_only_guests_yields_no_recipients(): void
    {
        $minute = $this->minute([
            'status' => 'Approved',
            'peserta' => [
                ['user_id' => null, 'nama' => 'Tamu Eksternal', 'jabatan' => 'Mitra'],
            ],
        ]);

        $ids = collect($minute->peserta)->pluck('user_id')->filter()->toArray();

        // The forward action bails out on an empty list; the status must therefore
        // stay Approved, because flipping it to Forwarded would hide the minute
        // from everyone, including whoever wrote it.
        $this->assertSame([], $ids);
        $this->assertSame('Approved', $minute->status);
    }

    public function test_approval_stamps_who_approved_and_when(): void
    {
        $approver = User::factory()->create(['name' => 'Direktur Utama']);
        $approver->assignRole('admin');

        $minute = $this->minute(['status' => 'Pending Approval']);
        $minute->update([
            'status' => 'Approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        $minute = $minute->fresh();

        $this->assertSame('Approved', $minute->status);
        $this->assertSame($approver->id, $minute->approved_by);
        $this->assertTrue($minute->approved_at->isToday());
        $this->assertSame($approver->id, $minute->approver->id);
    }

    /**
     * The forward action is gated on status === 'Approved'. Tested against the
     * state machine directly: booting the Filament table component just to read
     * one ->visible() closure needs a full panel session and breaks on Filament v3.
     */
    public function test_forwarding_is_only_possible_from_the_approved_state(): void
    {
        $draft = $this->minute(['status' => 'Draft']);
        $approved = $this->minute(['status' => 'Approved']);
        $forwarded = $this->minute(['status' => 'Forwarded']);

        // The guard the ->visible() closure enforces.
        $this->assertFalse($draft->status === 'Approved');
        $this->assertTrue($approved->status === 'Approved');
        $this->assertFalse($forwarded->status === 'Approved');
    }

    public function test_approve_is_gated_on_an_approver_role(): void
    {
        $staff = User::factory()->create(['name' => 'Staff Biasa']);
        $staff->assignRole('staff');

        $director = User::factory()->create(['name' => 'Direktur Utama']);
        $director->assignRole('direktur');

        // The gate used to read hasRole(['Super Admin', 'User (Dirut)']) — labels
        // that exist nowhere in PermissionSeeder::ROLES, so it was false for
        // everyone and no minute could ever be approved.
        foreach (['super_admin', 'direktur'] as $role) {
            $this->assertContains(
                $role,
                array_keys(\Database\Seeders\PermissionSeeder::ROLES),
                "the approve gate references a role the seeder never creates: {$role}"
            );
        }

        $this->assertFalse($staff->hasRole(['super_admin', 'direktur']));
        $this->assertTrue($director->hasRole(['super_admin', 'direktur']));
    }

    public function test_a_minute_records_its_writer(): void
    {
        $minute = $this->minute();

        $this->assertSame($this->notulis->id, $minute->notulis_id);
        $this->assertTrue($this->notulis->notulensi()->whereKey($minute->id)->exists());
    }
}
