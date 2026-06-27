<?php

namespace App\Http\Controllers;

use App\Actions\ExecutePropertyBidAction;
use App\Actions\ExecutePropertyBuyNowAction;
use App\Http\Requests\StoreBidRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * @group Property Bids
 *
 * API untuk melakukan penawaran harga pada properti lelang.
 */
class PropertyBidController extends Controller
{
    /**
     * Submit a new bid for a property auction.
     *
     * @authenticated
     * @urlParam id int required ID Properti yang ditawar. Example: 1
     * @bodyParam bid_amount numeric required Jumlah penawaran. Example: 1260000000.00
     */
    public function store(StoreBidRequest $request, int $id, ExecutePropertyBidAction $action): JsonResponse
    {
        try {
            $user = $request->user();
            $bidAmount = (float) $request->input('bid_amount');
            
            $bid = $action->execute($id, $user, $bidAmount);

            return response()->json([
                'message' => 'Penawaran Anda berhasil direkam.',
                'bid' => $bid
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan sistem.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Instantly buy a property at the "Buy Now" price.
     *
     * @authenticated
     * @urlParam id int required ID Properti yang dibeli. Example: 1
     */
    public function buyNow(Request $request, int $id, ExecutePropertyBuyNowAction $action): JsonResponse
    {
        try {
            $user = $request->user();
            $property = $action->execute($id, $user);

            return response()->json([
                'message' => 'Properti berhasil dibeli.',
                'property' => $property->load('winner')
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan sistem.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
