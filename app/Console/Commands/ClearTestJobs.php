<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Database\Seeders\TestJobsSeeder;

class ClearTestJobs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test-jobs:clear';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up and delete all test jobs and time logs generated for technician testing before production deployment.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        TestJobsSeeder::rollback();
        $this->info('All test jobs and associated time logs have been deleted successfully.');
    }
}
