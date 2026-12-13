<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use App\Models\Type;
class LocationSeeder extends Seeder
{
    private function removeCreateStatements(string $sqlContent): string
    {
        $patterns = [
            '/CREATE TABLE.*?\(.*?\);/ims',
            '/CREATE INDEX.*?;/ims',
            '/CREATE UNIQUE INDEX.*?;/ims',
            '/USE `.*?`;/i',
            '/DELIMITER ;;.*?DELIMITER ;/is'
        ];

        foreach ($patterns as $pattern) {
            $sqlContent = preg_replace($pattern, '', $sqlContent);
        }

        return $sqlContent;
    }

    public function run(): void
    {
        $gzFilePath = public_path('sql/locations.gz');

        if (!file_exists($gzFilePath)) {
            $this->command->error("The file $gzFilePath does not exist.");
            return;
        }

        // Read .gz file
        $gz = gzopen($gzFilePath, 'rb');
        $sqlContent = '';
        while (!gzeof($gz)) {
            $sqlContent .= gzread($gz, 4096); // Increased buffer size
        }
        gzclose($gz);

        if (Schema::hasTable('locations')) {
            $sqlContent = $this->removeCreateStatements($sqlContent);
        }

        // Clean and split into individual statements
        $queries = array_filter(array_map('trim', explode(';', $sqlContent)));

        foreach ($queries as $query) {
            try {
                if (!empty($query)) {
                    DB::statement($query);
                }
            } catch (\Exception $e) {
                $this->command->error("Query failed: " . $e->getMessage());
                $this->command->warn("Problematic SQL: " . substr($query, 0, 200));
            }
        }
        $country = Type::where('model', 'App\\Models\\Location')->where('name','Country') ->first();
        $region = Type::where('model', 'App\\Models\\Location')->where('name','Region') ->first();
        $community = Type::where('model', 'App\\Models\\Location')->where('name','Community') ->first();
        $subCommunity = Type::where('model', 'App\\Models\\Location')->where('name','Subcommunity') ->first();
        $cluster = Type::where('model', 'App\\Models\\Location')->where('name','Cluster') ->first();
        $complex = Type::where('model', 'App\\Models\\Location')->where('name','Complex/Development') ->first();
        $building = Type::where('model', 'App\\Models\\Location')->where('name','Building/Tower') ->first();
        if($country){
            Location::where('type_id', 12)->update(['type_id' => $country->id]);
        }
        if($region){
            Location::where('type_id', 13)->update(['type_id' => $region->id]);
        }
        if($community){
            Location::where('type_id', 14)->update(['type_id' => $community->id]);
        }
        if($subCommunity){
            Location::where('type_id', 15)->update(['type_id' => $subCommunity->id]);
        }
        if($cluster){
            Location::where('type_id', 16)->update(['type_id' => $cluster->id]);
        }
        if($complex){
            Location::where('type_id', 17)->update(['type_id' => $complex->id]);
        }
        if($building){
            Location::where('type_id', 18)->update(['type_id' => $building->id]);
        }
        $this->command->info("LocationSeeder completed.");
    }
}
