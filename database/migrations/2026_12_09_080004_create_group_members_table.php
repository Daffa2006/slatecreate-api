<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel group_members: tabel pivot many-to-many antara users dan groups.
 *
 * Relasi:
 * - group_members.group_id -> groups.id
 * - group_members.user_id  -> users.id
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('group_members', function (Blueprint $table) {
            $table->id();
            // Group yang diikuti -> groups.id. Kalau group dihapus, keanggotaannya ikut terhapus.
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            // Anggota -> users.id. Kalau user dihapus, keanggotaannya ikut terhapus.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Peran berupa teks bebas, tidak dibatasi enum.
            $table->string('role');
            $table->timestamp('joined_at')->useCurrent();

            // Satu user hanya boleh tercatat sekali di group yang sama.
            $table->unique(['group_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('group_members');
    }
};
