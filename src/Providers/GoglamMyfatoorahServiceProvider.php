<?php

namespace Botble\GoglamMyfatoorah\Providers;

use Botble\Base\Traits\LoadAndPublishDataTrait;
use Illuminate\Support\ServiceProvider;

class GoglamMyfatoorahServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;
    
    public function boot(): void
    {
        if (! is_plugin_active('payment')) {
            return;
        }

        // Publish plugin public assets
        $this->publishes([
            __DIR__ . '/../../public' => public_path('vendor/goglam-myfatoorah'),
        ], 'goglam-myfatoorah-public');

        $this->setNamespace('plugins/goglam-myfatoorah')
            ->loadHelpers()
            ->loadRoutes()
            ->loadAndPublishViews()
            ->publishAssets();

        $this->app->register(HookServiceProvider::class);
    }

}
