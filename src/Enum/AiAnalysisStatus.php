<?php

namespace App\Enum;

enum AiAnalysisStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Done       = 'done';
    case Failed     = 'failed';
}
