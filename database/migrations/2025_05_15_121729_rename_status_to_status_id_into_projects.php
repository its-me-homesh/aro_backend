<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Step 1: Rename the column
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'status')) {
                $table->renameColumn('status', 'status_id');
            }
        });

        // Step 2: Manually change the column type in PostgreSQL
        DB::statement('ALTER TABLE projects ALTER COLUMN status_id TYPE BIGINT USING status_id::bigint');

        // Step 3: Add the foreign key constraint
        Schema::table('projects', function (Blueprint $table) {
            $table->foreign('status_id')
                ->references('id')->on('statuses')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            //
        });
    }
};
