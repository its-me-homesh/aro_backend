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
        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('name', 191);
            $table->foreignId('country_id')->constrained()->onDelete('cascade');
            $table->string('country_code', 191);
            $table->string('fips_code', 191)->nullable();
            $table->string('iso2', 191);
            $table->string('latitude', 191)->nullable();
            $table->string('longitude', 191)->nullable();
            $table->tinyInteger('flag')->default(0);
            $table->text('wikiDataId')->nullable();
            $table->foreignId('created_by_id')->nullable();
            $table->foreignId('updated_by_id')->nullable();
            $table->foreignId('deleted_by_id')->nullable();
            $table->tinyInteger('status')->default(1);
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
        Schema::dropIfExists('states');
    }
};
