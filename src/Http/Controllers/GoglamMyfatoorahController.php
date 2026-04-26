<?php

namespace Botble\GoglamMyfatoorah\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Payment\Supports\PaymentHelper;
use Illuminate\Http\Request;
use Botble\GoglamMyfatoorah\Http\Requests\GoglamMyfatoorahPaymentCallbackRequest;
use Botble\GoglamMyfatoorah\Services\Gateways\GoglamMyfatoorahPaymentService;

class GoglamMyfatoorahController extends BaseController
{
    public function getCallback(
        GoglamMyfatoorahPaymentCallbackRequest $request,
        GoglamMyfatoorahPaymentService $goglamMyfatoorahPaymentService,
        BaseHttpResponse $response
    ) {

        $status = $goglamMyfatoorahPaymentService->getPaymentStatus($request);
        // dd("getCallback", $status, PaymentHelper::getRedirectURL());

        // if ($status != "Paid") {
        //     return $response
        //         ->setError()
        //         ->setNextUrl(PaymentHelper::getCancelURL())
        //         ->withInput()
        //         ->setMessage(__('Payment failed!'));
        // }

        $goglamMyfatoorahPaymentService->afterMakePayment($request->input());

        return $response
            ->setNextUrl(PaymentHelper::getRedirectURL())
            ->setMessage(__('Checkout successfully!'));
    }


}
