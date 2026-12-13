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
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('uuid');
            $table->string('name', 191);
            $table->string('iso3', 191);
            $table->string('iso2', 191);
            $table->string('phonecode', 191)->nullable();
            $table->string('capital', 191)->nullable();
            $table->string('currency', 191)->nullable();
            $table->string('currency_symbol', 191)->nullable();
            $table->string('tld', 191)->nullable();
            $table->string('native', 191)->nullable();
            $table->string('region', 191)->nullable();
            $table->string('subregion', 191)->nullable();
            $table->text('timezones')->nullable();
            $table->text('translations')->nullable();
            $table->text('latitude')->nullable();
            $table->text('longitude')->nullable();
            $table->text('emoji')->nullable();
            $table->text('emojiU')->nullable();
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
        Schema::dropIfExists('countries');
    }
};
