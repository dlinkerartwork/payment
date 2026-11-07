<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Setting;

class UnlockInput extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'input:unlock';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Unlock Input';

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
        $state->value = 0;
        $state->save();
        return 1;
    }
}
