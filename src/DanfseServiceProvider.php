<?php

declare(strict_types=1);

namespace Danfse\Danfse;

use Danfse\Danfse\Commands\DanfseCommand;
use Illuminate\Support\ServiceProvider;

class DanfseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/danfse-php.php', 'danfse-php');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/danfse-php.php' => $this->app->configPath('danfse-php.php'),
            ], 'danfse-php-config');

            $this->commands([
                DanfseCommand::class,
            ]);
        }
    }
}
