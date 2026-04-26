@if (setting('payment_goglam_myfatoorah_status') == 1)
    <x-plugins-payment::payment-method
        :name="GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME"
        paymentName="Goglam MyFatoorah"
        :supportedCurrencies="(new Botble\GoglamMyfatoorah\Services\Gateways\GoglamMyfatoorahPaymentService)->supportedCurrencyCodes()"
    >
        <x-slot name="currencyNotSupportedMessage">
            <p class="mt-1 mb-0">
                {{ __('Learn more') }}:
                {{ Html::link('https://developer.paypal.com/docs/api/reference/currency-codes', attributes: ['target' => '_blank', 'rel' => 'nofollow']) }}.
            </p>
        </x-slot>
    </x-plugins-payment::payment-method>
@endif
