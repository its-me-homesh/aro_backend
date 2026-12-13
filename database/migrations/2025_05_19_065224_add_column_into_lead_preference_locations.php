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
        Schema::table('lead_preference_locations', function (Blueprint $table) {
            if (!Schema::hasColumn('lead_preference_locations', 'deleted_by_id')) {
                $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            }
            if (!Schema::hasColumn('lead_preference_locations', 'deleted_at')) {
                $table->softDeletesTz(); // Adds `deleted_at` column
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lead_preference_locations', function (Blueprint $table) {
            //
        });
    }
};
