<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyBid;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PropertyAuctionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test registration and login.
     */
    public function test_user_can_register_and_login(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['access_token', 'user']);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'john@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['access_token', 'user']);
    }

    /**
     * Test bid validations.
     */
    public function test_bidder_can_place_bid_but_owner_cannot(): void
    {
        // Prevent events from actually sending HTTP websocket requests during tests
        Event::fake();

        $seller = User::factory()->create();
        $bidder = User::factory()->create();

        $property = Property::create([
            'user_id' => $seller->id,
            'title' => 'Villa Ubud',
            'description' => 'Beautiful Villa in Ubud.',
            'property_type' => 'house',
            'certificate_type' => 'SHM',
            'land_size' => 300,
            'building_size' => 150,
            'location_address' => 'Ubud, Gianyar',
            'starting_price' => 1000000.00,
            'bid_increment' => 50000.00,
            'current_highest_bid' => 1000000.00,
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(2),
            'status' => 'active',
        ]);

        // 1. Seller cannot bid on their own property
        $response = $this->actingAs($seller)
            ->postJson("/api/properties/{$property->id}/bid", [
                'bid_amount' => 1100000.00,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user']);

        // 2. Bidder cannot bid lower than current_highest_bid + bid_increment
        $response = $this->actingAs($bidder)
            ->postJson("/api/properties/{$property->id}/bid", [
                'bid_amount' => 1040000.00, // min required is 1,050,000
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['bid_amount']);

        // 3. Bidder successfully bids
        $response = $this->actingAs($bidder)
            ->postJson("/api/properties/{$property->id}/bid", [
                'bid_amount' => 1050000.00,
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'current_highest_bid' => 1050000.00,
        ]);
    }

    /**
     * Test auction scheduler auto-updates.
     */
    public function test_scheduler_transitions_auction_status(): void
    {
        $seller = User::factory()->create();
        $bidder = User::factory()->create();

        // Property ending
        $property = Property::create([
            'user_id' => $seller->id,
            'title' => 'House Kuta',
            'description' => 'Beautiful House in Kuta.',
            'property_type' => 'house',
            'certificate_type' => 'SHM',
            'land_size' => 200,
            'building_size' => 100,
            'location_address' => 'Kuta',
            'starting_price' => 500000.00,
            'bid_increment' => 10000.00,
            'current_highest_bid' => 500000.00,
            'start_at' => now()->subHours(5),
            'end_at' => now()->subHour(), // ended in past
            'status' => 'active',
        ]);

        // Place a bid
        PropertyBid::create([
            'property_id' => $property->id,
            'user_id' => $bidder->id,
            'bid_amount' => 520000.00,
            'is_outbid' => false,
        ]);

        // Run the Artisan status updater command
        $this->artisan('app:update-property-auction-status')
            ->assertExitCode(0);

        // Assert status transitioned to ended and winner is the bidder
        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'status' => 'ended',
            'winner_id' => $bidder->id,
        ]);
    }
}
