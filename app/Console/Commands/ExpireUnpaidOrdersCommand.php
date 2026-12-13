<?php

namespace App\Console\Commands;

use App\Services\ExpireUnpaidOrders;
use Illuminate\Console\Command;

class ExpireUnpaidOrdersCommand extends Command
{
    protected $signature = 'payments:expire-unpaid';

    protected $description = 'Cancel expired unpaid orders and restore reserved stock';

    public function handle(ExpireUnpaidOrders $expirationService): int
    {
        $expiredCount = $expirationService->expireDueOrders();
        $this->info("Expired {$expiredCount} unpaid order(s).");

        return self::SUCCESS;
    }
}
