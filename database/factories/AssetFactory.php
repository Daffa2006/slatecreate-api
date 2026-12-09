<?php

namespace Database\Factories;

use App\Enums\AssetOwnerType;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\Group;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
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
            // Default: aset dimiliki workspace tempat aset itu tercatat.
            'owner_type' => AssetOwnerType::Workspace,
            'owner_id' => fn (array $attributes) => $attributes['workspace_id'],
            'name' => fake()->words(3, true),
            'brand' => fake()->optional()->company(),
            'serial_number' => fake()->optional()->bothify('SN-####-????'),
            'quantity' => 1,
            'status' => AssetStatus::Active,
            'purchase_date' => fake()->optional()->date(),
            'purchase_price' => fake()->optional()->randomFloat(2, 10, 5000),
            'created_by' => User::factory(),
        ];
    }

    /**
     * Indicate that the asset is owned by the given user, workspace, or group.
     */
    public function ownedBy(User|Workspace|Group $owner): static
    {
        return $this->state(fn (array $attributes) => [
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => $owner->getKey(),
        ]);
    }
}
