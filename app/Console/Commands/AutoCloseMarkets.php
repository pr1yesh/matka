<?php

namespace App\Console\Commands;

use App\Models\Market;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('markets:auto-close')]
#[Description('Report markets whose closing time has passed')]
class AutoCloseMarkets extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = Market::where('is_active', true)
            ->whereNotNull('closing_time')
            ->get()
            ->filter(function (Market $market) {
                $closing = Carbon::parse($market->closing_time);

                return now()->format('H:i:s') >= $closing->format('H:i:s');
            })
            ->count();

        $this->info("{$count} markets are currently past closing time.");

        return self::SUCCESS;
    }
}
