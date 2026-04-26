<?php

namespace Botble\GoglamMyfatoorah;

use Botble\Setting\Facades\Setting;
use Botble\PluginManagement\Abstracts\PluginOperationAbstract;

class Plugin extends PluginOperationAbstract
{
    public static function remove(): void
    {
        Setting::delete([
            'payment_goglam_myfatoorah_name',
            'payment_goglam_myfatoorah_description',
            'payment_goglam_myfatoorah_client_id',
            'payment_goglam_myfatoorah_client_secret',
            'payment_goglam_myfatoorah_mode',
            'payment_goglam_myfatoorah_status',
        ]);
    }
}
