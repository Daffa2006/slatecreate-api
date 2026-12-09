<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel asset_assignments: riwayat penyerahan aset ke user.
 * returned_at null berarti aset masih dipegang user tersebut.
 *
 * Relasi:
 * - asset_assignments.asset_id    -> assets.id (aset yang diserahkan)
 * - asset_assignments.user_id     -> users.id (penerima aset)
 * - asset_assignments.assigned_by -> users.id (user yang menyerahkan)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('asset_assignments', function (Blueprint $table) {
            $table->id();
            // Aset yang diserahkan -> assets.id. Kalau aset dihapus permanen, riwayatnya ikut terhapus.
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            // Penerima -> users.id. User tidak bisa dihapus selama masih punya riwayat penyerahan.
            $table->foreignId('user_id')->constrained();
            // Penyerah -> users.id. User tidak bisa dihapus selama masih tercatat sebagai penyerah.
            $table->foreignId('assigned_by')->constrained('users');
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('returned_at')->nullable();
            $table->text('notes')->nullable();

            $table->index(['asset_id', 'assigned_at']);
            $table->index(['user_id', 'returned_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_assignments');
    }
};
