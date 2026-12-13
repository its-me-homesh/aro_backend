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
            if (Schema::hasColumn('developers', 'banner_path')) {
                $table->dropColumn('banner_path');
            }
            if (Schema::hasColumn('developers', 'logo_path')) {
                $table->dropColumn('logo_path');
            }
            if (!Schema::hasColumn('developers', 'banner_image_path')) {
                $table->string('banner_image_path', 255)->nullable();
            }
            if (!Schema::hasColumn('developers', 'thumbnail_image_path')) {
                $table->string('thumbnail_image_path', 255)->nullable();
            }
            if (!Schema::hasColumn('developers', 'image_path')) {
                $table->string('image_path', 255)->nullable();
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
