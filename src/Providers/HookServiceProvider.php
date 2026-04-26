<?php
/*
Key Responsibilities of HookServiceProvider:

1- Register PayPal as a Payment Method:

    - Adds PayPal to the list of available payment methods.
    - Displays PayPal as an option on the payment settings page.

2- Handle Payment Workflow:

    - Intercepts the checkout process when PayPal is selected.
    - Validates currency support for PayPal transactions.
    - Converts unsupported currencies to USD if needed.
    - Redirects the user to PayPal's checkout page.

3- Fetch and Display Payment Details:

    - Retrieves transaction details from PayPal and displays them on the admin interface.

4- Add PayPal-Specific Settings to Payment Configuration:

    - Renders a form for managing PayPal-specific settings.
 */

namespace Botble\GoglamMyfatoorah\Providers;

use Botble\Base\Facades\Html;
use Botble\Payment\Enums\PaymentMethodEnum;
use Botble\Payment\Facades\PaymentMethods;
use Botble\GoglamMyfatoorah\Forms\GoglamMyfatoorahForm;
use Botble\GoglamMyfatoorah\Services\Gateways\GoglamMyfatoorahPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class HookServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        add_filter(PAYMENT_FILTER_ADDITIONAL_PAYMENT_METHODS, [$this, 'registerGoglamMyfatoorahMethod'], 2, 2);

        $this->app->booted(function (): void {
            add_filter(PAYMENT_FILTER_AFTER_POST_CHECKOUT, [$this, 'checkoutWithGoglamMyfatoorah'], 2, 2);
        });

        add_filter(PAYMENT_METHODS_SETTINGS_PAGE, [$this, 'addPaymentSettings'], 2);

        add_filter(BASE_FILTER_ENUM_ARRAY, function ($values, $class) {
            if ($class == PaymentMethodEnum::class) {
                $values['MYFATOORAH'] = GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME;
            }

            return $values;
        }, 2, 2);

        add_filter(BASE_FILTER_ENUM_LABEL, function ($value, $class) {
            if ($class == PaymentMethodEnum::class && $value == GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME) {
                $value = 'GoglamMyfatoorah';
            }

            return $value;
        }, 2, 2);

        add_filter(BASE_FILTER_ENUM_HTML, function ($value, $class) {
            if ($class == PaymentMethodEnum::class && $value == GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME) {
                $value = Html::tag(
                    'span',
                    PaymentMethodEnum::getLabel($value),
                    ['class' => 'label-success status-label']
                )
                    ->toHtml();
            }

            return $value;
        }, 2, 2);

        add_filter(PAYMENT_FILTER_GET_SERVICE_CLASS, function ($data, $value) {
            if ($value == GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME) {
                $data = GoglamMyfatoorahPaymentService::class;
            }

            return $data;
        }, 2, 2);

        add_filter(PAYMENT_FILTER_PAYMENT_INFO_DETAIL, function ($data, $payment) {
            if ($payment->payment_channel == GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME) {

                // dd(
                //     "PAYMENT_FILTER_PAYMENT_INFO_DETAIL", 
                //     $payment

                // );
                // \Illuminate\Support\Facades\Storage::put("myfatoorahe_response.json", json_encode([
                //     "myfatoorah_callback_response" => $request->all(),
                //     "myfatoorah_response_status" => $responseData,
                // ]));

                //Important
                $payment->charge_id = ! isset($payment->charge_id) ? 
                    isset($payment->InvoiceId) 
                        ? $payment->InvoiceId : 
                        0 
                    : $payment->charge_id;

                $paymentDetail = (new GoglamMyfatoorahPaymentService())->getPaymentDetails($payment->charge_id);

                $data = view('plugins/goglam-myfatoorah::detail', ['payment' => $paymentDetail])->render();
            }

            return $data;
        }, 2, 2);
    }

    public function addPaymentSettings(?string $settings): string
    {
        return $settings . GoglamMyfatoorahForm::create()->renderForm();
    }

    public function registerGoglamMyfatoorahMethod(?string $html, array $data): string
    {
        PaymentMethods::method(GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME, [
            'html' => view('plugins/goglam-myfatoorah::methods', $data)->render(),
        ]);

        return $html;
    }

    public function checkoutWithGoglamMyfatoorah(array $data, Request $request): array
    {
        if ($data['type'] !== GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME) {
            return $data;
        }

        $currentCurrency = get_application_currency();

        $currencyModel = $currentCurrency->replicate();

        $myFatoorahPaymentService = $this->app->make(GoglamMyfatoorahPaymentService::class);

        $supportedCurrencies = $myFatoorahPaymentService->supportedCurrencyCodes();

        $currency = strtoupper($currentCurrency->title);

        $notSupportCurrency = false;

        if (! in_array($currency, $supportedCurrencies)) {
            $notSupportCurrency = true;

            if (! $currencyModel->query()->where('title', 'USD')->exists()) {
                $data['error'] = true;
                $data['message'] = __(
                    ":name doesn't support :currency. List of currencies supported by :name: :currencies.",
                    [
                        'name' => 'Goglam MyFatoorah',
                        'currency' => $currency,
                        'currencies' => implode(', ', $supportedCurrencies),
                    ]
                );

                return $data;
            }
        }

        $paymentData = apply_filters(PAYMENT_FILTER_PAYMENT_DATA, [], $request);

        // dd(
        //     "checkoutWithGoglamMyfatoorah",
        //     $paymentData['amount']
        // );

        if ($notSupportCurrency) {
            $usdCurrency = $currencyModel->query()->where('title', 'USD')->first();

            $paymentData['currency'] = 'USD';
            if ($currentCurrency->is_default) {
                $paymentData['amount'] = $paymentData['amount'] * $usdCurrency->exchange_rate;
            } else {
                $paymentData['amount'] = format_price(
                    $paymentData['amount'] / $currentCurrency->exchange_rate,
                    $currentCurrency,
                    true
                );
            }
        }

        if (! $request->input('callback_url')) {
            $paymentData['callback_url'] = route('goglam-myfatoorah.payments.goglam-myfatoorah.status');
            // $paymentData['callback_url'] = route('goglam-myfatoorah.payments.goglam-myfatoorah.process');
        }

        $checkoutUrl = $myFatoorahPaymentService->execute($paymentData);

        if ($checkoutUrl) {
            $data['checkoutUrl'] = $checkoutUrl;
        } else {
            $data['error'] = true;
            $data['message'] = $myFatoorahPaymentService->getErrorMessage();
        }

        return $data;
    }
}
