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
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('name', 100)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('additional_email', 100)->nullable();
            $table->string('phone', 100)->nullable();
            $table->string('mobile', 100)->nullable();
            $table->string('whatsapp', 100)->nullable();
            $table->string('additional_mobile', 100)->nullable();
            $table->string('company', 100)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('passport', 100)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->date('passport_expiry')->nullable();
            $table->enum('gender', ['Male', 'Female', 'Other'])->nullable();
            $table->enum('contact_type', ['Individual', 'Company', 'Other'])->nullable();
            $table->boolean('is_archived')->default(false);
            $table->foreignId('source_id')->nullable()->constrained('sources')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('medium_id')->nullable()->constrained('mediums')->cascadeOnUpdate()->nullOnDelete();
            $table->jsonb('meta')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('country_id')->nullable()->constrained('countries')->cascadeOnUpdate()->nullOnUpdate();
            $table->foreignId('nationality_id')->nullable()->constrained('countries')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('entity_id')->nullable()->constrained('entities')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();


            $table->index('updated_at', 'idx_contacts_updated_at');
            $table->index('first_name', 'idx_contacts_first_name');
            $table->index('last_name', 'idx_contacts_last_name');
            $table->index('user_id', 'idx_contacts_user_id');
            $table->index('mobile', 'idx_contacts_mobile');
            $table->index('email', 'idx_contacts_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
