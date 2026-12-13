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
        Schema::table('developers', function (Blueprint $table) {
            if (Schema::hasColumn('developers', 'banner_image_path')) {
                $table->dropColumn('banner_image_path');
            }
            if (Schema::hasColumn('developers', 'image_path')) {
                $table->dropColumn('image_path');
            }
            if (Schema::hasColumn('developers', 'thumbnail_image_path')) {
                $table->dropColumn('thumbnail_image_path');
            }
            if (Schema::hasColumn('developers', 'contract_end_date')) {
                $table->dropColumn('contract_end_date');
            }
            if (Schema::hasColumn('developers', 'color_code')) {
                $table->dropColumn('color_code');
            }
            if (Schema::hasColumn('developers', 'icon')) {
                $table->dropColumn('icon');
            }
            if (Schema::hasColumn('developers', 'badge')) {
                $table->dropColumn('badge');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('developers', function (Blueprint $table) {
            //
        });
    }
};
