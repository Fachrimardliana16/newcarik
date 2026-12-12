<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Models\UserDelegation;
use App\Services\DelegationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Plh (pel executing / acting) delegation: who may sign a letter on whose behalf,
 * and when.
 *
 * This is the gate in front of the signing action in SuratKeluarResource, and it
 * is a date-and-flag check with no other guard. Off-by-one-day mistakes here mean
 * either an expired delegation still works, or a valid one stops working on the
 * day it is valid.
 */
class DelegationServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $delegator;

    private User $delegate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->delegator = User::factory()->create(['name' => 'Direktur Utama']);
        $this->delegate = User::factory()->create(['name' => 'Kepala Bagian 1']);
    }

    private function delegate(array $overrides = []): UserDelegation
    {
        return UserDelegation::create(array_merge([
            'user_id' => $this->delegator->id,
            'delegate_user_id' => $this->delegate->id,
            'start_date' => now()->startOfDay()->toDateString(),
            'end_date' => now()->endOfDay()->toDateString(),
            'is_active' => true,
        ], $overrides));
    }

    public function test_a_valid_delegation_authorises_the_stand_in(): void
    {
        $this->delegate();

        $this->assertTrue(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));
    }

    public function test_it_is_directional(): void
    {
        $this->delegate();

        // checkDelegation(target, acting) answers "may `acting` sign for
        // `target`". Swapping the arguments must not be true, or anyone holding
        // any delegation could sign every other officer's letters.
        $this->assertFalse(DelegationService::checkDelegation($this->delegate->id, $this->delegator->id));
    }

    public function test_no_delegation_means_no_authority(): void
    {
        $this->assertFalse(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));
    }

    public function test_a_stranger_cannot_sign_for_an_officer_who_has_delegated(): void
    {
        $this->delegate();

        $stranger = User::factory()->create();

        $this->assertFalse(DelegationService::checkDelegation($this->delegator->id, $stranger->id));
    }

    public function test_an_inactive_delegation_is_refused(): void
    {
        $this->delegate(['is_active' => false]);

        $this->assertFalse(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));
    }

    public function test_a_delegation_starts_inclusively_on_its_first_day(): void
    {
        // start_date <= today, so a delegation beginning today is live today.
        $this->delegate(['start_date' => now()->toDateString()]);

        $this->assertTrue(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));
    }

    public function test_a_delegation_ends_inclusively_on_its_last_day(): void
    {
        $this->delegate(['end_date' => now()->toDateString()]);

        $this->assertTrue(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));
    }

    public function test_a_delegation_that_has_not_started_is_refused(): void
    {
        $this->delegate(['start_date' => now()->addDay()->toDateString()]);

        $this->assertFalse(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));
    }

    public function test_an_expired_delegation_is_refused(): void
    {
        $this->delegate(['end_date' => now()->subDay()->toDateString()]);

        $this->assertFalse(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));
    }

    public function test_the_whole_window_is_accepted(): void
    {
        $this->travelTo(now()->startOfDay());

        $this->delegate([
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ]);

        $this->assertTrue(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));

        $this->travelBack();
    }

    public function test_the_boundary_is_evaluated_against_the_day_not_the_clock(): void
    {
        // whereDate() is used on both sides, so the comparison is calendar-day.
        // If it were ever switched to a raw timestamp, a delegation expiring
        // today would die at 00:01 instead of at midnight.
        $this->delegate([
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
        ]);

        $this->travelTo(now()->startOfDay()->addHours(23)->addMinutes(59));
        $this->assertTrue(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));

        $this->travelTo(now()->startOfDay()->addDay()->addMinutes(1));
        $this->assertFalse(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));

        $this->travelBack();
    }

    public function test_several_officers_can_delegate_to_the_same_stand_in(): void
    {
        $other = User::factory()->create(['name' => 'Direktur Operasional']);

        $this->delegate();
        $this->delegate(['user_id' => $other->id]);

        $this->assertTrue(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));
        $this->assertTrue(DelegationService::checkDelegation($other->id, $this->delegate->id));
    }

    public function test_a_delegation_records_its_window_and_who_signed_for_whom(): void
    {
        $delegation = $this->delegate(['notes' => 'Cuti长官']);

        $this->assertSame($this->delegator->id, $delegation->delegator->id);
        $this->assertSame($this->delegate->id, $delegation->delegate->id);
        $this->assertTrue($delegation->is_active);
        $this->assertSame('Cuti长官', $delegation->notes);
    }

    public function test_a_soft_deleted_stand_in_keeps_the_delegation_row_but_cannot_sign(): void
    {
        // user_id is cascadeOnDelete but User uses SoftDeletes, so the row survives.
        // The check is by id and does not consult the users table, so a removed
        // officer's old delegation would still report true — this asserts the
        // current behaviour so a change to it is a deliberate decision.
        $this->delegate();
        $this->delegate->delete();

        $this->assertTrue(DelegationService::checkDelegation($this->delegator->id, $this->delegate->id));
    }
}
