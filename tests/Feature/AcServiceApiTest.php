<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Job;
use App\Models\TimeLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class AcServiceApiTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Create the admin user for tests
        $this->adminUser = User::create([
            'name' => 'System Admin',
            'email' => 'admin@actec.com',
            'username' => 'admin',
            'password' => bcrypt('AdminPassword123'),
            'role' => 'admin',
            'current_status' => 'off_duty',
        ]);
    }

    /**
     * Test admin registers technician and returns credentials.
     */
    public function test_admin_can_register_technician_and_view_credentials(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/v1/admin/users/register', [
                'name' => 'John Tech',
                'email' => 'john@actec.com',
                'username' => 'john_tech',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'username',
                'password',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'username',
                    'role',
                    'currentStatus',
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'username' => 'john_tech',
            'role' => 'technician',
            'current_status' => 'off_duty',
        ]);
    }

    /**
     * Test login and logout flow.
     */
    public function test_technician_can_login_and_logout(): void
    {
        $tech = User::create([
            'name' => 'John Tech',
            'email' => 'john@actec.com',
            'username' => 'john_tech',
            'password' => bcrypt('SecretTechPass123'),
            'role' => 'technician',
            'current_status' => 'off_duty',
        ]);

        // Login with correct credentials
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'username' => 'john_tech',
            'password' => 'SecretTechPass123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'username', 'role']
            ]);

        $token = $loginResponse->json('token');

        // Logout using token
        $logoutResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson(['message' => 'Logged out successfully.']);
    }

    /**
     * Test admin lists technicians.
     */
    public function test_admin_can_list_technicians(): void
    {
        User::create([
            'name' => 'Tech One',
            'email' => 'tech1@actec.com',
            'username' => 'tech1',
            'password' => bcrypt('pass'),
            'role' => 'technician',
            'current_status' => 'on_duty',
        ]);

        $response = $this->actingAs($this->adminUser)
            ->getJson('/api/v1/admin/users/technicians');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    /**
     * Test admin creates and lists jobs.
     */
    public function test_admin_can_create_and_filter_jobs(): void
    {
        $tech = User::create([
            'name' => 'Tech One',
            'email' => 'tech1@actec.com',
            'username' => 'tech1',
            'password' => bcrypt('pass'),
            'role' => 'technician',
            'current_status' => 'off_duty',
        ]);

        // Create job
        $createResponse = $this->actingAs($this->adminUser)
            ->postJson('/api/v1/admin/jobs', [
                'clientName' => 'Alice Client',
                'clientPhone' => '123-456-7890',
                'serviceAddress' => '123 AC Street, Cool City',
                'latitude' => 40.7128,
                'longitude' => -74.0060,
                'issueDescription' => 'AC unit is blowing hot air.',
                'assignedTo' => $tech->id,
                'scheduledAt' => now()->addDay()->toIso8601String(),
            ]);

        $createResponse->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'clientName',
                'latitude',
                'longitude',
                'status',
            ]);

        // List jobs with filter
        $listResponse = $this->actingAs($this->adminUser)
            ->getJson('/api/v1/admin/jobs?status=pending&technicianId=' . $tech->id);

        $listResponse->assertStatus(200)
            ->assertJsonCount(1);
    }

    /**
     * Test technician job state machine and checks.
     */
    public function test_technician_job_lifecycle_and_checks(): void
    {
        $tech = User::create([
            'name' => 'Tech One',
            'email' => 'tech1@actec.com',
            'username' => 'tech1',
            'password' => bcrypt('pass'),
            'role' => 'technician',
            'current_status' => 'off_duty',
        ]);

        $job = Job::create([
            'client_name' => 'Alice Client',
            'client_phone' => '123-456-7890',
            'service_address' => '123 AC Street, Cool City',
            'latitude' => 40.7128,
            'longitude' => -74.0060,
            'issue_description' => 'AC issue',
            'assigned_to' => $tech->id,
            'status' => 'pending',
            'scheduled_at' => now()->addHours(2),
        ]);

        // 1. Get assigned jobs
        $response = $this->actingAs($tech)
            ->getJson('/api/v1/tech/jobs/assigned');
        $response->assertStatus(200)->assertJsonCount(1);

        $this->postJson("/api/v1/tech/jobs/{$job->id}/accept")->assertOk()
            ->assertJsonPath('status', 'pending');
        $this->assertDatabaseHas('jobs', ['id' => $job->id, 'accepted_by' => $tech->id]);

        // 2. Start the route and record the technician's starting location.
        $response = $this->actingAs($tech)
            ->postJson("/api/v1/tech/jobs/{$job->id}/start-route", [
                'latitude' => 40.7128,
                'longitude' => -74.0060,
            ]);
        $response->assertStatus(200)->assertJsonPath('status', 'in-route');

        $tech->refresh();
        $this->assertEquals('on_duty', $tech->current_status);
        $this->assertEquals(40.7128, (float) $tech->last_lat);
        $this->assertEquals(-74.0060, (float) $tech->last_lng);
        $this->assertNotNull($tech->last_location_updated_at);
        $this->postJson('/api/v1/tech/location', [])->assertOk()
            ->assertJsonPath('currentStatus', 'on_duty');
        $this->assertNotNull($tech->fresh()->last_seen_at);
        $this->actingAs($this->adminUser)->getJson('/api/v1/admin/jobs?status=active')
            ->assertOk()->assertJsonPath('0.id', $job->id);

        // 3. Check-in from far away (Failed location check)
        // Coordinates 41.7128, -74.0060 is > 100km away
        $response = $this->actingAs($tech)
            ->postJson("/api/v1/tech/jobs/{$job->id}/check-in", [
                'hardware_timestamp' => now()->toIso8601String(),
                'latitude' => 41.7128,
                'longitude' => -74.0060,
            ]);
        $response->assertStatus(400);
        $this->assertStringContainsString('Location Validation Failed: You must be on-site to check in.', $response->json('message'));

        // 4. Check-in close-by with normal clock (Success)
        // Coordinates 40.7130, -74.0062 is ~220m away from 40.7128, -74.0060
        $response = $this->actingAs($tech)
            ->postJson("/api/v1/tech/jobs/{$job->id}/check-in", [
                'hardware_timestamp' => now()->toIso8601String(),
                'latitude' => 40.7130,
                'longitude' => -74.0062,
            ]);
        $response->assertStatus(200);
        $this->assertDatabaseHas('time_logs', [
            'job_id' => $job->id,
            'technician_id' => $tech->id,
            'device_tamper_flag' => false,
        ]);
        $this->assertEquals('in-progress', $job->fresh()->status);

        // 5. Concurrency rule check: Create another job and try to check in
        $job2 = Job::create([
            'client_name' => 'Bob Client',
            'client_phone' => '123-456-7890',
            'service_address' => '456 Heat Street',
            'latitude' => 40.7128,
            'longitude' => -74.0060,
            'issue_description' => 'Heater issue',
            'assigned_to' => $tech->id,
            'status' => 'pending',
            'scheduled_at' => now()->addHours(4),
        ]);

        $response = $this->actingAs($tech)
            ->postJson("/api/v1/tech/jobs/{$job2->id}/check-in", [
                'hardware_timestamp' => now()->toIso8601String(),
                'latitude' => 40.7128,
                'longitude' => -74.0060,
            ]);
        $response->assertStatus(400)
            ->assertJsonFragment(['message' => 'Concurrency Error: You are already checked into another job. Please check out first.']);

        // 6. Check-out far away (Failed location check)
        $response = $this->actingAs($tech)
            ->postJson("/api/v1/tech/jobs/{$job->id}/check-out", [
                'hardware_timestamp' => now()->toIso8601String(),
                'latitude' => 41.7128,
                'longitude' => -74.0060,
            ]);
        $response->assertStatus(400);

        // 7. Check-out close-by (Success)
        // Let's travel forward in time by 2 hours for billable calculations
        Carbon::setTestNow(now()->addHours(2));

        $response = $this->actingAs($tech)
            ->postJson("/api/v1/tech/jobs/{$job->id}/check-out", [
                'hardware_timestamp' => now()->toIso8601String(), // matched clock
                'latitude' => 40.7129,
                'longitude' => -74.0061,
            ]);
        $response->assertStatus(200);

        $this->assertDatabaseHas('time_logs', [
            'job_id' => $job->id,
            'total_hours' => 2.00,
        ]);
        $this->assertEquals('completed', $job->fresh()->status);
        $this->assertEquals('off_duty', $tech->fresh()->current_status);

        Carbon::setTestNow(); // reset time
    }

    public function test_checkout_excludes_time_paused_overnight(): void
    {
        $technician = User::factory()->create(['role' => 'technician', 'username' => 'overnight-tech']);
        $job = Job::create([
            'client_name' => 'Overnight client',
            'client_phone' => '0115551200',
            'service_address' => 'Workshop',
            'latitude' => 6.9271,
            'longitude' => 79.8612,
            'issue_description' => 'Repair',
            'status' => 'pending',
            'assigned_to' => $technician->id,
            'scheduled_at' => now(),
        ]);

        $url = "/api/v1/tech/jobs/{$job->id}";
        $coordinates = ['latitude' => 6.9271, 'longitude' => 79.8612];
        $this->travelTo(Carbon::parse('2026-12-14 16:00:00'));
        $this->actingAs($technician)->postJson("$url/check-in", $coordinates + [
            'hardware_timestamp' => now()->toIso8601String(),
        ])->assertOk();

        $this->travel(2)->hours();
        $this->postJson("$url/pause", $coordinates)->assertOk();

        $this->travel(15)->hours();
        $this->postJson("$url/resume", $coordinates)->assertOk();
        $this->postJson("$url/resume", $coordinates)->assertOk();
        $this->assertDatabaseCount('job_sessions', 2);

        $this->travel(3)->hours();
        $this->postJson("$url/check-out", $coordinates + [
            'hardware_timestamp' => now()->toIso8601String(),
        ])->assertOk();

        $this->assertDatabaseHas('time_logs', [
            'job_id' => $job->id,
            'total_hours' => 5,
            'ot_hours' => 0,
        ]);
        $log = \App\Models\TimeLog::where('job_id', $job->id)->firstOrFail();
        $this->actingAs($this->adminUser)
            ->postJson("/api/v1/admin/logs/time-tracking/{$log->id}/override", ['ot_hours' => 1.25])
            ->assertOk()->assertJsonPath('timeLog.otHours', 1.25)
            ->assertJsonPath('timeLog.isManualOverride', true);
        $this->postJson("/api/v1/admin/logs/time-tracking/{$log->id}/override", ['ot_hours' => 0])
            ->assertOk()->assertJsonPath('timeLog.otHours', 0);
        $this->travelBack();
    }

    public function test_admin_can_close_a_missed_checkout_and_correct_check_in_with_an_audit_record(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21T13:00:00+05:30')->utc());
        $tech = User::factory()->create(['role' => 'technician', 'username' => 'missed-checkout-tech']);
        $job = Job::create([
            'client_name' => 'Time correction', 'client_phone' => '0115551200',
            'service_address' => 'Workshop', 'latitude' => 6.9271, 'longitude' => 79.8612,
            'issue_description' => 'Repair', 'status' => 'in-progress', 'assigned_to' => $tech->id,
            'scheduled_at' => now(),
        ]);
        $log = $job->timeLogs()->create(['technician_id' => $tech->id, 'check_in_time' => now()->subHours(3)]);
        $job->sessions()->create(['start_time' => $log->check_in_time]);
        $url = "/api/v1/admin/logs/time-tracking/{$log->id}/close-missed-checkout";
        $data = ['check_in' => '2026-12-21T09:00', 'check_out' => '2026-12-21T12:00', 'reason' => 'Confirmed attendance with supervisor'];
        $this->actingAs($tech)->postJson($url, $data)->assertForbidden();
        $this->actingAs($this->adminUser)
            ->postJson($url, array_replace($data, ['check_out' => '2026-12-21T14:00']))->assertUnprocessable();
        $this->postJson($url, $data)->assertOk()
            ->assertJsonPath('timeLog.totalHours', 3)
            ->assertJsonPath('timeLog.checkOutLat', null);
        $this->assertEquals('completed', $job->fresh()->status);
        $this->assertDatabaseHas('time_log_changes', [
            'time_log_id' => $log->id, 'changed_by' => $this->adminUser->id, 'action' => 'close_checkout',
        ]);
        $this->postJson($url, $data)->assertConflict();
    }

    public function test_dispatch_board_details_show_acceptance_and_dispatch_change_history(): void
    {
        $tech = User::factory()->create(['role' => 'technician', 'username' => 'board-technician']);
        $job = Job::create([
            'client_name' => 'Board client', 'client_phone' => '0115551200',
            'service_address' => 'Colombo', 'latitude' => 6.9271, 'longitude' => 79.8612,
            'issue_description' => 'Repair', 'status' => 'pending', 'scheduled_at' => now(),
        ]);
        $adminPath = "/api/v1/admin/jobs/{$job->id}/dispatch";
        $this->actingAs($tech)->getJson($adminPath)->assertForbidden();
        $this->actingAs($this->adminUser)->patchJson($adminPath, [
            'action' => 'update', 'reason' => 'Assigned to available technician',
            'scheduledAt' => '2026-12-15T09:30', 'assignedTo' => $tech->id,
        ])->assertOk();
        $this->actingAs($tech)->postJson("/api/v1/tech/jobs/{$job->id}/accept")->assertOk();
        $this->actingAs($this->adminUser)->getJson('/api/v1/admin/jobs')
            ->assertOk()->assertJsonPath('0.acceptedBy', $tech->name);
        $this->getJson($adminPath)->assertOk()
            ->assertJsonPath('job.acceptedBy', $tech->name)
            ->assertJsonPath('job.technician.name', $tech->name)
            ->assertJsonPath('changes.0.actor', $this->adminUser->name)
            ->assertJsonPath('changes.0.reason', 'Assigned to available technician');
    }

    public function test_dispatcher_can_assign_reschedule_and_cancel_pending_jobs_with_history(): void
    {
        $tech = User::factory()->create(['role' => 'technician', 'username' => 'dispatch-correction-tech']);
        $job = Job::create([
            'client_name' => 'Dispatch client', 'client_phone' => '0115551200',
            'service_address' => 'Workshop', 'latitude' => 6.9271, 'longitude' => 79.8612,
            'issue_description' => 'Repair', 'status' => 'pending', 'scheduled_at' => now(),
        ]);
        $url = "/api/v1/admin/jobs/{$job->id}/dispatch";
        $this->actingAs($this->adminUser)->patchJson($url, [
            'action' => 'update', 'reason' => 'Client asked for tomorrow',
            'scheduledAt' => '2026-12-15T09:30', 'assignedTo' => $tech->id,
        ])->assertOk()->assertJsonPath('assignedTo', $tech->id)
            ->assertJsonPath('scheduledAt', '2026-12-15T04:00:00+00:00');
        $this->patchJson($url, ['action' => 'cancel', 'reason' => 'Client cancelled'])
            ->assertOk()->assertJsonPath('status', 'cancelled');
        $this->patchJson($url, ['action' => 'cancel', 'reason' => 'Repeat'])->assertConflict();
        $this->assertDatabaseCount('dispatch_changes', 2);
        $this->assertDatabaseHas('dispatch_changes', [
            'job_id' => $job->id, 'changed_by' => $this->adminUser->id, 'reason' => 'Client cancelled',
        ]);
        $this->actingAs($tech)->postJson("/api/v1/tech/jobs/{$job->id}/check-in", [
            'latitude' => 6.9271, 'longitude' => 79.8612, 'hardware_timestamp' => now()->toIso8601String(),
        ])->assertConflict();
    }

    public function test_poya_and_weekend_work_respects_the_weekly_cap_without_losing_hours(): void
    {
        $technician = User::factory()->create(['role' => 'technician', 'username' => 'poya-tech']);
        $this->travelTo(Carbon::parse('2027-12-12 23:00', 'Asia/Colombo')->utc());
        $job = Job::create([
            'client_name' => 'Weekend client',
            'client_phone' => '0115551200',
            'service_address' => 'Workshop',
            'latitude' => 6.9271,
            'longitude' => 79.8612,
            'issue_description' => 'Repair',
            'status' => 'pending',
            'assigned_to' => $technician->id,
            'scheduled_at' => now(),
        ]);

        $url = "/api/v1/tech/jobs/{$job->id}";
        $coordinates = ['latitude' => 6.9271, 'longitude' => 79.8612];
        $this->actingAs($technician)->postJson("$url/check-in", $coordinates + [
            'hardware_timestamp' => now()->toIso8601String(),
        ])->assertOk();
        // An existing completed log already consumed the old week's allowance.
        TimeLog::create([
            'job_id' => $job->id,
            'technician_id' => $technician->id,
            'check_in_time' => now()->subDays(3),
            'check_out_time' => now()->subDay(),
            'total_hours' => 40,
            'regular_hours' => 0,
            'ot_hours' => 40,
        ]);

        $this->travel(3)->hours();
        $logId = $this->postJson("$url/check-out", $coordinates + [
            'hardware_timestamp' => now()->toIso8601String(),
        ])->assertOk()
            ->assertJsonPath('timeLog.totalHours', 3)
            ->assertJsonPath('timeLog.regularHours', 0)
            ->assertJsonPath('timeLog.eligibleOtHours', 3)
            ->assertJsonPath('timeLog.otHours', 2)
            ->assertJsonPath('timeLog.cappedOtHours', 1)
            ->assertJsonPath('timeLog.poyaHours', 2)
            ->json('timeLog.id');

        $summaryUrl = '/api/v1/tech/logs/overtime-summary';
        $this->getJson($summaryUrl)->assertOk()
            ->assertJsonPath('weekStart', '2027-12-13')
            ->assertJsonPath('capHours', 40)
            ->assertJsonPath('creditedHours', 2)
            ->assertJsonPath('remainingHours', 38);

        $overrideUrl = "/api/v1/admin/logs/time-tracking/{$logId}/override";
        $this->actingAs($this->adminUser)->postJson($overrideUrl, ['ot_hours' => 3])
            ->assertUnprocessable()->assertJsonValidationErrors('ot_hours');
        $this->postJson($overrideUrl, ['ot_hours' => 0])->assertOk()
            ->assertJsonPath('timeLog.totalHours', 3)
            ->assertJsonPath('timeLog.otHours', 0)
            ->assertJsonPath('timeLog.isManualOverride', true);
        $this->actingAs($technician)->getJson($summaryUrl)->assertOk()
            ->assertJsonPath('remainingHours', 40);
    }

    public function test_team_leader_can_check_members_in_and_out_of_team_job(): void
    {
        $leader = User::factory()->create(['role' => 'technician', 'username' => 'team-lead']);
        $member = User::factory()->create(['role' => 'technician', 'username' => 'team-member']);
        $outsider = User::factory()->create(['role' => 'technician', 'username' => 'team-outsider']);
        $team = \App\Models\Team::create(['name' => 'Service crew']);
        $team->members()->attach([
            $leader->id => ['is_leader' => true],
            $member->id => ['is_leader' => false],
        ]);
        $job = Job::create([
            'client_name' => 'Team client',
            'client_phone' => '0115551200',
            'service_address' => 'Workshop',
            'latitude' => 6.9271,
            'longitude' => 79.8612,
            'issue_description' => 'Repair',
            'status' => 'pending',
            'team_id' => $team->id,
            'scheduled_at' => now(),
        ]);

        $url = "/api/v1/tech/jobs/{$job->id}";
        $this->actingAs($member)->getJson($url)->assertOk();
        $this->actingAs($outsider)->getJson($url)->assertForbidden();
        $payload = [
            'hardware_timestamp' => now()->toIso8601String(),
            'member_ids' => [$member->id],
            'latitude' => 6.9271,
            'longitude' => 79.8612,
        ];
        $this->actingAs($leader)->postJson("$url/check-in", $payload)->assertOk();
        $this->assertDatabaseHas('time_logs', [
            'job_id' => $job->id,
            'technician_id' => $member->id,
            'check_out_time' => null,
        ]);

        $this->actingAs($member)->postJson("$url/pause", $payload)->assertForbidden();
        $this->actingAs($leader)->postJson("$url/pause", $payload)->assertOk();
        $this->getJson($url)->assertJsonPath('timer.action', 'Paused')
            ->assertJsonPath('timer.actor', $leader->name);
        $this->postJson("$url/resume", $payload)->assertOk();
        $this->getJson($url)->assertJsonPath('timer.action', 'Resumed')
            ->assertJsonPath('timer.actor', $leader->name);

        $teamUrl = "/api/v1/admin/teams/{$team->id}";
        $this->actingAs($this->adminUser)->postJson("$teamUrl/sync-members", [
            'leader_id' => $leader->id, 'member_ids' => [],
        ])->assertConflict();
        $this->deleteJson($teamUrl)->assertConflict();
        $this->actingAs($leader)->postJson("$url/check-out", array_replace($payload, ['member_ids' => []]))->assertOk();
        $this->assertDatabaseHas('time_logs', [
            'job_id' => $job->id, 'technician_id' => $member->id, 'check_out_time' => null,
        ]);
        $this->assertEquals('in-progress', $job->fresh()->status);
        $this->actingAs($member)->postJson("$url/check-out", $payload)->assertOk();
        $this->assertDatabaseMissing('time_logs', [
            'job_id' => $job->id,
            'check_out_time' => null,
        ]);
        $this->assertEquals('completed', $job->fresh()->status);

        $this->actingAs($member)->getJson('/api/v1/tech/jobs/assigned')->assertJsonCount(0);
        $this->getJson('/api/v1/tech/jobs/assigned?include_completed=1')->assertJsonPath('0.id', $job->id);

        \Illuminate\Support\Facades\Storage::fake('public');
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'completion.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aKz8AAAAASUVORK5CYII='),
        );
        $this->actingAs($outsider)->post("$url/photos", ['photo' => $file])->assertForbidden();
        $upload = $this->actingAs($member)->post("$url/photos", ['photo' => $file])
            ->assertCreated()->assertJsonPath('photo.uploaded_by', $member->id);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($upload->json('photo.photo_path'));

        \Illuminate\Support\Facades\Storage::fake('local');
        $this->post("$url/photos", ['photos' => [$file, $file]])->assertCreated()->assertJsonCount(2, 'photos');
        $this->assertDatabaseCount('job_photos', 3);
        $adminPhotos = "/api/v1/admin/jobs/{$job->id}/photos";
        $this->getJson($adminPhotos)->assertForbidden();
        $listed = $this->actingAs($this->adminUser)->getJson($adminPhotos)
            ->assertOk()->assertJsonCount(3, 'photos');
        foreach ($listed->json('photos') as $photo) {
            $this->get("$adminPhotos/{$photo['id']}")->assertOk()->assertHeader('Content-Type', 'image/png');
        }
        $this->postJson("$teamUrl/sync-members", ['leader_id' => $leader->id, 'member_ids' => []])->assertOk();
        $this->actingAs($member)->getJson($url)->assertOk()
            ->assertJsonCount(1, 'timeLogs')->assertJsonPath('timeLogs.0.technicianId', $member->id);
        $this->getJson('/api/v1/tech/jobs/assigned?include_completed=1')->assertJsonPath('0.id', $job->id);



    }

    /**
     * Test device clock tamper flag.
     */
    public function test_device_tamper_flag_activation(): void
    {
        $tech = User::create([
            'name' => 'Tech One',
            'email' => 'tech1@actec.com',
            'username' => 'tech1',
            'password' => bcrypt('pass'),
            'role' => 'technician',
            'current_status' => 'off_duty',
        ]);

        $job = Job::create([
            'client_name' => 'Alice Client',
            'client_phone' => '123-456-7890',
            'service_address' => '123 AC Street, Cool City',
            'latitude' => 40.7128,
            'longitude' => -74.0060,
            'issue_description' => 'AC issue',
            'assigned_to' => $tech->id,
            'status' => 'pending',
            'scheduled_at' => now()->addHours(2),
        ]);

        // Post check-in with a hardware timestamp 10 minutes (600s) off compared to server time
        $response = $this->actingAs($tech)
            ->postJson("/api/v1/tech/jobs/{$job->id}/check-in", [
                'hardware_timestamp' => now()->subMinutes(10)->toIso8601String(),
                'latitude' => 40.7128,
                'longitude' => -74.0060,
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('time_logs', [
            'job_id' => $job->id,
            'device_tamper_flag' => true,
        ]);
    }
}
