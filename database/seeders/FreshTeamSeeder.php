<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use App\Models\Team;
use App\Models\Job;
use App\Models\TimeLog;
use Carbon\Carbon;

class FreshTeamSeeder extends Seeder
{
    /**
     * Run fresh database seed for Teams, Leaders, Technicians, and Jobs.
     */
    public function run(): void
    {
        // 1. Wipe all existing transactional data except preserve schema
        Schema::disableForeignKeyConstraints();
        TimeLog::truncate();
        Job::truncate();
        DB::table('team_user')->truncate();
        Team::truncate();
        User::truncate();
        Schema::enableForeignKeyConstraints();

        // 2. Create Super Admin User
        $admin = User::create([
            'name' => 'Admin Dispatcher',
            'email' => 'admin@logiflow.com',
            'username' => 'admin',
            'password' => bcrypt('AdminPassword123'),
            'role' => 'admin',
            'current_status' => 'on_duty',
            'max_ot_hours' => 40.00,
        ]);

        // 3. Create Team 1 ("Alpha Response Team")
        $team1 = Team::create([
            'name' => 'Alpha Response Team',
            'description' => 'Primary electrical & HVAC heavy response unit.',
        ]);

        // Team 1 Members (1 Leader + 3 Technicians)
        $dilanka = User::create([
            'name' => 'Lahiru Dilanka',
            'email' => 'dilanka@logiflow.com',
            'username' => 'Dilanka',
            'password' => bcrypt('MORvSXACZKdC'),
            'role' => 'technician',
            'current_status' => 'on_duty',
            'max_ot_hours' => 40.00,
        ]);

        $kamal = User::create([
            'name' => 'Kamal Perera',
            'email' => 'kamal@logiflow.com',
            'username' => 'Kamal',
            'password' => bcrypt('Password123!'),
            'role' => 'technician',
            'current_status' => 'on_duty',
            'max_ot_hours' => 40.00,
        ]);

        $nimal = User::create([
            'name' => 'Nimal Silva',
            'email' => 'nimal@logiflow.com',
            'username' => 'Nimal',
            'password' => bcrypt('Password123!'),
            'role' => 'technician',
            'current_status' => 'off_duty',
            'max_ot_hours' => 40.00,
        ]);

        $saman = User::create([
            'name' => 'Saman Kumara',
            'email' => 'saman@logiflow.com',
            'username' => 'Saman',
            'password' => bcrypt('Password123!'),
            'role' => 'technician',
            'current_status' => 'off_duty',
            'max_ot_hours' => 40.00,
        ]);

        // Attach Team 1 Members with Leader Dilanka
        $team1->members()->attach([
            $dilanka->id => ['is_leader' => true],
            $kamal->id => ['is_leader' => false],
            $nimal->id => ['is_leader' => false],
            $saman->id => ['is_leader' => false],
        ]);

        // 4. Create Team 2 ("Beta Field Services")
        $team2 = Team::create([
            'name' => 'Beta Field Services',
            'description' => 'Specialized solar & industrial generator maintenance unit.',
        ]);

        // Team 2 Members (1 Leader + 2 Technicians)
        $kasun = User::create([
            'name' => 'Kasun Jayasinghe',
            'email' => 'kasun@logiflow.com',
            'username' => 'Kasun',
            'password' => bcrypt('Password123!'),
            'role' => 'technician',
            'current_status' => 'on_duty',
            'max_ot_hours' => 40.00,
        ]);

        $sunil = User::create([
            'name' => 'Sunil Fernando',
            'email' => 'sunil@logiflow.com',
            'username' => 'Sunil',
            'password' => bcrypt('Password123!'),
            'role' => 'technician',
            'current_status' => 'on_duty',
            'max_ot_hours' => 40.00,
        ]);

        $ruwan = User::create([
            'name' => 'Ruwan Bandara',
            'email' => 'ruwan@logiflow.com',
            'username' => 'Ruwan',
            'password' => bcrypt('Password123!'),
            'role' => 'technician',
            'current_status' => 'off_duty',
            'max_ot_hours' => 40.00,
        ]);

        // Attach Team 2 Members with Leader Kasun
        $team2->members()->attach([
            $kasun->id => ['is_leader' => true],
            $sunil->id => ['is_leader' => false],
            $ruwan->id => ['is_leader' => false],
        ]);

        // 5. Seed Jobs for Team 1 (Dilanka's Team)
        $t1Job1 = Job::create([
            'client_name' => 'Colombo Tech Park',
            'client_phone' => '+94 77 123 4567',
            'service_address' => 'No. 45 Galle Road, Colombo 03',
            'latitude' => 6.9271,
            'longitude' => 79.8612,
            'issue_description' => 'Main distribution board circuit breaker tripping periodically.',
            'status' => 'in-progress',
            'job_type' => 'personal',
            'category' => 'Electrical',
            'assigned_to' => $dilanka->id,
            'team_id' => $team1->id,
            'scheduled_at' => Carbon::today()->subHours(2),
        ]);

        TimeLog::create([
            'job_id' => $t1Job1->id,
            'technician_id' => $dilanka->id,
            'check_in_time' => Carbon::now()->subHours(2),
            'check_out_time' => null,
            'check_in_lat' => 6.9271,
            'check_in_lng' => 79.8612,
            'device_tamper_flag' => false,
        ]);

        Job::create([
            'client_name' => 'Apex Logistics Warehouse',
            'client_phone' => '+94 71 987 6543',
            'service_address' => 'Plot 12 Biyagama FTZ, Biyagama',
            'latitude' => 6.9535,
            'longitude' => 79.9912,
            'issue_description' => 'Industrial HVAC compressor unit failure. Error Code: E-402.',
            'status' => 'in-route',
            'job_type' => 'subcontract',
            'category' => 'HVAC',
            'assigned_to' => $dilanka->id,
            'team_id' => $team1->id,
            'scheduled_at' => Carbon::today()->addHours(1),
        ]);

        Job::create([
            'client_name' => 'Solartron Energy Facility',
            'client_phone' => '+94 76 444 8899',
            'service_address' => 'Kandy Road, Kelaniya',
            'latitude' => 6.9554,
            'longitude' => 79.9189,
            'issue_description' => 'Solar panel inverter string 4 replacement and grid synchronization.',
            'status' => 'pending',
            'job_type' => 'personal',
            'category' => 'Solar Power',
            'assigned_to' => $kamal->id,
            'team_id' => $team1->id,
            'scheduled_at' => Carbon::today()->addHours(3),
        ]);

        $t1Job4 = Job::create([
            'client_name' => 'Orion City IT Park',
            'client_phone' => '+94 11 267 8900',
            'service_address' => 'Baseline Road, Dematagoda, Colombo 09',
            'latitude' => 6.9319,
            'longitude' => 79.8806,
            'issue_description' => 'High-voltage transformer routine maintenance and oil filtration.',
            'status' => 'completed',
            'job_type' => 'subcontract',
            'category' => 'Electrical',
            'assigned_to' => $nimal->id,
            'team_id' => $team1->id,
            'scheduled_at' => Carbon::yesterday()->addHours(8),
        ]);

        TimeLog::create([
            'job_id' => $t1Job4->id,
            'technician_id' => $nimal->id,
            'check_in_time' => Carbon::yesterday()->setHour(8)->setMinute(0),
            'check_out_time' => Carbon::yesterday()->setHour(18)->setMinute(0),
            'check_in_lat' => 6.9319,
            'check_in_lng' => 79.8806,
            'check_out_lat' => 6.9319,
            'check_out_lng' => 79.8806,
            'total_hours' => 10.00,
            'regular_hours' => 8.00,
            'ot_hours' => 2.00,
            'device_tamper_flag' => false,
        ]);

        // 6. Seed Jobs for Team 2 (Kasun's Team)
        Job::create([
            'client_name' => 'Dialog Axiata Data Center',
            'client_phone' => '+94 77 712 3456',
            'service_address' => 'Union Place, Slave Island, Colombo 02',
            'latitude' => 6.9200,
            'longitude' => 79.8550,
            'issue_description' => 'Precision server room cooling AC system diagnostic and refilling.',
            'status' => 'pending',
            'job_type' => 'personal',
            'category' => 'HVAC',
            'assigned_to' => $kasun->id,
            'team_id' => $team2->id,
            'scheduled_at' => Carbon::today()->addHours(4),
        ]);

        $t2Job2 = Job::create([
            'client_name' => 'Lanka Hospitals Care Center',
            'client_phone' => '+94 11 555 1212',
            'service_address' => 'Elvitigala Mawatha, Narahenpita, Colombo 05',
            'latitude' => 6.8941,
            'longitude' => 79.8778,
            'issue_description' => 'Emergency backup diesel generator automatic transfer switch (ATS) repair.',
            'status' => 'in-progress',
            'job_type' => 'personal',
            'category' => 'Generator',
            'assigned_to' => $sunil->id,
            'team_id' => $team2->id,
            'scheduled_at' => Carbon::today()->subHours(1),
        ]);

        TimeLog::create([
            'job_id' => $t2Job2->id,
            'technician_id' => $sunil->id,
            'check_in_time' => Carbon::now()->subHours(1),
            'check_out_time' => null,
            'check_in_lat' => 6.8941,
            'check_in_lng' => 79.8778,
            'device_tamper_flag' => false,
        ]);

        Job::create([
            'client_name' => 'National Cold Storage Depot',
            'client_phone' => '+94 11 443 2100',
            'service_address' => 'Peliyagoda Bypass Road, Peliyagoda',
            'latitude' => 6.9680,
            'longitude' => 79.8920,
            'issue_description' => 'Industrial freezer plant compressor sensor calibration.',
            'status' => 'pending',
            'job_type' => 'subcontract',
            'category' => 'HVAC',
            'assigned_to' => $ruwan->id,
            'team_id' => $team2->id,
            'scheduled_at' => Carbon::today()->addHours(5),
        ]);
    }
}
