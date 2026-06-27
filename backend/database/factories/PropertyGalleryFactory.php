<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertyGallery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyGallery>
 */
class PropertyGalleryFactory extends Factory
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
            'image_path' => 'properties/placeholder.jpg',
        ];
    }
}
