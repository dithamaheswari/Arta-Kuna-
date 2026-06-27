<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create demo users
        $seller = User::factory()->create([
            'name' => 'Wayan Property Owner',
            'email' => 'seller@example.com',
            'password' => bcrypt('password'),
        ]);

        $bidder = User::factory()->create([
            'name' => 'Made Bidder Investor',
            'email' => 'bidder@example.com',
            'password' => bcrypt('password'),
        ]);

        // Create other random users
        $otherBidder1 = User::factory()->create([
            'name' => 'Nyoman Bidder',
            'email' => 'nyoman@example.com',
            'password' => bcrypt('password'),
        ]);

        $otherBidder2 = User::factory()->create([
            'name' => 'Ketut Bidder',
            'email' => 'ketut@example.com',
            'password' => bcrypt('password'),
        ]);

        /*
        |--------------------------------------------------------------------------
        | 1. Ukiran Garuda Bali (ACTIVE)
        |--------------------------------------------------------------------------
        */

        $prop1 = \App\Models\Property::create([
            'user_id' => $seller->id,
            'title' => 'Ukiran Kayu Garuda Handmade',
            'description' => 'Ukiran kayu Garuda khas Bali yang dibuat secara handmade oleh pengrajin dari Gianyar menggunakan kayu jati berkualitas.',
            'category' => 'craft',
            'condition' => 'Excellent',
            'weight' => 7.5,
            'dimensions' => '80 x 45 x 12 cm',
            'origin' => 'Gianyar, Bali',
            'pickup_address' => 'Jl. Raya Ubud No. 15, Gianyar',
            'starting_price' => 3500000,
            'bid_increment' => 100000,
            'current_highest_bid' => 3900000,
            'buy_now_price' => 5500000,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(3),
            'status' => 'active',
        ]);

        \App\Models\PropertyGallery::create([
            'property_id' => $prop1->id,
            'image_path' => 'properties/garuda_1.jpg'
        ]);

        \App\Models\PropertyGallery::create([
            'property_id' => $prop1->id,
            'image_path' => 'properties/garuda_2.jpg'
        ]);
        
        \App\Models\PropertyGallery::create([
            'property_id' => $prop1->id,
            'image_path' => 'properties/garuda_3.jpg'
        ]);

        \App\Models\PropertyBid::create([
            'property_id' => $prop1->id,
            'user_id' => $otherBidder1->id,
            'bid_amount' => 3800000,
            'is_outbid' => true,
        ]);

        \App\Models\PropertyBid::create([
            'property_id' => $prop1->id,
            'user_id' => $bidder->id,
            'bid_amount' => 3900000,
            'is_outbid' => false,
        ]);

        /*
        |--------------------------------------------------------------------------
        | 2. Lukisan Barong Bali (ACTIVE)
        |--------------------------------------------------------------------------
        */

        $prop2 = \App\Models\Property::create([
            'user_id' => $seller->id,
            'title' => 'Lukisan Barong Tradisional',
            'description' => 'Lukisan Barong asli Bali dengan teknik cat minyak di atas kanvas karya seniman Ubud.',
            'category' => 'art',
            'condition' => 'Very Good',
            'weight' => 3,
            'dimensions' => '100 x 70 cm',
            'origin' => 'Ubud, Bali',
            'pickup_address' => 'Jl. Monkey Forest, Ubud',
            'starting_price' => 2500000,
            'bid_increment' => 50000,
            'current_highest_bid' => 2750000,
            'buy_now_price' => 4000000,
            'start_at' => now()->subDays(2),
            'end_at' => now()->addDay(),
            'status' => 'active',
        ]);

        \App\Models\PropertyGallery::create([
            'property_id' => $prop2->id,
            'image_path' => 'properties/barong_1.jpg'
        ]);

        \App\Models\PropertyGallery::create([
            'property_id' => $prop2->id,
            'image_path' => 'properties/barong_2.jpg'
        ]);
        
        \App\Models\PropertyGallery::create([
            'property_id' => $prop2->id,
            'image_path' => 'properties/barong_3.jpg'
        ]);

        \App\Models\PropertyBid::create([
            'property_id' => $prop2->id,
            'user_id' => $bidder->id,
            'bid_amount' => 2700000,
            'is_outbid' => true,
        ]);

        \App\Models\PropertyBid::create([
            'property_id' => $prop2->id,
            'user_id' => $otherBidder2->id,
            'bid_amount' => 2750000,
            'is_outbid' => false,
        ]);
    }
}
