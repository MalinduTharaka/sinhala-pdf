<?php

namespace Msof\SinhalaPdf;

use Illuminate\Support\ServiceProvider;
use Msof\SinhalaPdf\Console\CheckFontsCommand;

class SinhalaPdfServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sinhala-pdf.php', 'sinhala-pdf');
        $this->app->bind('sinhala-pdf', fn() => new SinhalaPdf());
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/sinhala-pdf.php' => config_path('sinhala-pdf.php'),
            ], 'sinhala-pdf-config');

            $this->commands([CheckFontsCommand::class]);
        }
    }
}