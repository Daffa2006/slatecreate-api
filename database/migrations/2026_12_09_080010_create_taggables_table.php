<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel taggables: tabel pivot polymorphic many-to-many antara tags dan entitas lain.
 * Satu tag bisa dipasang ke banyak aset/lokasi/kategori, dan satu entitas bisa punya banyak tag.
 *
 * Relasi:
 * - taggables.tag_id -> tags.id
 * - taggables.taggable_type + taggable_id -> polymorphic, tag ini dipasang ke mana:
 *     taggable_type = asset    -> taggable_id menunjuk assets.id
 *     taggable_type = location -> taggable_id menunjuk locations.id
 *     taggable_type = category -> taggable_id menunjuk categories.id
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('taggables', function (Blueprint $table) {
            $table->id();
            // Entitas yang diberi tag (polymorphic). Index-nya digabung di unique di bawah.
            $table->string('taggable_type');
            $table->unsignedBigInteger('taggable_id');
            // Tag yang dipasang -> tags.id. Kalau tag dihapus, pemasangannya ikut terhapus.
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            // Tag yang sama tidak boleh dipasang dua kali ke entitas yang sama.
            // Unique ini juga mempercepat pencarian "tag apa saja milik entitas X".
            $table->unique(['taggable_type', 'taggable_id', 'tag_id']);
            // Index untuk tag_id sudah dibuat oleh foreign key di atas.
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taggables');
    }
};
