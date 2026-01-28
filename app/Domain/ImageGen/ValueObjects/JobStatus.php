<?php

namespace App\Domain\ImageGen\ValueObjects;

enum JobStatus: string
{
    case QUEUED = 'queued';
    case PROCESSING = 'processing';
    case RETRYING = 'retrying';
    case SUCCESS = 'success';
    case FAILED = 'failed';
    case BLOCKED = 'blocked';
    case LIMITED = 'limited';
}
