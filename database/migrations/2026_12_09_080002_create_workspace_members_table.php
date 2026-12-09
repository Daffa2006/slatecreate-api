<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel workspace_members: tabel pivot many-to-many antara users dan workspaces.
 * Satu user bisa ikut banyak workspace, satu workspace punya banyak user.
 *
 * Relasi:
 * - workspace_members.workspace_id -> workspaces.id
 * - workspace_members.user_id      -> users.id
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workspace_members', function (Blueprint $table) {
            $table->id();
            // Workspace yang diikuti -> workspaces.id. Kalau workspace dihapus, keanggotaannya ikut terhapus.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            // Anggota -> users.id. Kalau user dihapus, keanggotaannya ikut terhapus.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Nilai dari enum App\Enums\MemberRole (owner, admin, editor, viewer).
            $table->string('role');
            $table->timestamp('joined_at')->useCurrent();

            // Satu user hanya boleh tercatat sekali di workspace yang sama.
            $table->unique(['workspace_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workspace_members');
    }
};
