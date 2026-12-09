<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel workspaces: wadah utama. Hampir semua data lain (group, lokasi, kategori,
 * aset, tag, scan AI, log) menempel ke satu workspace.
 *
 * Relasi:
 * - workspaces.created_by -> users.id (user yang membuat workspace)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Nilai dari enum App\Enums\WorkspaceType (personal, family, company, team, custom).
            $table->string('type');
            // Pembuat workspace -> users.id. User tidak bisa dihapus selama masih tercatat sebagai pembuat.
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workspaces');
    }
};
