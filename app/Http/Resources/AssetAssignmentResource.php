<?php

namespace App\Http\Resources;

use App\Models\AssetAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AssetAssignment
 */
class AssetAssignmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asset_id' => $this->asset_id,
            'user_id' => $this->user_id,
            'assigned_by' => $this->assigned_by,
            'assigned_at' => $this->assigned_at,
            'returned_at' => $this->returned_at,
            'notes' => $this->notes,
            'asset' => AssetResource::make($this->whenLoaded('asset')),
            'user' => UserResource::make($this->whenLoaded('user')),
            'assigner' => UserResource::make($this->whenLoaded('assigner')),
        ];
    }
}
