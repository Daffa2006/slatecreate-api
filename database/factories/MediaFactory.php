<?php

namespace Database\Factories;

use App\Enums\MediaType;
use App\Models\Asset;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mediable_type' => 'asset',
            'mediable_id' => Asset::factory(),
            'media_type' => MediaType::Image,
            'file_path' => 'media/'.fake()->uuid().'.jpg',
            'original_filename' => fake()->word().'.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => fake()->numberBetween(10_000, 5_000_000),
            'alt_text' => fake()->sentence(),
            'is_primary' => false,
            'sort_order' => 0,
            'uploaded_by' => User::factory(),
        ];
    }
}
