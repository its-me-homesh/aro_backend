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


            if (!Schema::hasColumn('projects', 'banner_image_path')) {
                $table->string('banner_image_path', 255)->nullable();
            }
            if (!Schema::hasColumn('projects', 'thumbnail_image_path')) {
                $table->string('thumbnail_image_path', 255)->nullable();
            }
            if (!Schema::hasColumn('projects', 'image_path')) {
                $table->string('image_path', 255)->nullable();
            }
            if (!Schema::hasColumn('projects', 'is_exclusive')) {
                $table->boolean('is_exclusive')->default(false);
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
