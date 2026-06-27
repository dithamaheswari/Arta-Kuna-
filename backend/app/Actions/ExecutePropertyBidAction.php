<?php

namespace App\Actions;

use App\Events\PropertyBidPlaced;
use App\Events\PropertyUserOutbid;
use App\Models\Property;
use App\Models\PropertyBid;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExecutePropertyBidAction
{
    /**
     * Execute a new bid on a property.
     *
     * @throws ValidationException
     */
    public function execute(int $propertyId, User $user, float $bidAmount): PropertyBid
    {
        $previousBid = null;
        $newBid = null;

        DB::transaction(function () use ($propertyId, $user, $bidAmount, &$previousBid, &$newBid) {
            // Retrieve property and lock the row for update
            $property = Property::lockForUpdate()->find($propertyId);

            if (!$property) {
                throw ValidationException::withMessages([
                    'property' => ['Properti tidak ditemukan.']
                ]);
            }

            // 1. Validate status: must be active
            if ($property->status !== 'active') {
                throw ValidationException::withMessages([
                    'status' => ['Penawaran hanya dapat diajukan jika status lelang aktif.']
                ]);
            }

            // 2. Validate time: start_at <= now <= end_at
            $now = now();
            if ($now < $property->start_at || $now > $property->end_at) {
                throw ValidationException::withMessages([
                    'time' => ['Waktu lelang belum dimulai atau sudah berakhir.']
                ]);
            }

            // 3. Validate owner cannot bid on their own property
            if ($property->user_id === $user->id) {
                throw ValidationException::withMessages([
                    'user' => ['Pemilik properti dilarang keras menawar asetnya sendiri.']
                ]);
            }

            // 4. Validate bid amount >= current_highest_bid + bid_increment
            $minRequiredBid = $property->current_highest_bid + $property->bid_increment;
            if ($bidAmount < $minRequiredBid) {
                throw ValidationException::withMessages([
                    'bid_amount' => ["Nilai bid minimal adalah Rp " . number_format($minRequiredBid, 2, ',', '.') . " (current highest bid + bid increment)."]
                ]);
            }

            // Get previous highest bid
            $previousBid = PropertyBid::where('property_id', $property->id)
                ->where('is_outbid', false)
                ->orderBy('bid_amount', 'desc')
                ->first();

            if ($previousBid) {
                // Update previous bid is_outbid to true
                $previousBid->update(['is_outbid' => true]);
            }

            // Create new bid
            $newBid = PropertyBid::create([
                'property_id' => $property->id,
                'user_id' => $user->id,
                'bid_amount' => $bidAmount,
                'is_outbid' => false,
            ]);

            // Update current highest bid on property
            $property->update([
                'current_highest_bid' => $bidAmount
            ]);
        });

        // Trigger events after transaction completes successfully
        $propertyObj = Property::find($propertyId);
        $bids = PropertyBid::where('property_id', $propertyId)
            ->with('user:id,name')
            ->orderBy('bid_amount', 'desc')
            ->get();

        // 1. Broadcast PropertyBidPlaced (Public Channel)
        broadcast(new PropertyBidPlaced(
            $propertyId,
            $propertyObj->current_highest_bid,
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
                "Penawaran Anda untuk properti '{$propertyObj->title}' telah tergeser oleh penawar lain."
            ));
        }

        return $newBid;
    }
}
