<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel categories: kategori aset, bisa bertingkat (pohon).
 * Contoh: Elektronik -> Laptop.
 *
 * Relasi:
 * - categories.workspace_id -> workspaces.id
 * - categories.parent_id    -> categories.id (relasi ke tabel sendiri, null = kategori paling atas)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            // Workspace pemilik kategori -> workspaces.id. Kalau workspace dihapus, kategori ikut terhapus.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            // Kategori induk -> categories.id. Kalau induk dihapus, anak-anaknya naik jadi kategori paling atas (null).
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name');
            $table->timestamps();

            // Nama kategori tidak boleh kembar di bawah induk yang sama.
            // Catatan: sama seperti locations, keunikan di level paling atas (parent_id null) dicek di validasi aplikasi.
            $table->unique(['workspace_id', 'parent_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
