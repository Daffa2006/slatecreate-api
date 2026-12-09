<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Find the user with the given email or register a new one, marking the email as verified.
     */
    public static function findOrRegisterVerified(string $email, ?string $name = null): self
    {
        $user = static::query()->firstOrCreate(
            ['email' => $email],
            ['name' => $name ?: Str::before($email, '@')],
        );

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return $user;
    }

    /**
     * Get the social accounts linked to the user.
     *
     * @return HasMany<SocialAccount, $this>
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * Workspace yang dibuat user ini.
     * users.id <- workspaces.created_by
     *
     * @return HasMany<Workspace, $this>
     */
    public function createdWorkspaces(): HasMany
    {
        return $this->hasMany(Workspace::class, 'created_by');
    }

    /**
     * Workspace yang diikuti user ini (many-to-many lewat tabel workspace_members).
     * users.id <- workspace_members.user_id, workspace_members.workspace_id -> workspaces.id
     * Data pivot (role, joined_at) bisa diakses lewat $workspace->membership.
     *
     * @return BelongsToMany<Workspace, $this, WorkspaceMember, 'membership'>
     */
    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_members')
            ->using(WorkspaceMember::class)
            ->as('membership')
            ->withPivot(['id', 'role', 'joined_at']);
    }

    /**
     * Group yang diikuti user ini (many-to-many lewat tabel group_members).
     * users.id <- group_members.user_id, group_members.group_id -> groups.id
     *
     * @return BelongsToMany<Group, $this, GroupMember, 'membership'>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members')
            ->using(GroupMember::class)
            ->as('membership')
            ->withPivot(['id', 'role', 'joined_at']);
    }

    /**
     * Aset milik pribadi user ini.
     * assets.owner_type = 'personal' dan assets.owner_id -> users.id
     *
     * @return MorphMany<Asset, $this>
     */
    public function ownedAssets(): MorphMany
    {
        return $this->morphMany(Asset::class, 'owner');
    }

    /**
     * Aset yang sedang dipegang user ini (siapa pun pemiliknya).
     * users.id <- assets.custodian_user_id
     *
     * @return HasMany<Asset, $this>
     */
    public function custodiedAssets(): HasMany
    {
        return $this->hasMany(Asset::class, 'custodian_user_id');
    }

    /**
     * Riwayat aset yang pernah diserahkan ke user ini.
     * users.id <- asset_assignments.user_id
     *
     * @return HasMany<AssetAssignment, $this>
     */
    public function assetAssignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    /**
     * Create a new API token for the user.
     */
    public function issueApiToken(): string
    {
        return $this->createToken('api')->plainTextToken;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
