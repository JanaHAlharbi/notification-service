<?php

namespace App\Providers;

use App\Services\Providers\ProviderManager;
use App\Services\TemplateRenderer;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ProviderManager::class);
        $this->app->singleton(TemplateRenderer::class);
    }

    public function boot(): void
    {
        //
    }
}
