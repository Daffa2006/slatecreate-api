<?php

namespace App\Models;

use App\Enums\MediaType;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Media: file (gambar, dokumen) yang menempel ke entitas lain, misalnya aset atau scan AI.
 * alt_text wajib diisi untuk gambar. Aturan ini dicek di validasi request, bukan di database.
 */
#[Fillable([
    'mediable_type', 'mediable_id', 'media_type', 'file_path', 'original_filename',
    'mime_type', 'file_size', 'alt_text', 'is_primary', 'sort_order', 'uploaded_by',
])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    /**
     * Pemilik media (polymorphic). Hasilnya Asset atau AiScan tergantung mediable_type:
     * - mediable_type = 'asset'   -> mediable_id -> assets.id
     * - mediable_type = 'ai_scan' -> mediable_id -> ai_scans.id
     *
     * @return MorphTo<Asset|AiScan, $this>
     */
    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * User yang mengunggah file.
     * media.uploaded_by -> users.id
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'media_type' => MediaType::class,
            'file_size' => 'integer',
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
