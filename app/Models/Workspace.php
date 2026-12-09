<?php

namespace App\Models;

use App\Enums\WorkspaceType;
use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Workspace: wadah utama. Group, lokasi, kategori, tag, aset, scan AI, dan log
 * semuanya punya kolom workspace_id yang menunjuk ke sini.
 */
#[Fillable(['name', 'type', 'created_by'])]
class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;

    /**
     * Pembuat workspace.
     * workspaces.created_by -> users.id
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Anggota workspace (many-to-many lewat tabel workspace_members).
     * workspaces.id <- workspace_members.workspace_id, workspace_members.user_id -> users.id
     * Data pivot (role, joined_at) bisa diakses lewat $user->membership.
     *
     * @return BelongsToMany<User, $this, WorkspaceMember, 'membership'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_members')
            ->using(WorkspaceMember::class)
            ->as('membership')
            ->withPivot(['id', 'role', 'joined_at']);
    }

    /**
     * Group di dalam workspace ini.
     * workspaces.id <- groups.workspace_id
     *
     * @return HasMany<Group, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    /**
     * Lokasi di dalam workspace ini (semua level, bukan hanya yang paling atas).
     * workspaces.id <- locations.workspace_id
     *
     * @return HasMany<Location, $this>
     */
    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    /**
     * Kategori di dalam workspace ini (semua level).
     * workspaces.id <- categories.workspace_id
     *
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * Tag di dalam workspace ini.
     * workspaces.id <- tags.workspace_id
     *
     * @return HasMany<Tag, $this>
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /**
     * Semua aset yang TERCATAT di workspace ini, siapa pun pemiliknya.
     * workspaces.id <- assets.workspace_id
     *
     * @return HasMany<Asset, $this>
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /**
     * Aset yang DIMILIKI workspace ini (bukan milik pribadi atau group).
     * assets.owner_type = 'workspace' dan assets.owner_id -> workspaces.id
     *
     * @return MorphMany<Asset, $this>
     */
    public function ownedAssets(): MorphMany
    {
        return $this->morphMany(Asset::class, 'owner');
    }

    /**
     * Scan AI yang dijalankan di workspace ini.
     * workspaces.id <- ai_scans.workspace_id
     *
     * @return HasMany<AiScan, $this>
     */
    public function aiScans(): HasMany
    {
        return $this->hasMany(AiScan::class);
    }

    /**
     * Log aktivitas di workspace ini.
     * workspaces.id <- audit_logs.workspace_id
     *
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => WorkspaceType::class,
        ];
    }
}
