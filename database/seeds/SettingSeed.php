<?php

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingSeed extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Setting::firstOrCreate(['key'=>'prefix_customer_id'],['value'=>'{NOMOR}']);
        Setting::firstOrCreate(['key'=>'counter_customer_id'],['value'=>'1']);
        Setting::firstOrCreate(['key'=>'panjang_customer_id'],['value'=>'5']);

        Setting::firstOrCreate(['key'=>'prefix_nomor_invoice'],['value'=>'#{NOMOR}']);
        Setting::firstOrCreate(['key'=>'counter_nomor_invoice'],['value'=>'1']);
        Setting::firstOrCreate(['key'=>'panjang_nomor_invoice'],['value'=>'5']);

        Setting::firstOrCreate(['key'=>'ip_printer'],['value'=>'192.168.0.2']);
        Setting::firstOrCreate(['key'=>'lock_input'],['value'=>'0']);
    }
}
