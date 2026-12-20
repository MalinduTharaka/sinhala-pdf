<?php

namespace Msof\SinhalaPdf\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Msof\SinhalaPdf\Facades\SinhalaPdf;
use Msof\SinhalaPdf\SinhalaPdfServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [SinhalaPdfServiceProvider::class];
    }

    protected function getPackageAliases($app)
    {
        return ['SinhalaPdf' => SinhalaPdf::class];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set('sinhala-pdf.font_path', __DIR__.'/fonts');
        $app['config']->set('sinhala-pdf.temp_path', sys_get_temp_dir().'/sinhala-pdf-test');
    }
}