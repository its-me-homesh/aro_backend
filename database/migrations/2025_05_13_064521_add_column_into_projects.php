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
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'permit_qr_image')) {
                $table->string('permit_qr_image', 255)->nullable()->after('permit_expiry_date');
            }
            if (!Schema::hasColumn('projects', 'permit_validity')) {
                $table->boolean('permit_validity')->nullable()->default(0)->after('permit_expiry_date');
            }

            if (Schema::hasColumn('projects', 'permit')) {
                $table->renameColumn('permit', 'permit_number');
            } else{
                $table->string('permit_number', 100)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'permit_qr_image')) {
                $table->dropColumn('permit_qr_image');
            }
            if (Schema::hasColumn('projects', 'permit_validity')) {
                $table->dropColumn('permit_validity');
            }
        });
    }
};
