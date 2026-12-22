<?php

namespace Stepanenko3\Moderation;

use Illuminate\Support\ServiceProvider;

class ModerationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The defaults apply without publishing the config.
        $this->mergeConfigFrom(__DIR__ . '/config/moderation.php', 'moderation');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/config/moderation.php' => config_path('moderation.php'),
        ], ['moderation-config', 'config']);
    }
}
