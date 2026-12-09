<?php

namespace App\Models;

use App\Enums\AssetOwnerType;
use App\Enums\AssetStatus;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Asset: barang yang dikelola.
 *
 * Bedakan tiga hubungan aset dengan "orang/pihak":
 * - workspace: di workspace mana aset TERCATAT (assets.workspace_id)
 * - owner:     siapa PEMILIK aset, bisa user, workspace, atau group (assets.owner_type + owner_id)
 * - custodian: siapa yang SEDANG MEMEGANG aset sekarang (assets.custodian_user_id)
 */
#[Fillable([
    'workspace_id', 'owner_type', 'owner_id', 'custodian_user_id', 'category_id', 'location_id',
    'name', 'description', 'brand', 'model', 'serial_number', 'quantity', 'condition', 'status',
    'purchase_date', 'purchase_price', 'created_by',
])]
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'quantity' => 1,
        'status' => 'active',
    ];

    /**
     * Workspace tempat aset tercatat.
     * assets.workspace_id -> workspaces.id
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Pemilik aset (polymorphic). Hasilnya User, Workspace, atau Group tergantung owner_type:
     * - owner_type = 'personal'  -> owner_id -> users.id
     * - owner_type = 'workspace' -> owner_id -> workspaces.id
     * - owner_type = 'group'     -> owner_id -> groups.id
     * Pemetaan nama ke class ada di morph map AppServiceProvider.
     *
     * @return MorphTo<User|Workspace|Group, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * User yang sedang memegang/bertanggung jawab atas aset. Null kalau tidak ada.
     * assets.custodian_user_id -> users.id
     *
     * @return BelongsTo<User, $this>
     */
    public function custodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'custodian_user_id');
    }

    /**
     * Kategori aset.
     * assets.category_id -> categories.id
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Lokasi penyimpanan aset.
     * assets.location_id -> locations.id
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * User yang mencatat aset.
     * assets.created_by -> users.id
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Foto dan dokumen aset (lewat tabel media).
     * media.mediable_type = 'asset', media.mediable_id -> assets.id
     *
     * @return MorphMany<Media, $this>
     */
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable')->orderBy('sort_order');
    }

    /**
     * Tag yang dipasang ke aset (lewat tabel taggables).
     * taggables.taggable_type = 'asset', taggables.taggable_id -> assets.id, taggables.tag_id -> tags.id
     *
     * @return MorphToMany<Tag, $this>
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->withPivot('created_at');
    }

    /**
     * Riwayat penyerahan aset ke user.
     * assets.id <- asset_assignments.asset_id
     *
     * @return HasMany<AssetAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    /**
     * Scan AI yang menghasilkan aset ini (kalau aset dibuat dari scan).
     * assets.id <- ai_scans.created_asset_id
     *
     * @return HasOne<AiScan, $this>
     */
    public function sourceScan(): HasOne
    {
        return $this->hasOne(AiScan::class, 'created_asset_id');
    }

    /**
     * Log aktivitas yang terkait aset ini.
     * assets.id <- audit_logs.asset_id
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
            'owner_type' => AssetOwnerType::class,
            'status' => AssetStatus::class,
            'quantity' => 'integer',
            'purchase_date' => 'date',
            'purchase_price' => 'decimal:2',
        ];
    }
}
