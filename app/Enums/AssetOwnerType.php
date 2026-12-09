<?php

namespace App\Enums;

use App\Models\Group;
use App\Models\User;
use App\Models\Workspace;

/**
 * Jenis pemilik aset. Disimpan di kolom assets.owner_type.
 *
 * Nilainya sekaligus menjadi alias morph map (lihat AppServiceProvider),
 * jadi assets.owner_id menunjuk ke tabel yang berbeda tergantung nilainya:
 * - personal  -> users.id
 * - workspace -> workspaces.id
 * - group     -> groups.id
 */
enum AssetOwnerType: string
{
    case Personal = 'personal';
    case Workspace = 'workspace';
    case Group = 'group';

    /**
     * Get the model class that this owner type points to.
     *
     * @return class-string<User|Workspace|Group>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Personal => User::class,
            self::Workspace => Workspace::class,
            self::Group => Group::class,
        };
    }
}
