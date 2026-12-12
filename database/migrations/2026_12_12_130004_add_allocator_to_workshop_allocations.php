<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workshop_allocations', function (Blueprint $table) {
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('workshop_allocations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('allocated_by');
        });
    }
};
