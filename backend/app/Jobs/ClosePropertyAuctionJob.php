<?php

namespace App\Jobs;

use App\Events\PropertyAuctionClosed;
use App\Models\Property;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ClosePropertyAuctionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected int $propertyId
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $property = Property::with('winner')->find($this->propertyId);

        if (!$property) {
            return;
        }

        $winnerName = $property->winner ? $property->winner->name : null;
        $finalPrice = (float) $property->current_highest_bid;

        // Broadcast PropertyAuctionClosed event (Public Channel)
        broadcast(new PropertyAuctionClosed(
            $property->id,
            $property->status,
            $winnerName,
            $finalPrice
        ));
    }
}
