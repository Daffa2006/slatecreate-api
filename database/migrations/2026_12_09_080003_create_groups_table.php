<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel groups: kelompok user di dalam satu workspace (misalnya "Divisi IT").
 *
 * Relasi:
 * - groups.workspace_id -> workspaces.id (group milik workspace mana)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            // Workspace pemilik group -> workspaces.id. Kalau workspace dihapus, group ikut terhapus.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            // Nama group tidak boleh kembar di workspace yang sama.
            $table->unique(['workspace_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
