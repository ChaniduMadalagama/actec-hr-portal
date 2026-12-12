<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workshop;
use App\Models\WorkshopAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkshopAllocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_reopen_allocations_with_dates_status_and_allocator(): void
    {
        $this->travelTo(now('Asia/Colombo')->setDate(2026, 12, 12)->setTime(12, 0));
        $admin = User::factory()->create(['username' => 'dispatch', 'role' => 'admin']);
        $tech = User::factory()->create(['username' => 'workshop-tech', 'role' => 'technician']);
        $workshop = Workshop::create(['name' => 'Colombo', 'address' => 'Colombo']);
        $history = "/api/v1/admin/workshops/{$workshop->id}/allocations";
        $this->actingAs($admin)->getJson($history)->assertExactJson([]);
        WorkshopAllocation::create([
            'workshop_id' => $workshop->id, 'user_id' => $tech->id, 'start_date' => '2026-12-10',
        ]);
        foreach (['2026-12-12', '2026-12-14'] as $start) {
            $this->postJson('/api/v1/admin/workshops/allocate', [
                'workshop_id' => $workshop->id,
                'user_id' => $tech->id,
                'start_date' => $start,
                'end_date' => '2026-12-15',
                'confirm_conflicts' => true,
            ])->assertCreated();
        }

        $this->getJson($history)->assertOk()
            ->assertJsonCount(3)
            ->assertJsonPath('0.technician', $tech->name)
            ->assertJsonPath('0.allocatedBy', $admin->name)
            ->assertJsonPath('0.startDate', '2026-12-14')
            ->assertJsonPath('0.endDate', '2026-12-15')
            ->assertJsonPath('0.status', 'Upcoming')
            ->assertJsonPath('1.status', 'Active')
            ->assertJsonPath('2.status', 'Past')
            ->assertJsonPath('2.endDate', '2026-12-10')
            ->assertJsonPath('2.allocatedBy', null);
    }

    public function test_admin_can_correct_dates_and_cancel_while_retaining_the_record(): void
    {
        $admin = User::factory()->create(['username' => 'allocation-admin', 'role' => 'admin']);
        $tech = User::factory()->create(['username' => 'allocated-tech', 'role' => 'technician']);
        $workshop = Workshop::create(['name' => 'Colombo', 'address' => 'Colombo']);
        $other = Workshop::create(['name' => 'Kandy', 'address' => 'Kandy']);
        $record = $workshop->allocations()->create([
            'user_id' => $tech->id, 'start_date' => '2026-12-12', 'allocated_by' => $admin->id,
        ]);
        $url = "/api/v1/admin/workshops/{$workshop->id}/allocations";
        $dates = ['start_date' => '2026-12-13', 'end_date' => '2026-12-15'];
        $this->actingAs($admin)->patchJson("/api/v1/admin/workshops/{$other->id}/allocations/{$record->id}", $dates)->assertNotFound();
        $this->patchJson("$url/{$record->id}", $dates)->assertNoContent();
        $this->getJson($url)->assertJsonPath('0.endDate', '2026-12-15');
        $this->postJson("$url/{$record->id}/cancel")->assertNoContent();
        $this->postJson("$url/{$record->id}/cancel")->assertNoContent();
        $this->getJson($url)->assertJsonPath('0.status', 'Cancelled')
            ->assertJsonPath('0.allocatedBy', $admin->name);
        $this->patchJson("$url/{$record->id}", $dates)->assertConflict();
        $this->deleteJson("/api/v1/admin/workshops/{$workshop->id}")->assertConflict();
        $this->assertDatabaseHas('workshop_allocations', ['id' => $record->id]);
    }

    public function test_dispatcher_must_confirm_conflicts_and_cannot_duplicate_an_allocation(): void
    {
        $admin = User::factory()->create(['username' => 'staffing-admin', 'role' => 'admin']);
        $tech = User::factory()->create(['username' => 'staffing-tech', 'role' => 'technician']);
        $workshop = Workshop::create(['name' => 'Colombo', 'address' => 'Colombo']);
        $other = Workshop::create(['name' => 'Kandy', 'address' => 'Kandy']);
        \App\Models\LeaveRequest::create([
            'user_id' => $tech->id, 'status' => 'approved', 'leave_type' => 'annual',
            'start_date' => '2026-12-12', 'end_date' => '2026-12-12', 'reason' => '',
        ]);
        $allocation = [
            'workshop_id' => $workshop->id, 'user_id' => $tech->id, 'start_date' => '2026-12-12',
        ];
        $url = '/api/v1/admin/workshops/allocate';
        $this->actingAs($admin)->postJson($url, $allocation)->assertConflict()->assertJsonCount(1, 'staffingConflicts');
        $this->postJson($url, $allocation + ['confirm_conflicts' => true])->assertCreated();
        $this->postJson($url, $allocation + ['confirm_conflicts' => true])->assertUnprocessable();
        $this->postJson($url, array_replace($allocation, ['workshop_id' => $other->id]))
            ->assertConflict()->assertJsonCount(2, 'staffingConflicts');

        $job = [
            'clientName' => 'Test client', 'clientPhone' => '0115551200', 'serviceAddress' => 'Colombo',
            'issueDescription' => 'Repair', 'scheduledAt' => '2026-12-12T02:00',
            'assignedTo' => $tech->id, 'latitude' => 6.9271, 'longitude' => 79.8612,
        ];
        $this->postJson('/api/v1/admin/jobs', $job)->assertConflict()->assertJsonCount(2, 'staffingConflicts');
        $created = $this->postJson('/api/v1/admin/jobs', $job + ['confirm_conflicts' => true])
            ->assertCreated()->assertJsonPath('scheduledAt', '2026-12-11T20:30:00+00:00')->json('id');
        $this->getJson('/api/v1/admin/jobs?date=2026-12-12')->assertJsonPath('0.id', $created);
        $this->getJson('/api/v1/admin/jobs?date=2026-12-11')->assertExactJson([]);
    }
}
