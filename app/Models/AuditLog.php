<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AuditLog: catatan siapa melakukan apa. Hanya ditambah, tidak pernah diubah.
 */
#[Fillable(['workspace_id', 'asset_id', 'actor_user_id', 'action', 'changes_json'])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    /**
     * Tabel ini hanya punya created_at, tanpa updated_at.
     */
    public const UPDATED_AT = null;

    /**
     * Workspace tempat aksi terjadi.
     * audit_logs.workspace_id -> workspaces.id
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Aset yang terkait aksi ini. Null kalau aksinya tidak terkait aset tertentu.
     * audit_logs.asset_id -> assets.id
     *
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }

    /**
     * User yang melakukan aksi.
     * audit_logs.actor_user_id -> users.id
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes_json' => 'array',
        ];
    }
}
