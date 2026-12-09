<?php

namespace App\Models;

use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * Tag: label di dalam satu workspace. Dipasang ke aset, lokasi, atau kategori
 * lewat tabel pivot polymorphic taggables.
 */
#[Fillable(['workspace_id', 'name', 'slug', 'color', 'created_by'])]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    /**
     * Workspace pemilik tag.
     * tags.workspace_id -> workspaces.id
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * User yang membuat tag.
     * tags.created_by -> users.id
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Aset yang memakai tag ini.
     * tags.id <- taggables.tag_id, taggables.taggable_type = 'asset', taggables.taggable_id -> assets.id
     *
     * @return MorphToMany<Asset, $this>
     */
    public function assets(): MorphToMany
    {
        return $this->morphedByMany(Asset::class, 'taggable')->withPivot('created_at');
    }

    /**
     * Lokasi yang memakai tag ini.
     * tags.id <- taggables.tag_id, taggables.taggable_type = 'location', taggables.taggable_id -> locations.id
     *
     * @return MorphToMany<Location, $this>
     */
    public function locations(): MorphToMany
    {
        return $this->morphedByMany(Location::class, 'taggable')->withPivot('created_at');
    }

    /**
     * Kategori yang memakai tag ini.
     * tags.id <- taggables.tag_id, taggables.taggable_type = 'category', taggables.taggable_id -> categories.id
     *
     * @return MorphToMany<Category, $this>
     */
    public function categories(): MorphToMany
    {
        return $this->morphedByMany(Category::class, 'taggable')->withPivot('created_at');
    }
}
