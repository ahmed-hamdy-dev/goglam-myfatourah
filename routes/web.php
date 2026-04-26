<?php

use Botble\Base\Facades\AdminHelper;
use Botble\GoglamMyfatoorah\Http\Controllers\GoglamMyfatoorahController;
use Illuminate\Support\Facades\Route;

AdminHelper::registerRoutes(function () {
    Route::group(['prefix' => 'goglam-myfatoorahs', 'as' => 'goglam-myfatoorah.'], function () {

        Route::group(['controller' => GoglamMyfatoorahController::class, 'middleware' => ['web', 'core']], function (): void {
            Route::get('payment/goglam-myfatoorah/status', 'getCallback')->name('payments.goglam-myfatoorah.status');

            // Route::get('payment/goglam-myfatoorah/success', 'success')->name('payments.goglam-myfatoorah.success');
            // Route::get('payment/goglam-myfatoorah/failed', 'failed')->name('payments.goglam-myfatoorah.failed');
            // Route::get('payment/goglam-myfatoorah/checkout', 'paymentProcess')->name('payments.goglam-myfatoorah.process');
        });

    });
});

