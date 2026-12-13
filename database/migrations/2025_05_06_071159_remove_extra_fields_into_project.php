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
        
            if (Schema::hasColumn('projects', 'icon')) {
                $table->dropColumn('icon');
            }
            if (Schema::hasColumn('projects', 'badge')) {
                $table->dropColumn('badge');
            }
            if (Schema::hasColumn('projects', 'color_code')) {
                $table->dropColumn('color_code');
            }
            if (Schema::hasColumn('projects', 'latitude')) {
                $table->dropColumn('latitude');
            }
            if (Schema::hasColumn('projects', 'longitude')) {
                $table->dropColumn('longitude');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            //
        });
    }
};
