<?php

namespace App\Message;

final class AnalyzeCheckpointMessage
{
    public function __construct(
        public readonly int $checkpointId,
    ) {}
}
