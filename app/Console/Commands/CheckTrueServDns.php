<?php

namespace App\Console\Commands;

use App\Services\TrueServService;
use Illuminate\Console\Command;

class CheckTrueServDns extends Command
{
    protected $signature = 'trueserv:check-dns';

    public function handle(): int
    {
        $ok = TrueServService::refresh();
        $this->info('true-serv host: ' . ($ok ? TrueServService::host() : 'DOWN (all hosts unreachable)'));
        return self::SUCCESS;
    }
}