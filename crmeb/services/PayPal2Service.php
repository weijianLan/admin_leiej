<?php

namespace crmeb\services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use think\facade\Log;

class PayPal2Service
{
    protected $client;
    protected $clientId;
    protected $clientSecret;
    protected $isLive;

    /**
     * OrdersV2Service constructor.
     * @param string $clientId
     * @param string $clientSecret
     * @param bool $isLive true=生产环境，false=sandbox
     */
    public function __construct(string $clientId, string $clientSecret, bool $isLive = true)
    {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->isLive = $isLive;

        $baseUri = $isLive ? 'https://api.paypal.com' : 'https://api-m.sandbox.paypal.com';
        $this->client = new Client([
            'base_uri' => $baseUri,
            'timeout' => 30.0,
            'headers' => [
                'User-Agent' => 'LEIEJ-PayPal/1.0',//CRMEB-PayPal/1.0
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ]
        ]);
    }

    /**
     * 获取 Access Token
     * @return string|null
     * @throws GuzzleException
     */
    public function getAccessToken(): ?string
    {
        $response = $this->client->post('/v1/oauth2/token', [
            'auth' => [$this->clientId, $this->clientSecret],
            'form_params' => ['grant_type' => 'client_credentials']
        ]);
        $data = json_decode($response->getBody(), true);
        return $data['access_token'] ?? null;
    }

    /**
     * 捕获已批准的订单（对应原来的 execute）
     * @param string $orderId PayPal 返回的 Order ID（V2 中即 token）
     * @return array|null 成功返回订单详情，失败返回 null
     * @throws GuzzleException
     */
    public function captureOrder(string $orderId): ?array
    {
        $accessToken = $this->getAccessToken();
        $date = date('Y-m');
        $logDir = "PayLog/";
        if (!$accessToken) {
            $info = 'PayPal V2: 获取 Access Token 失败';
            if (!is_dir($logDir)) mkdir($logDir, 0755, true);
            file_put_contents($logDir . "paypal_error_$date.txt", date("Y-m-d H:i:s") . ' : ' . $info . "\r\n", FILE_APPEND);
            return null;
        }

        $response = $this->client->post("/v2/checkout/orders/{$orderId}/capture", [
            'headers' => ['Authorization' => 'Bearer ' . $accessToken],
            'json' => new \stdClass()
        ]);

        $body = json_decode($response->getBody(), true);
        if (in_array($response->getStatusCode(), [200, 201]) && isset($body['status']) && $body['status'] === 'COMPLETED') {
            return $body;
        }

        $info = json_encode(['PayPal V2: 捕获订单失败', ['orderId' => $orderId, 'response' => $body]]);
        if (!is_dir($logDir)) mkdir($logDir, 0755, true);
        file_put_contents($logDir . "paypal_error_$date.txt", date("Y-m-d H:i:s") . ' : ' . $info . "\r\n", FILE_APPEND);

        return null;
    }

    /**
     * 查询订单状态
     * @param string $orderId
     * @return array|null
     * @throws GuzzleException
     */
    public function getOrder(string $orderId): ?array
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) return null;

        $response = $this->client->get("/v2/checkout/orders/{$orderId}", [
            'headers' => ['Authorization' => 'Bearer ' . $accessToken]
        ]);

        if ($response->getStatusCode() === 200) {
            return json_decode($response->getBody(), true);
        }
        return null;
    }

    /**
     * 退款（V2 退款接口）
     * @param string $captureId 捕获ID（支付成功后从 capture 结果中获取）
     * @param float $amount 退款金额
     * @param string $currency 货币代码（默认 MXN）
     * @return array|null 退款结果
     * @throws GuzzleException
     */
    public function refundCapture(string $captureId, float $amount, string $currency = 'MXN'): ?array
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) return null;

        $payload = [
            'amount' => [
                'value' => number_format($amount, 2, '.', ''),
                'currency_code' => $currency
            ]
        ];

        $response = $this->client->post("/v2/payments/captures/{$captureId}/refund", [
            'headers' => ['Authorization' => 'Bearer ' . $accessToken],
            'json' => $payload
        ]);

        $body = json_decode($response->getBody(), true);
        if ($response->getStatusCode() === 201 && isset($body['status']) && $body['status'] === 'COMPLETED') {
            return $body;
        }

        Log::error('PayPal V2 退款失败', ['captureId' => $captureId, 'response' => $body]);
        return null;
    }

    /**
     * 创建 V2 订单（替代原来的 webPayment）
     * @param float $total 总金额
     * @param string $invoiceNumber 商户订单号（如 group_order_sn）
     * @param string $returnUrl 支付成功后的同步跳转地址
     * @param string $cancelUrl 支付取消后的同步跳转地址
     * @param array $items 商品明细（可选）
     * @return string|null 返回 approval_url，用户需重定向至此
     * @throws GuzzleException
     */
    public function createOrder(float $total, string $invoiceNumber, string $returnUrl, string $cancelUrl, array $items = []): ?string
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return null;
        }

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => $invoiceNumber,
                    'amount' => [
                        'currency_code' => 'MXN',
                        'value' => number_format($total, 2, '.', ''),
                        'breakdown' => [
                            'item_total' => [
                                'currency_code' => 'MXN',
                                'value' => number_format($total, 2, '.', ''),
                            ]
                        ]
                    ],
                    'invoice_id' => $invoiceNumber,
                ]
            ],
            'application_context' => [
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
                'brand_name' => 'LEIEJ',
                'landing_page' => 'BILLING',
                'user_action' => 'PAY_NOW',
            ]
        ];

        if (!empty($items)) {
            $payload['purchase_units'][0]['items'] = $items;
            $payload['purchase_units'][0]['amount']['breakdown']['item_total']['value'] = number_format($total, 2, '.', '');
        }

        try {
            $response = $this->client->post('/v2/checkout/orders', [
                'headers' => ['Authorization' => 'Bearer ' . $accessToken],
                'json' => $payload
            ]);
        } catch (RequestException $e) {
            $paypalResponse = $e->getResponse();
            $logDir = app()->getRootPath() . 'PayLog' . DIRECTORY_SEPARATOR;
            if (!is_dir($logDir) && !mkdir($logDir, 0755, true) && !is_dir($logDir)) {
                Log::error('无法创建 PayLog 目录', ['path' => $logDir]);
            } else {
                $logData = [
                    'invoice_number' => $invoiceNumber,
                    'status_code' => $paypalResponse ? $paypalResponse->getStatusCode() : null,
                    'response' => $paypalResponse ? json_decode((string)$paypalResponse->getBody(), true) : null,
                ];
                file_put_contents(
                    $logDir . 'paypal_error_' . date('Y-m') . '.txt',
                    date('Y-m-d H:i:s') . ' : ' . json_encode($logData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
                    FILE_APPEND | LOCK_EX
                );
            }
            throw $e;
        }

        $data = json_decode($response->getBody(), true);
        if ($response->getStatusCode() === 201 && isset($data['links'])) {
            foreach ($data['links'] as $link) {
                if ($link['rel'] === 'approve') {
                    return $link['href'];
                }
            }
        }
        return null;
    }
}