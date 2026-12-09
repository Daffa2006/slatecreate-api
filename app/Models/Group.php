<?php

namespace App\Models;

use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Group: kelompok user di dalam satu workspace. Group juga bisa memiliki aset.
 */
#[Fillable(['workspace_id', 'name'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    /**
     * Workspace pemilik group.
     * groups.workspace_id -> workspaces.id
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Anggota group (many-to-many lewat tabel group_members).
     * groups.id <- group_members.group_id, group_members.user_id -> users.id
     * Data pivot (role, joined_at) bisa diakses lewat $user->membership.
     *
     * @return BelongsToMany<User, $this, GroupMember, 'membership'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_members')
            ->using(GroupMember::class)
            ->as('membership')
            ->withPivot(['id', 'role', 'joined_at']);
    }

    /**
     * Aset yang dimiliki group ini.
     * assets.owner_type = 'group' dan assets.owner_id -> groups.id
     *
     * @return MorphMany<Asset, $this>
     */
    public function ownedAssets(): MorphMany
    {
        return $this->morphMany(Asset::class, 'owner');
    }
}
