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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('name', 255);
            $table->string('file_name', 255)->nullable();
            $table->string('document_number', 255)->nullable();
            $table->string('password', 255)->nullable();
            $table->text('description')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('thumbnail_path', 255)->nullable();
            $table->string('full_path', 255)->nullable();
            $table->string('original_path', 255)->nullable();
            $table->string('size', 100)->nullable();
            $table->string('extension', 100)->nullable();
            $table->jsonb('meta')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('type_id')->nullable()->constrained('types')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();

            $table->index('name');
            $table->index('type_id');
            $table->index('category_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
