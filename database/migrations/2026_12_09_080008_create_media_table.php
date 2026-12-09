<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel media: file (gambar, dokumen) yang menempel ke entitas lain.
 *
 * Relasi:
 * - media.mediable_type + mediable_id -> polymorphic, media ini milik siapa:
 *     mediable_type = asset   -> mediable_id menunjuk assets.id
 *     mediable_type = ai_scan -> mediable_id menunjuk ai_scans.id
 *     (entitas lain bisa ditambah lewat morph map di AppServiceProvider)
 * - media.uploaded_by -> users.id (user yang mengunggah)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            // Pemilik media (polymorphic): membuat kolom mediable_type + mediable_id dan index gabungannya.
            $table->morphs('mediable');
            // Nilai dari enum App\Enums\MediaType (image, document, other).
            $table->string('media_type');
            $table->string('file_path');
            $table->string('original_filename')->nullable();
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size')->nullable();
            // Wajib diisi untuk media_type = image (dicek di validasi aplikasi). Untuk dokumen/file lain boleh null.
            $table->text('alt_text')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            // Pengunggah -> users.id. User tidak bisa dihapus selama masih tercatat sebagai pengunggah.
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();

            $table->index(['mediable_type', 'mediable_id', 'media_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
