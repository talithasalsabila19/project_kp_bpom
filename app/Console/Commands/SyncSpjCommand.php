<?php

namespace App\Console\Commands;

use App\Services\SpjService;
use Illuminate\Console\Command;

class SyncSpjCommand extends Command
{
    protected $signature = 'spj:sync';

    protected $description = 'Sinkronisasi pembuatan Kartu Kendali SPJ H+1 otomatis dan pengingat keterlambatan.';

    public function handle(SpjService $spjService): int
    {
        $created = $spjService->syncForAll();
        $this->info("Sinkronisasi SPJ selesai. {$created} kartu kendali SPJ baru dibuat.");
        return self::SUCCESS;
    }
}
