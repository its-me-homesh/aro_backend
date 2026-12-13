<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FixTableIdSequence extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fix-table-id-sequence {table?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Resets the table sequence to the correct max value';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $table = $this->argument('table');

        if ($table) {
            $this->fixSequence($table);
        } else {
            // Get all table names from the current database
            $tables = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");

            foreach ($tables as $t) {
                $tableName = $t->tablename;

                // Only process tables with an 'id' column
                if (Schema::hasColumn($tableName, 'id')) {
                    $this->fixSequence($tableName);
                }
            }
        }
    }

    protected function fixSequence(string $table)
    {
        if (! Schema::hasTable($table)) {
            $this->error("Table '{$table}' does not exist.");

            return;
        }

        $maxId = DB::table($table)->max('id') ?? 0;
        $sequenceName = strtolower($table) . '_id_seq';

        // Check if sequence exists
        $sequenceExists = DB::selectOne("
            SELECT 1 FROM pg_class WHERE relkind = 'S' AND relname = ?
        ", [$sequenceName]);

        if (! $sequenceExists) {
            $this->warn("Skipping '{$table}': Sequence '{$sequenceName}' does not exist.");

            return;
        }

        try {
            DB::statement('SELECT setval(?, ?, false)', [$sequenceName, $maxId + 1]);
            $this->info("Sequence '{$sequenceName}' reset to " . ($maxId + 1));
        } catch (\Exception $e) {
            $this->error("Failed for table '{$table}': " . $e->getMessage());
        }
    }
}
