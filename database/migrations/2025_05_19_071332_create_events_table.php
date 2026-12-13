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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('location', 255)->nullable();
            $table->timestampTz('start_date_time')->nullable();
            $table->timestampTz('end_date_time')->nullable();
            $table->timestampTz('reminder_date_time')->nullable();
            $table->string('reminder', 100)->nullable();
            $table->string('eventable_type', 100)->nullable();
            $table->unsignedBigInteger('eventable_id')->nullable();
            $table->jsonb('meta')->nullable();
            $table->boolean('active')->default(true);
            $table->string('color_code', 15)->nullable();
            $table->enum('guest_permission', ['Modify event', 'Invite others', 'See guest list', 'View record'])->nullable();
            $table->foreignId('type_id')->nullable()->constrained('types')->cascadeOnDelete()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete()->nullOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->cascadeOnDelete()->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->cascadeOnDelete()->nullOnDelete();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnDelete()->nullOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();

            $table->index('title');
            $table->index('eventable_type');
            $table->index('eventable_id');
            $table->index('type_id');
            $table->index('user_id');
            $table->index(['eventable_type', 'eventable_id']);
            $table->index(['start_date_time', 'end_date_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
