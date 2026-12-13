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
        Schema::create('import_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('entity_id');
            $table->string('url')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('total')->nullable();
            $table->unsignedInteger('processed')->nullable();
            $table->unsignedInteger('failed')->nullable();
            $table->unsignedInteger('skipped')->nullable();
            $table->unsignedInteger('created')->nullable();
            $table->unsignedInteger('updated')->nullable();
            $table->unsignedInteger('deleted')->nullable();
            $table->text('description')->nullable();
            $table->timestampTz('last_updated_at')->nullable();
            $table->timestampTz('last_run_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_logs');
    }
};
