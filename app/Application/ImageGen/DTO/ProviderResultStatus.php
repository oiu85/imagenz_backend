<?php

namespace App\Application\ImageGen\DTO;

enum ProviderResultStatus: string
{
    case PROCESSING = 'processing';
    case SUCCESS = 'success';
    case FAILED = 'failed';
}
