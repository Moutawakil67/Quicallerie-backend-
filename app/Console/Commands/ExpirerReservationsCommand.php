<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class ExpirerReservationsCommand extends Command
{
    protected $signature = 'reservations:expirer';
    protected $description = 'Libère le stock des réservations actives expirées (R12)';

    public function handle(ReservationService $service): int
    {
        $count = $service->expirerReservations();
        $this->info("{$count} réservation(s) expirée(s).");

        return self::SUCCESS;
    }
}
