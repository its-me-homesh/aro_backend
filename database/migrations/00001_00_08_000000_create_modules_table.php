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
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('model')->nullable();
            $table->string('color_code', 15)->nullable();
            $table->string('icon', 255)->nullable();
            $table->string('badge', 255)->nullable();
            $table->string('thumbnail_image_path', 255)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('banner_image_path', 255)->nullable();
            $table->integer('display_order')->nullable();
            $table->jsonb('meta')->nullable();
            $table->jsonb('variables')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('parent_module_id')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();

            $table->index('name');
            $table->index('parent_module_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('models');
    }
};
