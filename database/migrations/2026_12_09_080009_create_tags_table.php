<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel tags: label bebas di dalam satu workspace (misalnya "Garansi", "Kantor Pusat").
 * Satu tag bisa dipasang ke banyak entitas lewat tabel taggables.
 *
 * Relasi:
 * - tags.workspace_id -> workspaces.id
 * - tags.created_by   -> users.id (user yang membuat tag)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            // Workspace pemilik tag -> workspaces.id. Kalau workspace dihapus, tag ikut terhapus.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('color')->nullable();
            // Pembuat tag -> users.id. User tidak bisa dihapus selama masih tercatat sebagai pembuat.
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            // Slug tag tidak boleh kembar di workspace yang sama.
            $table->unique(['workspace_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};
