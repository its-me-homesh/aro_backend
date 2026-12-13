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
        if ($this->columnExists('project_payment_plan_item_details', 'created_at')) {
            DB::statement("ALTER TABLE project_payment_plan_item_details ALTER COLUMN created_at TYPE TIMESTAMPTZ USING created_at AT TIME ZONE 'UTC'");
        }

        if ($this->columnExists('project_payment_plan_item_details', 'updated_at')) {
            DB::statement("ALTER TABLE project_payment_plan_item_details ALTER COLUMN updated_at TYPE TIMESTAMPTZ USING updated_at AT TIME ZONE 'UTC'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if ($this->columnExists('project_payment_plan_item_details', 'created_at')) {
            DB::statement("ALTER TABLE project_payment_plan_item_details ALTER COLUMN created_at TYPE TIMESTAMP WITHOUT TIME ZONE");
        }

        if ($this->columnExists('project_payment_plan_item_details', 'updated_at')) {
            DB::statement("ALTER TABLE project_payment_plan_item_details ALTER COLUMN updated_at TYPE TIMESTAMP WITHOUT TIME ZONE");
        }
    }
    private function columnExists(string $table, string $column): bool
    {
        $result = DB::selectOne("
            SELECT 1
            FROM information_schema.columns
            WHERE table_name = ? AND column_name = ?
        ", [$table, $column]);

        return (bool) $result;
    }
};
