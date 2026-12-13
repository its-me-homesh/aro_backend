<?php

namespace Database\Seeders;

use App\Models\Medium;
use App\Models\Module;
use App\Models\Portal;
use App\Models\Source;
use App\Models\State;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use PHPUnit\Framework\Constraint\Count;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
 
            ModuleSeeder::class,
            ModuleSettingSeeder::class,
            UserSeeder::class,
            StatusSeeder::class,
            LanguageSeeder::class,
            ViewSeeder::class,
            EntitySeeder::class,
            PermissionSeeder::class,
            BathSeeder::class,
            BedSeeder::class,
            TypeSeeder::class,
            EventTypeTableSeeder::class,
            CategorySeeder::class,
            AmenitySeeder::class,
            PortalSeeder::class,
            SourceSeeder::class,
            MediumSeeder::class,
            CountrySeeder::class,
            StateSeeder::class,
            DeveloperSeeder::class,
            // ProjectSeeder::class,
            // CitySeeder::class,
            LocationSeeder::class,


        ]);
    }
}
