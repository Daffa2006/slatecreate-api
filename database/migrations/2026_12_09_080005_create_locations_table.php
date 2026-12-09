<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel locations: lokasi penyimpanan aset, bisa bertingkat (pohon).
 * Contoh: Gedung A -> Lantai 2 -> Ruang Server.
 *
 * Relasi:
 * - locations.workspace_id -> workspaces.id
 * - locations.parent_id    -> locations.id (relasi ke tabel sendiri, null = lokasi paling atas)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            // Workspace pemilik lokasi -> workspaces.id. Kalau workspace dihapus, lokasi ikut terhapus.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            // Lokasi induk -> locations.id. Kalau induk dihapus, anak-anaknya naik jadi lokasi paling atas (null).
            $table->foreignId('parent_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();

            // Nama lokasi tidak boleh kembar di bawah induk yang sama.
            // Catatan: untuk lokasi paling atas (parent_id null), database tidak menganggap dua null itu sama,
            // jadi keunikan nama di level paling atas perlu dicek di validasi aplikasi.
            $table->unique(['workspace_id', 'parent_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
