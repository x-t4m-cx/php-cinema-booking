<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Снимает неоплаченные брони, у которых истекло время удержания мест';

    public function handle(BookingService $bookings): int
    {
        $expired = $bookings->releaseExpired();

        $this->info("Снято неоплаченных броней: {$expired}.");

        return self::SUCCESS;
    }
}
