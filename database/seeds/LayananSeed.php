<?php

use Illuminate\Database\Seeder;
use App\Models\Layanan;

class LayananSeed extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Layanan::firstOrCreate(['nama'=>'FTTH']);
        Layanan::firstOrCreate(['nama'=>'PPPOE']);
        Layanan::firstOrCreate(['nama'=>'Custom']);
    }
}
