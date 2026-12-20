<?php

namespace Msof\SinhalaPdf\Facades;

use Illuminate\Support\Facades\Facade;

class SinhalaPdf extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'sinhala-pdf';
    }
}