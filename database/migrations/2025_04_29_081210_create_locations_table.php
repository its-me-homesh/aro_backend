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
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('short_name', 150)->nullable();
            $table->string('alias_name', 150)->nullable(); // This might be different for PF
            $table->string('slug', 150)->nullable()->unique();
            $table->text('description')->nullable();
            $table->integer('level')->nullable(); // Based on level we should be able to distinguish if it is a community or sub community
            $table->string('longitude', 100)->nullable();
            $table->string('latitude', 100)->nullable();
            $table->string('full_path', 255)->nullable();
            $table->jsonb('full_path_json')->nullable();
            $table->string('alias_full_path', 255)->nullable();
            $table->jsonb('alias_full_path_json')->nullable();
            $table->string('thumbnail_image_path', 255)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('banner_image_path', 255)->nullable();
            $table->jsonb('meta')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('parent_id')->nullable()->constrained('locations')->cascadeOnUpdate()->nullOnDelete();
            $table->unsignedBigInteger('external_id')->nullable();
            $table->foreignId('entity_id')->nullable()->constrained('entities')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('type_id')->nullable()->constrained('types')->cascadeOnUpdate()->nullOnDelete();  // Sub Community or community or community property
            $table->foreignId('created_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();

            $table->index('name');
            $table->index('type_id');
            $table->index('parent_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
