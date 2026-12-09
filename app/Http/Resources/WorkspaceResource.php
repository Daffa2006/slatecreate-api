<?php

namespace App\Http\Resources;

use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Workspace
 */
class WorkspaceResource extends JsonResource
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
            'name' => $this->name,
            'type' => $this->type,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            // Muncul saat workspace diambil lewat $user->workspaces (data dari tabel workspace_members).
            'membership' => $this->whenPivotLoadedAs('membership', 'workspace_members', fn () => WorkspaceMemberResource::make($this->membership)),
            'creator' => UserResource::make($this->whenLoaded('creator')),
            'members' => UserResource::collection($this->whenLoaded('members')),
            'groups' => GroupResource::collection($this->whenLoaded('groups')),
            'members_count' => $this->whenCounted('members'),
            'assets_count' => $this->whenCounted('assets'),
        ];
    }
}
