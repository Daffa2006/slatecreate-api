<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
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
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
            'created_at' => $this->created_at,
            // Muncul saat user diambil lewat $workspace->members (data dari tabel workspace_members).
            'workspace_membership' => $this->whenPivotLoadedAs('membership', 'workspace_members', fn () => WorkspaceMemberResource::make($this->membership)),
            // Muncul saat user diambil lewat $group->members (data dari tabel group_members).
            'group_membership' => $this->whenPivotLoadedAs('membership', 'group_members', fn () => GroupMemberResource::make($this->membership)),
        ];
    }
}
