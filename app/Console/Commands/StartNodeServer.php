<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class StartNodeServer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'node:start';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Start the Node.js server for real-time functionality';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
        exec('node weightReader/reader.js > /dev/null 2>&1 &');
        $this->info('Node.js server started');
    }
}
