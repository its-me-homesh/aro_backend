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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('name', 100)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('mobile', 100)->nullable();
            $table->string('phone', 100)->nullable();
            $table->string('whatsapp', 100)->nullable();
            $table->string('additional_mobile', 100)->nullable();
            $table->string('additional_email', 100)->nullable();
            $table->string('company', 100)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->bigInteger('minimum_budget')->nullable();
            $table->bigInteger('maximum_budget')->nullable();
            $table->string('passport_number', 100)->nullable();
            $table->date('passport_expiry')->nullable();
            $table->enum('gender', ['Male', 'Female', 'Other'])->nullable();
            $table->boolean('is_archived')->default(false);
            $table->foreignId('source_id')->nullable()->constrained('sources')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('status_id')->nullable()->constrained('statuses')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('medium_id')->nullable()->constrained('mediums')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('entity_id')->nullable()->constrained('entities')->cascadeOnUpdate()->nullOnDelete();

            $table->jsonb('meta')->nullable();
            $table->string('note', 255)->nullable();
            $table->jsonb('score_meta')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('offering_type_id')->nullable()->constrained('offering_types')->cascadeOnUpdate()->nullOnDelete();
            $table->enum('lead_type', ['General', 'Listing', 'Campaign'])->nullable();
            $table->enum('contact_method', ['Call', 'Email', 'WhatsApp'])->nullable();
            $table->enum('finance', ['Cash', 'Mortgage', 'Mortgage Approved'])->nullable();
            $table->foreignId('country_id')->nullable()->constrained('countries')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('nationality_id')->nullable()->constrained('countries')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->cascadeOnUpdate()->nullOnDelete();

            $table->foreignId('created_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();


            $table->index('first_name');
            $table->index('mobile');
            $table->index('email');
            $table->index('additional_mobile');
            $table->index('entity_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
