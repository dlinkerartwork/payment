<?php

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // $this->call(LayananSeed::class);
        // $this->call(UserSeed::class);
        $this->call(PermissionSeed::class);
        // $this->call(SettingSeed::class);
    }
}
