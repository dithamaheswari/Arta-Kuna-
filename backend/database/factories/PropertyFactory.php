<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startingPrice = fake()->randomFloat(2, 500000000, 5000000000); // 500M to 5B IDR
        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement([
                'Villa Mewah di Canggu dengan Kolam Renang',
                'Tanah Strategis Kavlingan di Ubud Center',
                'Ruko Minimalis 3 Lantai di Renon Denpasar',
                'Rumah Modern Minimalis di Jimbaran Dekat Pantai',
                'Tanah Tebing View Sunset di Uluwatu',
                'Ruko Komersil Ramai di Sunset Road Kuta'
            ]),
            'description' => fake()->paragraph(4),
            'property_type' => fake()->randomElement(['house', 'land', 'ruko']),
            'certificate_type' => fake()->randomElement(['SHM', 'SHGB']),
            'land_size' => fake()->numberBetween(100, 2000),
            'building_size' => fn (array $attributes) => $attributes['property_type'] === 'land' ? null : fake()->numberBetween(80, 500),
            'location_address' => fake()->address(),
            'location_coordinate' => fake()->latitude(-8.9, -8.0) . ',' . fake()->longitude(114.9, 115.6),
            'starting_price' => $startingPrice,
            'bid_increment' => fake()->randomElement([5000000, 10000000, 25000000, 50000000]),
            'current_highest_bid' => $startingPrice,
            'buy_now_price' => fake()->boolean(40) ? $startingPrice * 1.5 : null,
            'start_at' => now()->addDays(fake()->numberBetween(-5, 5)),
            'end_at' => fn (array $attributes) => $attributes['start_at']->copy()->addDays(fake()->numberBetween(2, 10)),
            'status' => 'scheduled',
            'winner_id' => null,
        ];
    }
}
