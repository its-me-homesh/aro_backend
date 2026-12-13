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
        Schema::table('listings', function (Blueprint $table) {
            if (Schema::hasColumn('listings', 'marketed_by_id')) {
                $table->dropColumn('marketed_by_id');
            }
            if (Schema::hasColumn('listings', 'referred_by_id')) {
                $table->dropColumn('referred_by_id');
            }
            if (Schema::hasColumn('listings', 'villa_type')) {
                $table->dropColumn('villa_type');
            }
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            //
        });
    }
};
