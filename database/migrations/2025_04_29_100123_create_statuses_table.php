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
        Schema::create('statuses', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('name', 100);
            $table->string('slug', 150)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('model', 100)->nullable();
            $table->string('color_code', 15)->nullable();
            $table->string('icon', 255)->nullable();
            $table->string('badge', 255)->nullable();
            $table->string('thumbnail_image_path', 255)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('banner_image_path', 255)->nullable();
            $table->integer('display_order')->nullable();
            $table->jsonb('meta')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('parent_id')->nullable()->constrained('statuses')->nullOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();


            $table->index('name');
            $table->index('display_order');
            $table->index('created_by_id');
            $table->index('updated_by_id');
            $table->index('deleted_by_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('statuses');
    }
};
