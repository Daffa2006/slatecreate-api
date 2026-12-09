<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AuditLog
 */
class AuditLogResource extends JsonResource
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
            'asset_id' => $this->asset_id,
            'actor_user_id' => $this->actor_user_id,
            'action' => $this->action,
            'changes_json' => $this->changes_json,
            'created_at' => $this->created_at,
            'asset' => AssetResource::make($this->whenLoaded('asset')),
            'actor' => UserResource::make($this->whenLoaded('actor')),
        ];
    }
}
