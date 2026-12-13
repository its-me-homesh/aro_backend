<?php

namespace Database\Seeders;

use App\Models\User;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


class EntitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $userIds = User::pluck('id')->toArray();
        $data = [];
        $data[] = [
            'uuid' => Str::uuid(),
            'name' =>  "Main Entity",
            'legal_name' =>  "Main Entity",
            'slug' => Str::slug("Main Entity"),
            'parent_id' => null,
            'active' => 1,
            'created_by_id' => $userIds[array_rand($userIds)],
            'updated_by_id' => $userIds[array_rand($userIds)],
            'deleted_by_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $data[] = [
            'uuid' => Str::uuid(),
            'name' =>  "Off Plan",
            'legal_name' =>  "Off Plan",
            'slug' => Str::slug("Off Plan"),
            'parent_id' => 1,
            'active' => 1,
            'created_by_id' => $userIds[array_rand($userIds)],
            'updated_by_id' => $userIds[array_rand($userIds)],
            'deleted_by_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $data[] = [
            'uuid' => Str::uuid(),
            'name' =>  "Secondary",
            'legal_name' =>  "Secondary",
            'slug' => Str::slug("Secondary"),
            'parent_id' => 1,
            'active' => 1,
            'created_by_id' => $userIds[array_rand($userIds)],
            'updated_by_id' => $userIds[array_rand($userIds)],
            'deleted_by_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        
        if (!empty($data)) {
            DB::table('entities')->insert($data);
        }
    }
}
