<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel audit_logs: catatan siapa melakukan apa. Baris hanya ditambah, tidak pernah diubah,
 * jadi tabel ini hanya punya created_at (tanpa updated_at).
 *
 * Relasi:
 * - audit_logs.workspace_id  -> workspaces.id
 * - audit_logs.asset_id      -> assets.id (null kalau aksinya tidak terkait aset tertentu)
 * - audit_logs.actor_user_id -> users.id (user yang melakukan aksi)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // Workspace tempat aksi terjadi -> workspaces.id. Kalau workspace dihapus, log ikut terhapus.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            // Aset terkait -> assets.id. Kalau aset dihapus permanen, log tetap ada dan kolom ini jadi null.
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            // Pelaku -> users.id. User tidak bisa dihapus selama masih tercatat sebagai pelaku.
            $table->foreignId('actor_user_id')->constrained('users');
            $table->string('action');
            $table->json('changes_json')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['workspace_id', 'created_at']);
            $table->index(['asset_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
