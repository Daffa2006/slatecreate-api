<?php

namespace App\Enums;

/**
 * Jenis file media. Disimpan di kolom media.media_type.
 */
enum MediaType: string
{
    case Image = 'image';
    case Document = 'document';
    case Other = 'other';
}
