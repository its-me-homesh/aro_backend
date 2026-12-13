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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->foreignId('developer_id')->nullable()->constrained('developers')->onDelete('cascade');
            $table->string('name', 100);
            $table->string('permit', 100)->nullable();
            $table->date('permit_issue_date')->nullable();
            $table->date('permit_expiry_date')->nullable();
            $table->string('full_name', 255)->nullable();
            $table->string('website_url', 100)->nullable();
            $table->string('slug', 255)->nullable()->unique();
            $table->string('title', 255)->nullable();
            $table->text('description')->nullable();
            $table->text('short_description')->nullable();
            $table->date('delivery_date')->nullable();
            $table->date('sale_start_date')->nullable();
            $table->integer('number_of_buildings')->nullable();
            $table->integer('government_fee_per')->nullable();
            $table->string('color_code', 15)->nullable();
            $table->string('icon', 255)->nullable();
            $table->string('badge', 255)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('banner_image_path', 255)->nullable();
            $table->integer('display_order')->nullable();
            $table->jsonb('meta')->nullable();
            $table->date('completion_date')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->string('master_plan', 255)->nullable();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->decimal('starting_price', 10, 2)->nullable();
            $table->string('status')->nullable();
            $table->string('virtual_tour_url')->nullable();
            $table->string('youtube_video_url')->nullable();
            $table->date('launch_date')->nullable();
            $table->integer('post_handover')->nullable();
            $table->text('during_construction_terms')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('created_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();

            $table->index('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
