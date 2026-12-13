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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->enum('title', ['Mr.', 'Mrs.', 'Ms.', 'Miss.', 'Dr.', 'Prof.', 'HH.'])->nullable();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('name');
            $table->string('email', 100)->unique();
            $table->string('designation', 100)->nullable();
            $table->string('additional_email', 100)->nullable();
            $table->string('mobile')->nullable();
            $table->string('additional_mobile')->nullable();
            $table->string('whatsapp')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['Male', 'Female', 'Other'])->nullable();
            $table->string('tg_username')->nullable();
            $table->string('tg_chat_id')->nullable();
            $table->text('bio')->nullable();
            $table->string('license_no', 100)->nullable();
            $table->jsonb('image_path', 255)->nullable();
            $table->jsonb('banner_image_path', 255)->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('nationality_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->foreignId('public_profile_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->string('password')->nullable();

            $table->jsonb('meta')->nullable();
            $table->boolean('api_access')->default(true);
            $table->boolean('active')->default(true);
            $table->timestampTz('email_verified_at')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->rememberToken();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();

            $table->index('email');
            $table->index('mobile');
            $table->index('parent_id');
            $table->index('country_id');
            $table->index('city_id');
            $table->index('state_id');
            $table->index('department_id');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestampTz('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
