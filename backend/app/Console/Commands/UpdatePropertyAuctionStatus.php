<?php

namespace App\Console\Commands;

use App\Jobs\ClosePropertyAuctionJob;
use App\Models\Property;
use App\Models\PropertyBid;
use Illuminate\Console\Command;

class UpdatePropertyAuctionStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-property-auction-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically update property auction statuses (scheduled -> active, active -> ended) based on start_at and end_at.';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $now = now();

        // 1. Transition scheduled -> active
        $activatedCount = Property::where('status', 'scheduled')
            ->where('start_at', '<=', $now)
            ->update(['status' => 'active']);

        if ($activatedCount > 0) {
            $this->info("Activated {$activatedCount} scheduled auctions.");
        }

        // 2. Transition active -> ended
        $endedProperties = Property::where('status', 'active')
            ->where('end_at', '<=', $now)
            ->get();

        foreach ($endedProperties as $property) {
            // Find highest bid
            $highestBid = PropertyBid::where('property_id', $property->id)
                ->orderBy('bid_amount', 'desc')
                ->first();

            $winnerId = null;
            if ($highestBid) {
                $winnerId = $highestBid->user_id;
            }

            $property->update([
                'status' => 'ended',
                'winner_id' => $winnerId
            ]);

            $this->info("Ended auction ID {$property->id}. Winner ID: " . ($winnerId ?? 'None'));

            // Dispatch ClosePropertyAuctionJob via Queue
            ClosePropertyAuctionJob::dispatch($property->id);
        }
    }
}
