<?php

namespace App\Enums;

/**
 * Jenis workspace. Disimpan di kolom workspaces.type.
 */
enum WorkspaceType: string
{
    case Personal = 'personal';
    case Family = 'family';
    case Company = 'company';
    case Team = 'team';
    case Custom = 'custom';
}
