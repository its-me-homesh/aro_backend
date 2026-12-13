<?php

namespace Database\Seeders;

use App\Models\User;
use Faker\Factory as Faker;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Carbon;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user1 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Super Admin',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'email' => 'superadmin@aro.ae',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('SuperAdminARO123'),
        ]);

        $user2 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Decision Maker',
            'first_name' => 'Decision',
            'last_name' => 'Maker',
            'email' => 'decisionmaker@aro.ae',
            'password' => Hash::make('AdminARO123'),
            'email_verified_at' => Carbon::now(),
            'created_by_id' => 1
        ]);
        $user3 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Admin',
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin@aro.ae',
            'password' => Hash::make('AdminARO123'),
            'email_verified_at' => Carbon::now(),
            'created_by_id' => 1
        ]);
        $user4 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Agent User', // 'name' is 'John Doe
            'first_name' => 'Agent',
            'last_name' => 'User',
            'email' => 'agent@aro.ae',
            'password' => Hash::make('AgentARO123'),
            'email_verified_at' => Carbon::now(),
            'created_by_id' => 1
        ]);

        $superAdminRole = Role::create(['name' => 'Super Admin', 'badge' => 'bg-label-danger', 'uuid' => Str::uuid()]);
        $decisionMakerRole = Role::create(['name' => 'Decision Maker', 'badge' => 'bg-label-info', 'uuid' => Str::uuid()]);
        $adminRole = Role::create(['name' => 'Admin', 'badge' => 'bg-label-warning', 'uuid' => Str::uuid()]);
        $agentRole = Role::create(['name' => 'Agent', 'badge' => 'bg-label-success', 'uuid' => Str::uuid()]);

        // Assign super admin role to user1 and user2
        $user1->assignRole($superAdminRole);
        // $user2->assignRole($decisionMakerRole);
        // $user3->assignRole($adminRole);
        // $user4->assignRole($agentRole);

    }
}
