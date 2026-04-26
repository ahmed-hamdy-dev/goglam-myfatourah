<?php

namespace Botble\GoglamMyfatoorah\Services\Abstracts;

use Botble\Payment\Models\Payment;
use Botble\Payment\Services\Traits\PaymentErrorTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Botble\Base\Http\Responses\BaseHttpResponse;

abstract class GoglamMyfatoorahPaymentAbstract
{
    use PaymentErrorTrait;

    protected array $itemList = [];

    protected string $paymentCurrency;

    protected float $totalAmount;

    protected string $returnUrl;

    protected string $cancelUrl;

    protected string $transactionDescription;

    protected string $customer;

    protected bool $supportRefundOnline;

    protected BaseHttpResponse $response;

    public function __construct()
    {
        $this->paymentCurrency = config('plugins.payment.payment.currency');
        $this->totalAmount = 0;
        $this->supportRefundOnline = true;
    }

    public function getSupportRefundOnline(): bool
    {
        return $this->supportRefundOnline;
    }

    public function setCurrency(string $currency): self
    {
        $this->paymentCurrency = $currency;

        return $this;
    }

    public function getCurrency(): string
    {
        return $this->paymentCurrency;
    }

    public function getCustomer(): string
    {
        return $this->customer;
    }

    public function setCustomer(string $customer): self
    {
        $this->customer = $customer;

        return $this;
    }

    public function setItem(array $itemData): self
    {
        if (count($itemData) === count($itemData, COUNT_RECURSIVE)) {
            $itemData = [$itemData];
        }

        foreach ($itemData as $data) {
            $amount = $data['price'] * $data['qty'];

            $item = [
                'ItemName' => $data['name'],
                'Quantity' => $data['qty'],
                'UnitPrice' => $data['price'],
            ];

            if ($description = Arr::get($data, 'description')) {
                $item['Description'] = $description;
            }

            $this->itemList[] = $item;
            $this->totalAmount += $amount;
        }

        $this->totalAmount = round($this->totalAmount, 2);

        return $this;
    }

    public function setReturnUrl(string $url): self
    {
        $this->returnUrl = $url;

        return $this;
    }

    public function setCancelUrl(string $url): self
    {
        $this->cancelUrl = $url;

        return $this;
    }

    public function buildRequestBody(): array
    {
        // dd("Customer", request()->all(), $this->itemList, request()->input("address"));
        $customer_data = request()->input("address");

        //Get order data
        $checkoutToken  = request()->input("checkout-token");
        $dbOrder        = \Botble\Ecommerce\Models\Order::where("token", $checkoutToken)->first();
        $order          = new \stdClass();
        $order->id      = $dbOrder->id;
        $order->code    = $dbOrder->code;
        $order->status  = $dbOrder->status;
        $order->amount  = $dbOrder->sub_total;
        $order->description = $dbOrder->description;
        $order->token       = $dbOrder->token;
        $order              = json_encode($order);
        session(['currentOrder' => $order]);

        return [
            "CustomerName"          => $customer_data['name'],
            "NotificationOption"    => "LNK",
            // "MobileCountryCode"  => "965",
            "CustomerMobile"        => $customer_data['phone'],
            "CustomerEmail"         => $this->customer,
            "InvoiceValue"          => $this->totalAmount,
            "DisplayCurrencyIso"    => $this->paymentCurrency,
            "CallBackUrl"           => $this->returnUrl,
            "ErrorUrl"              => $this->cancelUrl ?: $this->returnUrl,
            "Language"              => "en",
            "CustomerReference"     => "noshipping-nosupplier",
            "CustomerAddress"       => [
                "Block"                 => $customer_data['city'],
                "Street"                => $customer_data['address'],
                "HouseBuildingNo"       => $customer_data['address'],
                "Address"               => $customer_data['address'],
                "AddressInstructions"   => $customer_data['address'],
            ],
            "InvoiceItems" => $this->itemList
        ];

    }

    public function createPayment(string $transactionDescription): string|null|bool
    {
        $this->transactionDescription = $transactionDescription;

        try {
            do_action(
                'payment_before_making_api_request', 
                GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME, 
                $this->buildRequestBody()
            );
            // Call API with your client and get a response for your call
            $response = $this->buildRequest('POST', '/v2/SendPayment', $this->buildRequestBody());
            $data     = $response->getData(true);
            do_action(
                'payment_after_api_response', 
                GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME, 
                (array) $data
            );

            // dd(
            //     "create_payment", 
            //     $data['status'],//400
            //     $data['data']['Message'],//"Invalid data"
            //     $data['data']['ValidationErrors'][0]['Error'],//"The field CustomerMobile must be a string with a maximum length of 11."

            // );
            if ( isset($data['success']) && $data['success'] = false && $data['status'] != 200 ) {
                return false;
            }

            //Get Response Data
            if ( isset($data['success']) && $data['success'] = true && $data['status'] = 200 ) {
                $responseData   = $data['data']['Data'];
                $message        = $data['data']['Message'] ?? "";
                $paymentUrl     = $responseData['InvoiceURL'] ?? null;
                $InvoiceId      = $responseData['InvoiceId'] ?? null;

                if ($paymentUrl && $InvoiceId) {
                    session(['myfatoorah_payment_id' => $InvoiceId]);
        
                    return $paymentUrl;
                }
            } 

        } catch (Exception $exception) {
            do_action(
                'payment_after_api_response', 
                GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME, 
                (array) $exception);

            $this->setErrorMessageAndLogging($exception, 1);

            return false;
        }

        session()->forget('myfatoorah_payment_id');

        return null;
    }

    public function getPaymentStatus(Request $request)
    {
        $paymentId = session('myfatoorah_payment_id');

        if (!$paymentId) {
            return false;
        }
        // do_action('payment_before_making_api_request', GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME, $this->buildRequestBody());

        $apiUrl = setting('myfatoorah_api_url', env('MYFATOORAH_BASE_URL'));
        $apiKey = setting('myfatoorah_api_key', env('MYFATOORAH_API_KEY'));
        $headers = [
            'accept'       => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => "Bearer " . $apiKey,
        ];
        $type = 'json';
        $response = Http::withHeaders($headers)
            ->send("POST", $apiUrl . '/v2/GetPaymentStatus', [
                $type => [
                    'Key' => session('myfatoorah_payment_id'),
                    'KeyType' => 'InvoiceId',
                ]
            ]);

        $data = $response->json();
        // dd(
        //     "getPaymentStatusxzzz", 
        //     $data,
        //     $data['IsSuccess'],
        //     isset($data['IsSuccess']),
        //     ( isset($data['IsSuccess']) && $data['IsSuccess'] = true ),
        //     $data['Data'],
        //     $data['Message'],
        //     $data['Data']['InvoiceId'],
        //     $data['Data']['InvoiceStatus']
        // );
        // do_action('payment_after_api_response', GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME, (array) $data);


        if ( isset($data['IsSuccess']) && $data['IsSuccess'] = true ) {
            $responseData = $data['Data'];
            $message = $data['Message'] ?? "";
            $status = $responseData['InvoiceStatus'];
            $InvoiceId = $responseData['InvoiceId'] ?? null;

            if ($status === 'Paid') {
                return $status;
            }
        } 

        return false;
    }

    public function getPaymentDetails(string $paymentId): bool|HttpResponse
    {
        try {
            // do_action('payment_before_making_api_request', GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME, $this->buildRequestBody());

            $response = $this->buildRequest('POST', '/v2/GetPaymentStatus', [
                'Key' => $paymentId,
                'KeyType' => 'InvoiceId',
            ]);
            $data = $response->getData(true);
            return $data;

            // do_action('payment_after_api_response', GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME, $data, (array) $data);
        } catch (Exception $exception) {
            $this->setErrorMessageAndLogging($exception, 1);

            return false;
        }

        return $response;
    }

    public function refundOrder(string $paymentId, float|int|string $totalAmount): array
    {
        try {
            $response = $this->buildRequest('POST', '/v2/Refund', [
                'Key'       => $paymentId,
                'KeyType'   => 'InvoiceId',
                'Amount'    => round((float)$totalAmount, 2),
                "ServiceChargeOnCustomer"   => false,
                "Comment"                   => "",
                "AmountDeductedFromSupplier"=> 0,
            ]);
            $data = $response->getData(true);
            if ( isset($data['IsSuccess']) && $data['IsSuccess'] = true ) {
                $responseData = $data['data']['Data'];
                $message = $data['data']['Message'] ?? "";

                $key        = $responseData['Key'] ?? null;
                $RefundId   = $responseData['RefundId'] ?? null;
                $RefundReference = $responseData['RefundReference'] ?? null;
                $RefundInvoiceId = $responseData['RefundInvoiceId'] ?? null;
                $Comment         = $responseData['Comment'] ?? null;

                return [
                    'error' => false,
                    'status' => trans('plugins/payment::payment.refund_success'),
                    'data' => $responseData,
                ];

            } 

        } catch (Exception $exception) {
            $this->setErrorMessageAndLogging($exception, 1);
        }

        return [
            'error' => true,
            'message' => trans('plugins/payment::payment.refund_failed'),
        ];
    }

    public function execute(array $data)
    {
        try {
            return $this->makePayment($data);
        } catch (Exception $exception) {
            $this->setErrorMessageAndLogging($exception, 1);

            return false;
        }
    }

    public function isSupportedDecimals(): bool
    {
        return ! in_array($this->getCurrency(), [
            'BIF',
            'CLP',
            'DJF',
            'GNF',
            'JPY',
            'KMF',
            'KRW',
            'MGA',
            'PYG',
            'RWF',
            'VND',
            'VUV',
            'XAF',
            'XOF',
            'XPF',
        ]);
    }

    /**
     * List currencies supported https://developer.paypal.com/docs/api/reference/currency-codes/
     */
    public function supportedCurrencyCodes(): array
    {
        return [
            'SAR',
            'AUD',
            'BRL',
            'CAD',
            'CNY',
            'CZK',
            'DKK',
            'EUR',
            'HKD',
            'HUF',
            'ILS',
            'JPY',
            'MYR',
            'MXN',
            'TWD',
            'NZD',
            'NOK',
            'PHP',
            'PLN',
            'GBP',
            'RUB',
            'SGD',
            'SEK',
            'CHF',
            'THB',
            'USD',
        ];
    }

    protected function buildRequest($http_method, $url, $data = null, $type = 'json'): \Illuminate\Http\JsonResponse
    {
        $apiUrl = setting('myfatoorah_api_url', env('MYFATOORAH_BASE_URL'));
        $apiKey = setting('myfatoorah_api_key', env('MYFATOORAH_API_KEY'));
        $headers = [
            'accept'       => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => "Bearer " . $apiKey,
        ];

        try {
            $response = Http::withHeaders($headers)
                ->send($http_method, $apiUrl . $url, [
                    $type => $data
                ]);
            
                return response()->json([
                    'success'   => $response->successful(),
                    'status'    => $response->status(),
                    'data'      => $response->json()
                ], $response->status());
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'status'  => 500,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    abstract public function makePayment(array $data);

    abstract public function afterMakePayment(array $data);
}
