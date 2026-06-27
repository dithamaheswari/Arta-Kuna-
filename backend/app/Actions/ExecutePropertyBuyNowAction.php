<?php

namespace App\Actions;

use App\Events\PropertyBidPlaced;
use App\Events\PropertyAuctionClosed;
use App\Events\PropertyUserOutbid;
use App\Models\Property;
use App\Models\PropertyBid;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExecutePropertyBuyNowAction
{
    /**
     * Execute Buy Now purchase on a property.
     *
     * @throws ValidationException
     */
    public function execute(int $propertyId, User $user): Property
    {
        $previousBid = null;
        $propertyObj = null;

        DB::transaction(function () use ($propertyId, $user, &$previousBid, &$propertyObj) {
            // Retrieve property and lock row for update
            $propertyObj = Property::lockForUpdate()->find($propertyId);

            if (!$propertyObj) {
                throw ValidationException::withMessages([
                    'property' => ['Properti tidak ditemukan.']
                ]);
            }

            // 1. Validate buy now price exists
            if (is_null($propertyObj->buy_now_price)) {
                throw ValidationException::withMessages([
                    'buy_now_price' => ['Properti ini tidak memiliki opsi "Buy Now".']
                ]);
            }

            // 2. Validate status: must be active
            if ($propertyObj->status !== 'active') {
                throw ValidationException::withMessages([
                    'status' => ['Pembelian lelang hanya dapat diajukan jika status lelang aktif.']
                ]);
            }

            // 3. Validate time: start_at <= now <= end_at
            $now = now();
            if ($now < $propertyObj->start_at || $now > $propertyObj->end_at) {
                throw ValidationException::withMessages([
                    'time' => ['Waktu lelang belum dimulai atau sudah berakhir.']
                ]);
            }

            // 4. Validate owner cannot buy their own property
            if ($propertyObj->user_id === $user->id) {
                throw ValidationException::withMessages([
                    'user' => ['Pemilik properti dilarang keras membeli asetnya sendiri.']
                ]);
            }

            // Get previous highest bid
            $previousBid = PropertyBid::where('property_id', $propertyObj->id)
                ->where('is_outbid', false)
                ->orderBy('bid_amount', 'desc')
                ->first();

            if ($previousBid) {
                // Update previous bid is_outbid to true
                $previousBid->update(['is_outbid' => true]);
            }

            // Create new bid representing the buy now purchase
            PropertyBid::create([
                'property_id' => $propertyObj->id,
                'user_id' => $user->id,
                'bid_amount' => $propertyObj->buy_now_price,
                'is_outbid' => false,
            ]);

            // Update property with highest bid, status as ended, and winner
            $propertyObj->update([
                'current_highest_bid' => $propertyObj->buy_now_price,
                'status' => 'ended',
                'winner_id' => $user->id
            ]);
        });

        // Trigger events after transaction completes successfully
        $bids = PropertyBid::where('property_id', $propertyId)
            ->with('user:id,name')
            ->orderBy('bid_amount', 'desc')
            ->get();

        // 1. Broadcast PropertyBidPlaced (Public Channel)
        broadcast(new PropertyBidPlaced(
            $propertyId,
            $propertyObj->buy_now_price,
            $bids->count(),
            $bids->map(fn($b) => [
                'id' => $b->id,
                'bidder_name' => $b->user->name,
                'bid_amount' => $b->bid_amount,
                'created_at' => $b->created_at->toISOString()
            ])->toArray()
        ))->toOthers();

        // 2. Broadcast PropertyUserOutbid (Private Channel of outbid user)
        if ($previousBid && $previousBid->user_id !== $user->id) {
            broadcast(new PropertyUserOutbid(
                $previousBid->user_id,
                $propertyId,
                $propertyObj->title,
                "Penawaran Anda untuk properti '{$propertyObj->title}' telah tergeser karena properti dibeli langsung (Buy Now)."
            ));
        }

        // 3. Broadcast PropertyAuctionClosed (Public Channel)
        broadcast(new PropertyAuctionClosed(
            $propertyId,
            'ended',
            $user->name,
            $propertyObj->buy_now_price
        ));

        return $propertyObj;
    }
}
