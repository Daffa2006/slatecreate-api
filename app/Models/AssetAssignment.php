<?php

namespace App\Models;

use Database\Factories\AssetAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AssetAssignment: satu catatan penyerahan aset ke user.
 * returned_at null berarti aset masih dipegang user tersebut.
 */
#[Fillable(['asset_id', 'user_id', 'assigned_by', 'assigned_at', 'returned_at', 'notes'])]
class AssetAssignment extends Model
{
    /** @use HasFactory<AssetAssignmentFactory> */
    use HasFactory;

    /**
     * Tabel ini memakai assigned_at dan returned_at, bukan created_at/updated_at.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Aset yang diserahkan.
     * asset_assignments.asset_id -> assets.id
     *
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * User penerima aset.
     * asset_assignments.user_id -> users.id
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * User yang menyerahkan aset.
     * asset_assignments.assigned_by -> users.id
     *
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }
}
