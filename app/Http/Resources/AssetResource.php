<?php

namespace App\Http\Resources;

use App\Models\Asset;
use App\Models\Group;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Asset
 */
class AssetResource extends JsonResource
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
            'workspace_id' => $this->workspace_id,
            'owner_type' => $this->owner_type,
            'owner_id' => $this->owner_id,
            'custodian_user_id' => $this->custodian_user_id,
            'category_id' => $this->category_id,
            'location_id' => $this->location_id,
            'name' => $this->name,
            'description' => $this->description,
            'brand' => $this->brand,
            'model' => $this->model,
            'serial_number' => $this->serial_number,
            'quantity' => $this->quantity,
            'condition' => $this->condition,
            'status' => $this->status,
            'purchase_date' => $this->purchase_date?->toDateString(),
            'purchase_price' => $this->purchase_price,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            // Bentuk owner mengikuti owner_type: personal -> user, workspace -> workspace, group -> group.
            'owner' => $this->whenLoaded('owner', fn () => match (true) {
                $this->owner instanceof User => UserResource::make($this->owner),
                $this->owner instanceof Workspace => WorkspaceResource::make($this->owner),
                $this->owner instanceof Group => GroupResource::make($this->owner),
                default => null,
            }),
            'custodian' => UserResource::make($this->whenLoaded('custodian')),
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'location' => LocationResource::make($this->whenLoaded('location')),
            'creator' => UserResource::make($this->whenLoaded('creator')),
            'media' => MediaResource::collection($this->whenLoaded('media')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'assignments' => AssetAssignmentResource::collection($this->whenLoaded('assignments')),
        ];
    }
}
