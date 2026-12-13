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

class AdditionalUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user1 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Saim Aziz',
            'first_name' => 'Saim',
            'last_name' => 'Aziz',
            'email' => 's.mirza@axcapital.ae',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('s.mirza@axcapital.ae'),
        ]);

        $user2 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Hishmat Rano',
            'first_name' => 'Hishmat',
            'last_name' => 'Rano',
            'email' => 'hishmat@axcapital.ae',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('hishmat@axcapital.ae'),
        ]);

        $user3 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Sagheer Hussain',
            'first_name' => 'Sagheer',
            'last_name' => 'Hussain',
            'email' => 's.hussain@axcapital.ae',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('s.hussain@axcapital.ae'),
        ]);

        $user4 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Muhammad Uzair Sohail',
            'first_name' => 'Muhammad Uzair ',
            'last_name' => 'Sohail',
            'email' => 'm.sohail@axcapital.ae',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('m.sohail@axcapital.ae'),
        ]);

        $user5 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Syeda Zahra Bokhari',
            'first_name' => 'Syeda Zahra Bokhari',
            'last_name' => 'Bokhari',
            'email' => 's.bokhari@axcapital.ae',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('s.bokhari@axcapital.ae'),
        ]);

        $user6 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Aqsa Hussain',
            'first_name' => 'Aqsa',
            'last_name' => 'Hussain',
            'email' => 'aqsa.h@axcapital.ae',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('aqsa.h@axcapital.ae'),
        ]);

        $user7 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Homesh Verma',
            'first_name' => 'Homesh',
            'last_name' => 'Verma',
            'email' => 'homesh3007@gmail.com',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('homesh3007@gmail.com'),
        ]);

        $user8 = User::create([
            'uuid' => Str::uuid(),
            'name' => 'Khagesh AX CAPITAL',
            'first_name' => 'Khagesh',
            'last_name' => 'AX CAPITAL',
            'email' => 'khagesh.office@gmail.com',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('khagesh.office@gmail.com'),
        ]);

        $superAdminRole = Role::where(['name' => 'Super Admin'])->first();
        $user1->assignRole($superAdminRole);
        $user2->assignRole($superAdminRole);
        $user3->assignRole($superAdminRole);
        $user4->assignRole($superAdminRole);
        $user5->assignRole($superAdminRole);
        $user6->assignRole($superAdminRole);
        $user7->assignRole($superAdminRole);
        $user8->assignRole($superAdminRole);
    }
}
