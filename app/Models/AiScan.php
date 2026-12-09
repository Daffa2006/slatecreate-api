<?php

namespace App\Models;

use Database\Factories\AiScanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * AiScan: hasil pemindaian AI yang bisa dijadikan aset.
 * Foto yang dipindai disimpan di tabel media (mediable_type = 'ai_scan').
 */
#[Fillable(['workspace_id', 'created_by', 'status', 'model_name', 'result_json', 'created_asset_id'])]
class AiScan extends Model
{
    /** @use HasFactory<AiScanFactory> */
    use HasFactory;

    /**
     * Workspace tempat scan dijalankan.
     * ai_scans.workspace_id -> workspaces.id
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * User yang menjalankan scan.
     * ai_scans.created_by -> users.id
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Aset yang dibuat dari scan ini. Null kalau belum dijadikan aset.
     * ai_scans.created_asset_id -> assets.id
     *
     * @return BelongsTo<Asset, $this>
     */
    public function createdAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'created_asset_id');
    }

    /**
     * Foto/file yang dipindai (lewat tabel media).
     * media.mediable_type = 'ai_scan', media.mediable_id -> ai_scans.id
     *
     * @return MorphMany<Media, $this>
     */
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable')->orderBy('sort_order');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result_json' => 'array',
        ];
    }
}
