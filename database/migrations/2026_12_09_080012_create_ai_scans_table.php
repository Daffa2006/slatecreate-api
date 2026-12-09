<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel ai_scans: hasil pemindaian AI (misalnya dari foto) yang bisa dijadikan aset.
 * Foto yang dipindai disimpan di tabel media (mediable_type = ai_scan).
 *
 * Relasi:
 * - ai_scans.workspace_id     -> workspaces.id
 * - ai_scans.created_by       -> users.id (user yang menjalankan scan)
 * - ai_scans.created_asset_id -> assets.id (aset yang dibuat dari scan ini, null kalau belum ada)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_scans', function (Blueprint $table) {
            $table->id();
            // Workspace tempat scan dijalankan -> workspaces.id. Kalau workspace dihapus, scan ikut terhapus.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            // Penjalan scan -> users.id. User tidak bisa dihapus selama masih tercatat sebagai penjalan scan.
            $table->foreignId('created_by')->constrained('users');
            $table->string('status');
            $table->string('model_name')->nullable();
            $table->json('result_json')->nullable();
            // Aset hasil scan -> assets.id. Kalau aset dihapus permanen, kolom ini jadi null.
            $table->foreignId('created_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_scans');
    }
};
