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
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'announcement_date')) {
                $table->date('announcement_date')->nullable();
            }
            if (!Schema::hasColumn('projects', 'booking_start_date')) {
                $table->date('booking_start_date')->nullable();
            }
            if (!Schema::hasColumn('projects', 'construction_start_date')) {
                $table->date('construction_start_date')->nullable();
            }
            if (!Schema::hasColumn('projects', 'expected_completion_date')) {
                $table->date('expected_completion_date')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'announcement_date')) {
                $table->dropColumn('announcement_date');
            }
            if (!Schema::hasColumn('projects', 'announcement_date')) {
                $table->dropColumn('announcement_date');
            }
            if (!Schema::hasColumn('projects', 'announcement_date')) {
                $table->dropColumn('announcement_date');
            }
            if (!Schema::hasColumn('projects', 'announcement_date')) {
                $table->dropColumn('announcement_date');
            }
        });
    }
};
