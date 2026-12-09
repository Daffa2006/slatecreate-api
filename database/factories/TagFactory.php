<?php

namespace Database\Factories;

use App\Models\Tag;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => $name = fake()->unique()->words(2, true),
            'slug' => Str::slug($name),
            'color' => fake()->optional()->hexColor(),
            'created_by' => User::factory(),
        ];
    }
}
