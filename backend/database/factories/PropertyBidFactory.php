<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertyBid;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyBid>
 */
class PropertyBidFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'user_id' => User::factory(),
            'bid_amount' => fake()->randomFloat(2, 550000000, 6000000000),
            'is_outbid' => false,
        ];
    }
}
