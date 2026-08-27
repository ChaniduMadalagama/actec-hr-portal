<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Job;
use App\Models\TimeLog;
use Carbon\Carbon;

class TestJobsSeeder extends Seeder
{
    /**
     * Run the test jobs database seeds for technician Dilanka.
     */
    public function run(): void
    {
        $dilanka = User::where('username', 'Dilanka')->first();

        if (!$dilanka) {
            $dilanka = User::create([
                'name' => 'Lahiru Dilanka',
                'email' => 'dilanka@logiflow.com',
                'username' => 'Dilanka',
                'password' => bcrypt('MORvSXACZKdC'),
                'role' => 'technician',
                'current_status' => 'on_duty',
            ]);
        }

        // Clean up previous test jobs for Dilanka to avoid duplicates
        $existingJobIds = Job::where('assigned_to', $dilanka->id)->pluck('id');
        TimeLog::whereIn('job_id', $existingJobIds)->delete();
        Job::whereIn('id', $existingJobIds)->delete();

        // 1. Pending Personal Job
        Job::create([
            'client_name' => 'Colombo Tech Park',
            'client_phone' => '+94 77 123 4567',
            'service_address' => 'No. 45 Galle Road, Colombo 03',
            'latitude' => 6.9271,
            'longitude' => 79.8612,
            'issue_description' => 'Main distribution board circuit breaker tripping periodically.',
            'status' => 'pending',
            'job_type' => 'personal',
            'category' => 'Electrical',
            'assigned_to' => $dilanka->id,
            'scheduled_at' => Carbon::today()->addHours(9),
        ]);

        // 2. Pending Subcontract Job
        Job::create([
            'client_name' => 'Apex Logistics Warehouse',
            'client_phone' => '+94 71 987 6543',
            'service_address' => 'Plot 12 Biyagama FTZ, Biyagama',
            'latitude' => 6.9535,
            'longitude' => 79.9912,
            'issue_description' => 'Industrial HVAC compressor unit 2 failure. Error Code: E-402.',
            'status' => 'pending',
            'job_type' => 'subcontract',
            'category' => 'HVAC',
            'assigned_to' => $dilanka->id,
            'scheduled_at' => Carbon::today()->addHours(14),
        ]);

        // 3. In-Route Job
        Job::create([
            'client_name' => 'Lanka Hospitals Care Center',
            'client_phone' => '+94 11 555 1212',
            'service_address' => 'Elvitigala Mawatha, Narahenpita, Colombo 05',
            'latitude' => 6.8941,
            'longitude' => 79.8778,
            'issue_description' => 'Backup diesel generator automatic transfer switch (ATS) inspection.',
            'status' => 'in-route',
            'job_type' => 'personal',
            'category' => 'Generator',
            'assigned_to' => $dilanka->id,
            'scheduled_at' => Carbon::today()->addHours(8),
        ]);

        // 4. In-Progress Job
        $inProgressJob = Job::create([
            'client_name' => 'Solartron Energy Facility',
            'client_phone' => '+94 76 444 8899',
            'service_address' => 'Kandy Road, Kelaniya',
            'latitude' => 6.9554,
            'longitude' => 79.9189,
            'issue_description' => 'Solar panel array inverter string 4 replacement and grid synchronization.',
            'status' => 'in-progress',
            'job_type' => 'personal',
            'category' => 'Solar Power',
            'assigned_to' => $dilanka->id,
            'scheduled_at' => Carbon::today()->subHours(3),
        ]);

        // Add Active Check-In TimeLog for In-Progress Job
        TimeLog::create([
            'job_id' => $inProgressJob->id,
            'technician_id' => $dilanka->id,
            'check_in_time' => Carbon::now()->subHours(3),
            'check_out_time' => null,
            'check_in_lat' => 6.9554,
            'check_in_lng' => 79.9189,
            'device_tamper_flag' => false,
        ]);

        // 5. Completed Job (10 Hours Shift = 8 Reg + 2 OT)
        $completedJob1 = Job::create([
            'client_name' => 'Orion City IT Park',
            'client_phone' => '+94 11 267 8900',
            'service_address' => 'Baseline Road, Dematagoda, Colombo 09',
            'latitude' => 6.9319,
            'longitude' => 79.8806,
            'issue_description' => 'High-voltage transformer routine maintenance and oil filtration.',
            'status' => 'completed',
            'job_type' => 'subcontract',
            'category' => 'Electrical',
            'assigned_to' => $dilanka->id,
            'scheduled_at' => Carbon::yesterday()->addHours(8),
        ]);

        TimeLog::create([
            'job_id' => $completedJob1->id,
            'technician_id' => $dilanka->id,
            'check_in_time' => Carbon::yesterday()->setHour(8)->setMinute(0),
            'check_out_time' => Carbon::yesterday()->setHour(18)->setMinute(0), // 10 hrs
            'check_in_lat' => 6.9319,
            'check_in_lng' => 79.8806,
            'check_out_lat' => 6.9319,
            'check_out_lng' => 79.8806,
            'total_hours' => 10.00,
            'regular_hours' => 8.00,
            'ot_hours' => 2.00,
            'device_tamper_flag' => false,
        ]);

        // 6. Completed Weekend Job (6 Hours Saturday = 6 OT Hours)
        $saturday = Carbon::now()->startOfWeek()->addDays(5); // Saturday
        $completedJob2 = Job::create([
            'client_name' => 'Dialog Axiata Data Center',
            'client_phone' => '+94 77 712 3456',
            'service_address' => 'Union Place, Slave Island, Colombo 02',
            'latitude' => 6.9200,
            'longitude' => 79.8550,
            'issue_description' => 'Emergency server room precision cooling AC repairs during weekend maintenance window.',
            'status' => 'completed',
            'job_type' => 'personal',
            'category' => 'HVAC',
            'assigned_to' => $dilanka->id,
            'scheduled_at' => $saturday->copy()->setHour(9),
        ]);

        TimeLog::create([
            'job_id' => $completedJob2->id,
            'technician_id' => $dilanka->id,
            'check_in_time' => $saturday->copy()->setHour(9)->setMinute(0),
            'check_out_time' => $saturday->copy()->setHour(15)->setMinute(0), // 6 hrs
            'check_in_lat' => 6.9200,
            'check_in_lng' => 79.8550,
            'check_out_lat' => 6.9200,
            'check_out_lng' => 79.8550,
            'total_hours' => 6.00,
            'regular_hours' => 0.00,
            'ot_hours' => 6.00,
            'device_tamper_flag' => false,
        ]);
    }

    /**
     * Clear all seeded test jobs (for production deployment).
     */
    public static function rollback(): void
    {
        $dilanka = User::where('username', 'Dilanka')->first();
        if ($dilanka) {
            $jobIds = Job::where('assigned_to', $dilanka->id)->pluck('id');
            TimeLog::whereIn('job_id', $jobIds)->delete();
            Job::whereIn('id', $jobIds)->delete();
        }
    }
}
