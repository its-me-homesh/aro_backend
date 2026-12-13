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
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('name', 191);
            $table->unsignedBigInteger('state_id')->nullable();
            $table->string('state_code', 191)->nullable();
            $table->unsignedBigInteger('country_id')->nullable();
            $table->string('country_code', 191);
            $table->string('latitude', 191)->nullable();
            $table->string('longitude', 191)->nullable();
            $table->tinyInteger('flag')->default(0);
            $table->string('wikiDataId', 191)->nullable();
            $table->foreignId('created_by_id')->nullable();
            $table->foreignId('updated_by_id')->nullable();
            $table->foreignId('deleted_by_id')->nullable();
            $table->tinyInteger('status')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->softDeletesTz();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cities');
    }
};
