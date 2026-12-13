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
        Schema::table('entities', function (Blueprint $table) {
            $table->jsonb('notification_emails_for_listings', 255)->nullable()->default('[]')->after('logo_path');
            $table->jsonb('notification_emails_for_leads', 255)->nullable()->default('[]')->after('notification_emails_for_listings');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entities', function (Blueprint $table) {
            $table->dropColumn('notification_emails_for_listings');
            $table->dropColumn('notification_emails_for_leads');
        });
    }
};
