<?php


namespace crmeb\services;

use app\common\repositories\store\order\StoreGroupOrderRepository;
use app\common\repositories\user\UserRechargeRepository;
use App\Models\PaymentRecord;
use App\Vendor\BLog;
use Illuminate\Http\Request;
use PayPal\Api\Amount;
use PayPal\Api\Details;
use PayPal\Api\Item;
use PayPal\Api\ItemList;
use PayPal\Api\Payer;
use PayPal\Api\Payment;
use PayPal\Api\RedirectUrls;
use PayPal\Api\Refund;
use PayPal\Api\ShippingAddress;
use PayPal\Api\Transaction;
use PayPal\Api\ExecutePayment;
use PayPal\Api\PaymentExecution;
use PayPal\Common\PayPalModel;
use PayPal\Exception\PayPalConnectionException;
use PayPal\Api\Sale;
use PayPal\Rest\ApiContext;
use PayPal\Auth\OAuthTokenCredential;
use think\exception\ValidateException;
use function AlibabaCloud\Client\json;


class PayPalService
{

    const clientId = 'AYVTGW3AZ8TQ0lHYIqF30d4H_JQJutZ2jKiM5rDG1g6x9Oba6sK7t6ehiG44jN6i83CfXp4cmygdIj';
    const clientSecret = 'EL7A3x9xrE2UHhsCIRzK2qB4li0g1LeqNG6ixIgml2_0PKXyV9AtHRBVnW3rnzk3rBN57juRt4YXt5Y-';
//    const Currency = 'USD';//币种
    const Currency = 'MXN';
//    const accept_url = ;//返回地址

    public $PayPal;

    protected $config;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->PayPal = new ApiContext(
            new OAuthTokenCredential(
                $config['paypal_client_id'],
                $config['paypal_secret']
            )
        );
        //开线上用这里
        $this->PayPal->setConfig([
            'mode' => 'live',
        ]);
    }

    public static function create()
    {
        return new self(self::getConfig());
    }

    public static function getConfig()
    {
        $config = systemConfig(['paypal_open','paypal_secret','paypal_client_id']);

        if (!$config['paypal_open']) throw new ValidateException('PayPal支付未开启');
        return $config;
    }

    /**
     * @param
     * $product 商品
     * $price 价钱
     * $shipping 运费
     * $description 描述内容
     */
    public function webPayment($order, $price, $body)
    {
        // 原来的地址拆分逻辑保留
        $addr = explode('--', $body['user_address']);
        $addr[6] = $addr[6] ?? 'Ciudad de Mexico';
        $addr[5] = $addr[5] ?? 'Cuauhtemoc';
        $addr[4] = $addr[4] ?? '06080';

        $product = 'LEIEJ';
        $description = 'OrderPay';
        $shipping = 0;
        $total = $price + $shipping;

        $return_url = input('return_url');
        $cancel_url = input('return_url'); // 取消也返回同一地址，可自定义

        // 构建商品项（可选）
        $items = [
            [
                'name' => $product,
                'description' => $description,
                'quantity' => '1',
                'unit_amount' => [
                    'currency_code' => self::Currency,
                    'value' => number_format($price, 2, '.', ''),
                ],
            ]
        ];

        // 调用 V2 服务创建订单
        $config = self::getConfig();
        $v2Service = new \crmeb\services\PayPal2Service(
            $config['paypal_client_id'],
            $config['paypal_secret'],
            true   // 线上环境，沙盒请改为 false
        );

        $approvalUrl = $v2Service->createOrder(
            $total,
            $order,   // invoice_number 使用订单号
            env('APP.DOMAIN') . "api/notice/paypal_pay?success=true&orderId=$order&return_url=$return_url",
            env('APP.DOMAIN') . "api/notice/paypal_pay?success=false&orderId=$order&return_url=$return_url",
            $items
        );

        if (!$approvalUrl) {
            throw new \Exception('PayPal Create Order Error');
        }

        return $approvalUrl;

        //$addr = preg_split('/(?=[A-Z])/', $body['user_address']);
        $addr = explode('--',$body['user_address']);
        $addr[6] = $addr ? $addr[6] : 'Ciudad de Mexico';
        $addr[5] = $addr ? $addr[5] : 'Cuauhtemoc';
        $addr[4] = $addr ? $addr[4] : '06080';
        //业务逻辑：生成订单表
        $product = 'LEIEJ';
        $description = 'OrderPay';
        $paypal = $this->PayPal;
        $shipping = 0;
        $total = $price + $shipping;//总价
        $return_url = input('return_url');
        $payer = new Payer();
        $payer->setPaymentMethod('paypal');
        $item = new Item();
        $item->setName($product)
//            ->setName($product)
            ->setCurrency(self::Currency)
            ->setQuantity(1)
            ->setPrice($price);

        $itemList = new ItemList();
        $itemList->setItems([$item]);

        $details = new Details();
        $details->setShipping($shipping)->setSubtotal($price);

        $amount = new Amount();
        $amount->setCurrency(self::Currency)->setTotal($total)->setDetails($details);

        $transaction = new Transaction();
        $transaction->setAmount($amount)->setItemList($itemList)->setDescription($description)->setInvoiceNumber(uniqid());

        $redirectUrls = new RedirectUrls();

        $redirectUrls->setReturnUrl(env('APP.DOMAIN') . "api/notice/paypal_pay?success=true&orderId=$order&return_url=$return_url")
            ->setCancelUrl(env('APP.DOMAIN') . "api/notice/paypal_pay?success=false&orderId=$order&return_url=$return_url");
        $payment = new Payment();
        $payment->setIntent('sale')->setPayer($payer)->setRedirectUrls($redirectUrls)->setTransactions([$transaction]);

        $address = new ShippingAddress();
        $address->setRecipientName($body['real_name'])
            ->setLine1($body['user_address'])
            ->setCity($addr[6])
            ->setState($addr[5])
            ->setPhone($body['user_phone'])
            ->setPostalCode($addr[4])
            ->setCountryCode('MX');
        $itemList->setShippingAddress($address);
        try {
            $payment->create($paypal);
        } catch (PayPalConnectionException $e) {
            return $e->getData();
        }

        $approvalUrl = $payment->getApprovalLink();
        return $approvalUrl;
    }

    public function returnMoney(string $payment_id = "6ES735041F9670900", float $price = 0)
    {
        $config = $this->config;
        $date = date('Y-m');
        $logDir = "PayLog/";
        if (!is_dir($logDir)) mkdir($logDir, 0755, true);
        try {
            // 使用 V2 服务
            $v2Service = new \crmeb\services\PayPal2Service(
                $config['paypal_client_id'],
                $config['paypal_secret'],
                true   // 线上环境，如需沙盒改为 false
            );

            $refundResult = $v2Service->refundCapture($payment_id, $price, 'MXN');
            if ($refundResult && isset($refundResult['status']) && $refundResult['status'] === 'COMPLETED') {
                file_put_contents($logDir . "paypal_refund_$date.txt", date("Y-m-d H:i:s") . ' : ' . $payment_id.'退款成功' . "\r\n", FILE_APPEND);
                return 'success';
            } else {
                // 退款失败或状态不是 completed
                file_put_contents($logDir . "paypal_refund_$date.txt", date("Y-m-d H:i:s") . ' : ' . $payment_id.'退款失败或状态不是 completed' . "\r\n", FILE_APPEND);
                return 'false';
            }
        } catch (\Exception $exception) {
            // 返回异常信息（与原方法一致）
            $info = json_decode(json_encode([
                'message' => $exception->getMessage(),
                'code' => $exception->getCode(),
                'state' => $exception->getMessage(),
                'data' => $exception->getData() ?? null
            ]));
            file_put_contents($logDir . "paypal_refund_$date.txt", date("Y-m-d H:i:s") . ' : ' . $info . "\r\n", FILE_APPEND);
            return $info;
        }
    }

    public function isHTTPS()
    {
        if (defined('HTTPS') && HTTPS) return true;
        if (!isset($_SERVER)) return FALSE;
        if (!isset($_SERVER['HTTPS'])) return FALSE;
        if ($_SERVER['HTTPS'] === 1) {  //Apache
            return TRUE;
        } elseif ($_SERVER['HTTPS'] === 'on') { //IIS
            return TRUE;
        } elseif ($_SERVER['SERVER_PORT'] == 443) { //其他
            return TRUE;
        }
        return FALSE;
    }

    /**
     * 回调
     * @param Request $request
     * @return void
     */
//    public function Callback($_GET)
//    {
//        BLog::pay("paypal 收到回调 " . json_encode($_GET));
//        //var_dump($_SERVER['HTTP_HOST']);
//
//
//        $tPaymentRecordId = $_GET['paymemtRecordID'];
//        $appOrderNO = $_GET['orderId'];
//
//        //业务逻辑，查询订单表
//
//        if (!$p) {
//            BLog::pay("回调：记录没找着：$tPaymentRecordId:$appOrderNO");
//            echo "fail";
//            return;
//        }
//
//        $success = trim($_GET['success']);
//
//        if ($success == 'false' && !isset($_GET['paymentId']) && !isset($_GET['PayerID'])) {
//            echo '取消付款';
//            BLog::pay("paypal 取消付款");
//            return;
//        }
//
//        $paymentId = trim($_GET['paymentId']);
//        $PayerID = trim($_GET['PayerID']);
//
//        if (!isset($success, $paymentId, $PayerID)) {
//            BLog::pay("paypal 支付失败");
//            echo '支付失败';
//            return;
//        }
//
//        if ((bool)$_GET['success'] === 'false') {
//            $log = '支付失败，支付ID【' . $paymentId . '】,支付人ID【' . $PayerID . '】';
//            BLog::pay("paypal 支付失败 $log");
//            echo $log;
//            return;
//        }
//
//        $payment = Payment::get($paymentId, $this->PayPal);
//
//        $execute = new PaymentExecution();
//
//        $execute->setPayerId($PayerID);
//
//        try {
//            $payment->execute($execute, $this->PayPal);
//        } catch (\Exception $e) {
//            $log = '支付失败，支付ID【' . $paymentId . '】,支付人ID【' . $PayerID . '】';
//            BLog::pay("paypal 支付失败 $log");
//            echo $log;
//            return;
//        }
//        $log = '支付成功，支付ID【' . $paymentId . '】,支付人ID【' . $PayerID . '】';
//        BLog::pay("paypal 支付失败 $log");
//        echo $log;
//
//        //业务逻辑，支付成功
//
//        //跳转支付成功后的地址，看业务
//        header("Location: **** ");
//
//        exit;
//
//    }

}

