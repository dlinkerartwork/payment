<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Setting;

class LockInput extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'input:lock';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Lock Input';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $state = Setting::where('key', 'lock_input')->first();
        $state->value = 1;
        $state->save();
        return 1;
    }
}
