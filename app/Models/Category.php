<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * Category: kategori aset, bisa bertingkat lewat parent_id.
 * Contoh: Elektronik (parent_id null) -> Laptop (parent_id = Elektronik).
 */
#[Fillable(['workspace_id', 'parent_id', 'name'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * Workspace pemilik kategori.
     * categories.workspace_id -> workspaces.id
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Kategori induk (satu level di atas). Null kalau ini kategori paling atas.
     * categories.parent_id -> categories.id
     *
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Kategori anak (satu level di bawah).
     * categories.id <- categories.parent_id
     *
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * Aset di kategori ini (hanya level ini, tidak termasuk kategori anak).
     * categories.id <- assets.category_id
     *
     * @return HasMany<Asset, $this>
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /**
     * Tag yang dipasang ke kategori ini (lewat tabel taggables).
     * taggables.taggable_type = 'category', taggables.taggable_id -> categories.id, taggables.tag_id -> tags.id
     *
     * @return MorphToMany<Tag, $this>
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->withPivot('created_at');
    }
}
