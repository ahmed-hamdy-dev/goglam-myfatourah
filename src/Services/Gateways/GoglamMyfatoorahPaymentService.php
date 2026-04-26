<?php

namespace Botble\GoglamMyfatoorah\Services\Gateways;

use Botble\Payment\Models\Payment;
use Illuminate\Support\Facades\Log;
use Botble\GoglamMyfatoorah\Services\Abstracts\GoglamMyfatoorahPaymentAbstract;
use Illuminate\Support\Str;
use Botble\Payment\Enums\PaymentStatusEnum;
use Botble\Payment\Supports\PaymentHelper;

class GoglamMyfatoorahPaymentService extends GoglamMyfatoorahPaymentAbstract
{
    /**
     * Create a new payment and redirect to MyFatoorah payment page.
     *
     * @param array $data
     * @return string|null
     */
    public function makePayment(array $data): ?string
    {
        $customer_email = isset($data['address']) && isset($data['address']['email']) ? $data['address']['email'] : "";
        $items          = isset($data['products']) ? $data['products'] : [];
        $cancel_url     = $data['return_url'] ?: PaymentHelper::getCancelURL();
        $callback_url   = $data['callback_url'];

        $this->setCustomer($customer_email ?? '')
            ->setItem($items ?? [])
            ->setCurrency($data['currency'] ?? $this->getCurrency())
            ->setReturnUrl($callback_url ?? '')
            ->setCancelUrl($cancel_url ?? '');

        $description = Str::limit($data['description'], 50);
        $paymentUrl  = $this->createPayment($description ?? 'Payment');
        // dd($paymentUrl);

        if (!$paymentUrl) {
            Log::error('Failed to create MyFatoorah payment. Check logs for more details.');
        }

        return $paymentUrl;
    }

    /**
     * Handle post-payment actions such as order status update.
     *
     * @param array $data
     * @return array
     */
    public function afterMakePayment(array $data): ?string
    {
        //remove order session data
        $currentOrder = session("currentOrder");
        $currentOrder = json_decode($currentOrder);
        $chargeId     = session('myfatoorah_payment_id');

        // Log the payment
        Payment::create([
            'amount'            => $this->totalAmount,
            'currency'          => $this->getCurrency(),
            'payment_channel'   => GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME,
            'status'            => 'completed',
            'order_id'          => $currentOrder->id ?? null,
            'customer_type'     => 'Botble\Ecommerce\Models\Customer',
            // 'customer_id' => auth()->user()->id,
            'charge_id'         => $chargeId,
        ]);

        session()->forget('currentOrder');
        session()->forget('myfatoorah_payment_id');

        return $chargeId;
    }
}
