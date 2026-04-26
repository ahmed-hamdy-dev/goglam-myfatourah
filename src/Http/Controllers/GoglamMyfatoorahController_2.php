<?php

namespace App\Http\Controllers;

use Botble\MyFatoorah\Services\MyFatoorahPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class PaymentController extends Controller
{
    protected MyFatoorahPaymentService $paymentService;

    public function __construct(MyFatoorahPaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Initiates a payment request.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function initiatePayment(Request $request)
    {
        try {
            $paymentUrl = $this->paymentService->makePayment([
                'customer_email' => $request->user()->email,
                'items' => $request->input('items'),
                'currency' => $request->input('currency', 'KWD'),
                'return_url' => route('payment.callback'),
                'cancel_url' => route('payment.cancel'),
                'description' => 'Order Payment #' . $request->input('order_id'),
            ]);

            if ($paymentUrl) {
                return redirect()->to($paymentUrl);
            }

            return back()->withErrors(['error' => 'Failed to initiate payment.']);
        } catch (\Exception $exception) {
            Log::error('Payment initiation failed: ' . $exception->getMessage());

            return back()->withErrors(['error' => 'An unexpected error occurred during payment initiation.']);
        }
    }

    /**
     * Handles the payment callback from MyFatoorah.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function handleCallback(Request $request)
    {
        try {
            $result = $this->paymentService->afterMakePayment(['request' => $request]);

            if ($result['status'] === 'success') {
                return redirect()->route('orders.index')->with('success', $result['message']);
            }

            return redirect()->route('orders.index')->withErrors(['error' => $result['message']]);
        } catch (\Exception $exception) {
            Log::error('Payment callback handling failed: ' . $exception->getMessage());

            return redirect()->route('orders.index')->withErrors(['error' => 'An unexpected error occurred while processing the payment.']);
        }
    }

    /**
     * Handles payment cancellation by the user.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function handleCancel()
    {
        return redirect()->route('orders.index')->with('error', 'Payment was cancelled by the user.');
    }
}
