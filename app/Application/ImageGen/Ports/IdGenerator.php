<?php

namespace App\Application\ImageGen\Ports;

interface IdGenerator
{
    public function uuid(): string;
}
