<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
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
            'asset_id' => null,
            'actor_user_id' => User::factory(),
            'action' => fake()->randomElement(['asset.created', 'asset.updated', 'asset.deleted']),
            'changes_json' => null,
        ];
    }
}
