<?php

namespace Botble\GoglamMyfatoorah\Http\Requests;

use Botble\Support\Http\Requests\Request;

class GoglamMyfatoorahPaymentCallbackRequest extends Request
{
    public function rules(): array
    {
        // dd("GoglamMyfatoorahPaymentCallbackRequest", request()->all());
        return [
            'paymentId' => ['required', 'numeric'],
            'Id'        => ['required'],
        ];
    }
}
