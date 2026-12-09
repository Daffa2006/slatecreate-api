<?php

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * Location: tempat penyimpanan aset, bisa bertingkat lewat parent_id.
 * Contoh: Gedung A (parent_id null) -> Lantai 2 (parent_id = Gedung A).
 */
#[Fillable(['workspace_id', 'parent_id', 'name', 'description'])]
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    /**
     * Workspace pemilik lokasi.
     * locations.workspace_id -> workspaces.id
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Lokasi induk (satu level di atas). Null kalau ini lokasi paling atas.
     * locations.parent_id -> locations.id
     *
     * @return BelongsTo<Location, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    /**
     * Lokasi anak (satu level di bawah).
     * locations.id <- locations.parent_id
     *
     * @return HasMany<Location, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Location::class, 'parent_id');
    }

    /**
     * Aset yang disimpan di lokasi ini (hanya level ini, tidak termasuk lokasi anak).
     * locations.id <- assets.location_id
     *
     * @return HasMany<Asset, $this>
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /**
     * Tag yang dipasang ke lokasi ini (lewat tabel taggables).
     * taggables.taggable_type = 'location', taggables.taggable_id -> locations.id, taggables.tag_id -> tags.id
     *
     * @return MorphToMany<Tag, $this>
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->withPivot('created_at');
    }
}
