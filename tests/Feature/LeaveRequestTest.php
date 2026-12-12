<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_can_submit_leave_and_admin_can_review_it(): void
    {
        $technician = User::factory()->create(['role' => 'technician', 'username' => 'leave-tech']);
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'leave-admin']);
        $start = today()->addDay()->toDateString();

        foreach (['annual', 'casual', 'medical'] as $type) {
            $response = $this->actingAs($technician)->postJson('/api/v1/tech/leaves', [
                'leave_type' => $type,
                'start_date' => $start,
                'end_date' => $start,
            ])->assertCreated()->assertJsonPath('leave.leave_type', $type);

            $id = $response->json('leave.id');
            $this->postJson("/api/v1/admin/leaves/{$id}/status", ['status' => 'approved'])
                ->assertForbidden();

            $this->actingAs($admin)->postJson("/api/v1/admin/leaves/{$id}/status", [
                'status' => $type === 'medical' ? 'rejected' : 'approved',
                'admin_notes' => 'Reviewed',
            ])->assertOk()->assertJsonPath('leave.reviewed_by', $admin->id);
        }

        $this->actingAs($admin)->getJson('/api/v1/admin/leaves')
            ->assertOk()->assertJsonCount(3, 'leaves')
            ->assertJsonPath('leaves.0.user.name', $technician->name);

        $this->actingAs($technician)->getJson('/api/v1/tech/leaves')
            ->assertOk()->assertJsonCount(3, 'leaves')
            ->assertJsonFragment(['leave_type' => 'medical', 'status' => 'rejected'])
            ->assertJsonFragment(['leave_type' => 'annual', 'status' => 'approved']);
    }
}
