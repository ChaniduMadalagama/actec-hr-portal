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
        Schema::table('time_logs', function (Blueprint $table) {
            $table->decimal('regular_hours', 8, 2)->nullable()->after('total_hours');
            $table->decimal('ot_hours', 8, 2)->nullable()->after('regular_hours');
            $table->boolean('is_manual_override')->default(false)->after('device_tamper_flag');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('time_logs', function (Blueprint $table) {
            $table->dropColumn(['regular_hours', 'ot_hours', 'is_manual_override']);
        });
    }
};
