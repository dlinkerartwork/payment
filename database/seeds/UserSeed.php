<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;
use App\Models\UserTheme;
use Illuminate\Support\Facades\Hash;

class UserSeed extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
     public function run()
     {
         $administrator = Role::firstOrCreate(['name'=>'Administrator','guard_name'=>'web']);
         $user = User::firstOrCreate(['email' => 'admin@mail.com', 'username' => 'administrator'], ['name' => 'Administrator', 'password' => Hash::make('secret#123')]);
         $user->assignRole('Administrator');
         $theme = UserTheme::firstOrCreate(['user_id'=>$user->id]);
     }
}
