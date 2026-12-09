<?php

namespace App\Enums;

/**
 * Status aset. Disimpan di kolom assets.status.
 */
enum AssetStatus: string
{
    case Active = 'active';
    case UnderRepair = 'under_repair';
    case Lost = 'lost';
    case Disposed = 'disposed';
}
