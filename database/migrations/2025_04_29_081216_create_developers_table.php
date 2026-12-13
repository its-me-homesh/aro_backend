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
        Schema::create('developers', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('name', 255);
            $table->string('slug', 255)->nullable()->unique();
            $table->string('full_name', 255)->nullable();
            $table->string('website_url', 255)->nullable();
            $table->string('address')->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('banner_image_path')->nullable();
            $table->string('thumbnail_image_path')->nullable();
            $table->string('image_path')->nullable();
            $table->string('main_developer')->nullable();
            $table->string('po_box')->nullable();
            $table->string('trn_number')->nullable();
            $table->string('contact_no')->nullable();
            $table->string('contact_email')->nullable();
            $table->enum('status', ['Live', 'Pending', 'Inactive'])->nullable();
            $table->text('description')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->string('color_code', 255)->nullable();
            $table->string('icon', 255)->nullable();
            $table->string('badge', 255)->nullable();
            $table->jsonb('logo_path')->nullable();
            $table->jsonb('banner_path')->nullable();

            $table->integer('display_order')->nullable();
            $table->jsonb('meta')->nullable();
            $table->boolean('active')->default(true);

            $table->foreignId('country_id')->nullable()->constrained('countries')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->cascadeOnUpdate()->nullOnDelete();


            $table->foreignId('created_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();

            $table->index('name');
            $table->index('full_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('developers');
    }
};
