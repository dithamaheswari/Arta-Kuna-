<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdatePropertyRequest;
use App\Models\Property;
use App\Models\PropertyGallery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * @group Properties Management
 *
 * API untuk melihat, membuat, mengubah, dan menghapus properti/barang lelang.
 */
class PropertyController extends Controller
{
    /**
     * Display a listing of active property auctions.
     *
     * @queryParam search string Filter berdasarkan judul properti. Example: Keris
     * @queryParam category string Filter berdasarkan kategori barang (art, craft, textile, jewelry, antique, instrument, ceremony, other). Example: art
     */
    public function index(Request $request): JsonResponse
    {
        $query = Property::with(['galleries'])
            ->where('status', 'active');

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $properties = $query->latest()->get();

        // Map storage URLs for galleries
        $properties->each(function ($property) {
            $property->galleries->each(function ($gallery) {
                if (!str_starts_with($gallery->image_path, 'http')) {
                    $gallery->image_path = asset('storage/' . $gallery->image_path);
                }
            });
        });

        return response()->json($properties);
    }

    /**
     * Display the specified property auction details.
     *
     * @urlParam id int required ID Properti. Example: 1
     */
    public function show(int $id): JsonResponse
    {
        $property = Property::with([
            'galleries',
            'owner:id,name,email',
            'winner:id,name,email',
            'bids' => function ($query) {
                $query->with('user:id,name')->orderBy('bid_amount', 'desc');
            }
        ])->find($id);

        if (!$property) {
            return response()->json(['message' => 'Properti tidak ditemukan'], 404);
        }

        // Map storage URLs for galleries
        $property->galleries->each(function ($gallery) {
            if (!str_starts_with($gallery->image_path, 'http')) {
                $gallery->image_path = asset('storage/' . $gallery->image_path);
            }
        });

        return response()->json([
            'property' => $property,
            'server_time' => now()->toISOString()
        ]);
    }

    /**
     * Store a new property auction draft.
     *
     * @authenticated
     */
    public function store(StorePropertyRequest $request): JsonResponse
    {
        $validated = $request->validated();
        
        // Determine initial status based on start_at
        $status = 'scheduled';
        $startAt = new \DateTime($validated['start_at']);
        $now = new \DateTime();
        if ($startAt <= $now) {
            $status = 'active';
        }

        $property = Property::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'category' => $validated['category'],
            'condition' => $validated['condition'] ?? 'Good',
            'weight' => $validated['weight'] ?? null,
            'dimensions' => $validated['dimensions'] ?? null,
            'origin' => $validated['origin'] ?? null,
            'pickup_address' => $validated['pickup_address'] ?? null,
            'starting_price' => $validated['starting_price'],
            'bid_increment' => $validated['bid_increment'],
            'current_highest_bid' => $validated['starting_price'],
            'buy_now_price' => $validated['buy_now_price'] ?? null,
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'],
            'status' => $status,
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('properties', 'public');
                PropertyGallery::create([
                    'property_id' => $property->id,
                    'image_path' => $path
                ]);
            }
        }

        return response()->json([
            'message' => 'Properti berhasil didaftarkan',
            'property' => $property->load('galleries')
        ], 201);
    }

    /**
     * Update an existing scheduled property auction.
     *
     * @authenticated
     * @urlParam id int required ID Properti. Example: 1
     */
    public function update(UpdatePropertyRequest $request, int $id): JsonResponse
    {
        $property = Property::find($id);

        if (!$property) {
            return response()->json(['message' => 'Properti tidak ditemukan'], 404);
        }

        // Authorize action using PropertyPolicy
        if (!Gate::allows('update', $property)) {
            return response()->json(['message' => 'Anda tidak diizinkan mengubah properti ini (hanya properti status scheduled yang dapat diubah)'], 403);
        }

        $validated = $request->validated();
        
        // Update fields if provided
        $property->update(array_filter([
            'title' => $validated['title'] ?? null,
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? null,
            'condition' => $validated['condition'] ?? null,
            'weight' => isset($validated['weight']) ? $validated['weight'] : $property->weight,
            'dimensions' => isset($validated['dimensions']) ? $validated['dimensions'] : $property->dimensions,
            'origin' => $validated['origin'] ?? null,
            'pickup_address' => $validated['pickup_address'] ?? null,
            'starting_price' => $validated['starting_price'] ?? null,
            'bid_increment' => $validated['bid_increment'] ?? null,
            'buy_now_price' => isset($validated['buy_now_price']) ? $validated['buy_now_price'] : $property->buy_now_price,
            'start_at' => $validated['start_at'] ?? null,
            'end_at' => $validated['end_at'] ?? null,
        ], fn($value) => !is_null($value)));

        // Update current_highest_bid if starting price changed and no bids have been made
        if (isset($validated['starting_price']) && $property->bids()->count() === 0) {
            $property->update(['current_highest_bid' => $validated['starting_price']]);
        }

        if ($request->hasFile('images')) {
            // Delete old images from storage & DB and replace
            foreach ($property->galleries as $oldGallery) {
                Storage::disk('public')->delete($oldGallery->image_path);
                $oldGallery->delete();
            }

            foreach ($request->file('images') as $image) {
                $path = $image->store('properties', 'public');
                PropertyGallery::create([
                    'property_id' => $property->id,
                    'image_path' => $path
                ]);
            }
        }

        return response()->json([
            'message' => 'Properti berhasil diperbarui',
            'property' => $property->load('galleries')
        ]);
    }

    /**
     * Delete a scheduled property auction.
     *
     * @authenticated
     * @urlParam id int required ID Properti. Example: 1
     */
    public function destroy(int $id): JsonResponse
    {
        $property = Property::find($id);

        if (!$property) {
            return response()->json(['message' => 'Properti tidak ditemukan'], 404);
        }

        // Authorize action using PropertyPolicy
        if (!Gate::allows('delete', $property)) {
            return response()->json(['message' => 'Anda tidak diizinkan menghapus properti ini (hanya properti status scheduled yang dapat dihapus)'], 403);
        }

        // Delete gallery images from public disk
        foreach ($property->galleries as $gallery) {
            Storage::disk('public')->delete($gallery->image_path);
        }

        $property->delete();

        return response()->json(['message' => 'Properti berhasil dihapus']);
    }

    /**
     * Get user's own properties.
     *
     * @authenticated
     */
    public function myProperties(Request $request): JsonResponse
    {
        $properties = Property::with(['galleries'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        $properties->each(function ($property) {
            $property->galleries->each(function ($gallery) {
                if (!str_starts_with($gallery->image_path, 'http')) {
                    $gallery->image_path = asset('storage/' . $gallery->image_path);
                }
            });
        });

        return response()->json($properties);
    }
}