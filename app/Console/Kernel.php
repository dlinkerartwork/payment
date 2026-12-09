<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
	Commands\PaymentCheck::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('input:lock')->monthlyOn(20, '00:00');
        // $schedule->command('input:unlock')->monthlyOn(1, '00:00');

        // Tanggal 6: audit saja sampai aktivasi router disetujui setelah uji.
	$schedule->command('setstatus:cron --preview')
	->withoutOverlapping()
        ->timezone('Asia/Jakarta')
        // ->everyMinute()
        //->everyHour()
        //->dailyAt('07:25')
	->monthlyOn(6, '01:00')
        ->sendOutputTo('cron_06.txt');

        // Tanggal 16: audit saja sampai eksekusi router disetujui setelah uji.
	$schedule->command('payment:check --preview')
	->withoutOverlapping()
        ->timezone('Asia/Jakarta')
        // ->everyMinute()  
        //->everyHour()
        // ->dailyAt('12:02')
	->monthlyOn(16, '01:00')
        ->sendOutputTo('cron_16.txt'); 
        
        // HOTSPOT SETENGAH HARI SIANG ONLINE
	$schedule->command('hotspotsiangon:online')
	->withoutOverlapping()
        ->timezone('Asia/Jakarta')
        // ->everyMinute()  
        //->everyHour()
        ->dailyAt('05:30')
	// ->monthlyOn(16, '01:00')
        ->sendOutputTo('cron_hotspot_siang_online.txt'); 
        
        // HOTSPOT SETENGAH HARI SIANG OFFLINE
	$schedule->command('hotspotsiangoff:offline')
	->withoutOverlapping()
        ->timezone('Asia/Jakarta')
        // ->everyMinute()  
        //->everyHour()
        ->dailyAt('18:00')
	// ->monthlyOn(16, '01:00')
        ->sendOutputTo('cron_hotspot_siang_offline.txt'); 
        
        // HOTSPOT SETENGAH HARI MALAM ONLINE
	$schedule->command('hotspotmalamon:online')
	->withoutOverlapping()
        ->timezone('Asia/Jakarta')
        // ->everyMinute()  
        //->everyHour()
        ->dailyAt('17:00')
	// ->monthlyOn(16, '01:00')
        ->sendOutputTo('cron_hotspot_malam_online.txt'); 
        
        // HOTSPOT SETENGAH HARI MALAM OFFLINE
	$schedule->command('hotspotmalamoff:offline')
	->withoutOverlapping()
        ->timezone('Asia/Jakarta')
        // ->everyMinute()  
        //->everyHour()
        ->dailyAt('07:00')
	// ->monthlyOn(16, '01:00')
        ->sendOutputTo('cron_hotspot_malam_offline.txt');
        
         // UPDATE IP ADDRESS
	$schedule->command('ipaddress:update')
	->withoutOverlapping()
        ->timezone('Asia/Jakarta')
         ->everyMinute()  
        //->everyFiveMinutes()  
        //->everyHour()
        // ->dailyAt('20:07')
	// ->monthlyOn(16, '01:00')
        ->sendOutputTo('cron_update_ip_address.txt');

// //	-------------- PPPOE ----------------
// 	$schedule->command('pppoeClient:set')
// 	->withoutOverlapping()
//         ->timezone('Asia/Jakarta')
//         //->everyMinute()
//         //->everyHour()
//         //->dailyAt('00:09') 
// 	->monthlyOn(06, '01:10')
//         ->sendOutputTo('pppoe-cron.txt');
	 
// 	$schedule->command('pppoepayment:check')
// 	->withoutOverlapping()
//         ->timezone('Asia/Jakarta')
//         // ->everyMinute()
//         //->everyHour()
//         //->dailyAt('00:13')
// 	->monthlyOn(16, '01:10')
//         ->sendOutputTo('pppoe-cron.txt');

    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
