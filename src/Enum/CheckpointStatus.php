<?php

namespace App\Enum;

enum CheckpointStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Done       = 'done';
}
