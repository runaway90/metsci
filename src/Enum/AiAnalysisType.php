<?php

namespace App\Enum;

enum AiAnalysisType: string
{
    case PerValue     = 'per_value';
    case CrossCutting = 'cross_cutting';
}
