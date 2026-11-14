<?php

namespace App\Console\Commands;

use App\Models\Shipment;
use App\Services\EtaService;
use Illuminate\Console\Command;

class RefreshEta extends Command
{
    protected $signature = 'shipments:refresh-eta';

    protected $description = 'Recalculate ETA and delay status of all active shipments (overdue shipments get later every hour).';

    public function handle(EtaService $eta): int
    {
        $count = 0;

        Shipment::query()->active()->with('customer')->chunkById(100, function ($shipments) use ($eta, &$count) {
            foreach ($shipments as $shipment) {
                $eta->refresh($shipment);
                $count++;
            }
        });

        $this->info("ETA refreshed for {$count} active shipment(s).");

        return self::SUCCESS;
    }
}
