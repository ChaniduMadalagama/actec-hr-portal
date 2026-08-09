<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->enum('job_type', ['personal', 'subcontract'])->default('personal')->after('status');
            $table->string('category')->nullable()->after('job_type');
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete()->after('category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
            $table->dropColumn(['job_type', 'category', 'team_id']);
        });
    }
};
