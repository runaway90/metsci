<?php

namespace App\Enum;

enum SocialPostStatus: string
{
    case Draft     = 'draft';
    case Published = 'published';
}
