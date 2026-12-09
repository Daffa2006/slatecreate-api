<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel assets: barang yang dikelola.
 *
 * Relasi:
 * - assets.workspace_id          -> workspaces.id (aset tercatat di workspace mana)
 * - assets.owner_type + owner_id -> polymorphic, pemilik aset:
 *     owner_type = personal  -> owner_id menunjuk users.id
 *     owner_type = workspace -> owner_id menunjuk workspaces.id
 *     owner_type = group     -> owner_id menunjuk groups.id
 * - assets.custodian_user_id     -> users.id (orang yang sedang memegang/bertanggung jawab)
 * - assets.category_id           -> categories.id
 * - assets.location_id           -> locations.id
 * - assets.created_by            -> users.id (user yang mencatat aset)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            // Workspace tempat aset tercatat -> workspaces.id. Kalau workspace dihapus, aset ikut terhapus.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();

            // Pemilik aset (polymorphic): membuat kolom owner_type + owner_id dan index gabungannya.
            // owner_id tidak punya foreign key karena tabel tujuannya berubah sesuai owner_type.
            // Nilai owner_type dari enum App\Enums\AssetOwnerType (personal, workspace, group).
            $table->morphs('owner');

            // Pemegang aset saat ini -> users.id. Kalau user dihapus, kolom ini jadi null (aset tidak ikut terhapus).
            $table->foreignId('custodian_user_id')->nullable()->constrained('users')->nullOnDelete();
            // Kategori -> categories.id. Kalau kategori dihapus, kolom ini jadi null.
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            // Lokasi -> locations.id. Kalau lokasi dihapus, kolom ini jadi null.
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();

            $table->string('name');
            $table->text('description')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('condition')->nullable();
            // Nilai dari enum App\Enums\AssetStatus (active, under_repair, lost, disposed).
            $table->string('status')->default('active');
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 15, 2)->nullable();
            // Pencatat aset -> users.id. User tidak bisa dihapus selama masih tercatat sebagai pencatat.
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            // Soft delete: aset yang dihapus hanya diberi tanda waktu di deleted_at, datanya tetap ada.
            $table->softDeletes();

            $table->index(['workspace_id', 'name']);
            // Index untuk custodian_user_id, category_id, dan location_id sudah dibuat oleh foreign key di atas.
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
