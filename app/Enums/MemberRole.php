<?php

namespace App\Enums;

/**
 * Peran anggota di workspace. Disimpan di kolom workspace_members.role.
 */
enum MemberRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Editor = 'editor';
    case Viewer = 'viewer';
}
