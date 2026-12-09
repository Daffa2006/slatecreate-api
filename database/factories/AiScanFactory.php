<?php

namespace Database\Factories;

use App\Models\AiScan;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiScan>
 */
class AiScanFactory extends Factory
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
            'created_by' => User::factory(),
            'status' => 'pending',
            'model_name' => null,
            'result_json' => null,
            'created_asset_id' => null,
        ];
    }
}
