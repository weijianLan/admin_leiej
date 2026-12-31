<?php


namespace crmeb\services;



use MercadoPago\Card;
use MercadoPago\Entity;
use MercadoPago\Item;
use MercadoPago\Payment;
use MercadoPago\Preference;
use MercadoPago\Refund;
use MercadoPago\SDK;
use MercadoPago\Customer;
use phpDocumentor\Reflection\Types\Self_;

class MercadoService
{

//    const publicKey = 'APP_USR-208d1650-3599-482f-b14b-64f1165f4be2';
//    const accessToken = 'APP_USR-3052351748531551-072722-61097f3a9e66b48c6a43e4e057b54ec3-1130131174';
//    const cardToken = 'oHF7YkJchmiA8HyRA5AwGNc4Qlqjmp2I';
    const publicKey = 'APP_USR-fb328157-3fe8-47dd-b3f8-bbcde26f18da'; //LEIEJTECHNOLOGY
    const accessToken = 'APP_USR-6489609390461005-090108-e72429c31d6b314c543f762f93f00a0b-1393945416';
    const cardToken = 'eMjGsu4UZDHUHeqKGO6S3RbNAQoiiRCg';
//    const Currency = 'USD';
    const Currency = 'MEX';
    const Clave_secreta = '3007091ce1466943b91afbabfbe0a00ebdd86aea38e9795ff02394416cf717d0';
//    const accept_url = ;//返回地址


    //创建Mercado支付
    public static function create($user,$order_sn,$pay_price,$options){
        $return_url = input('return_url');
        SDK::setAccessToken(self::accessToken);   //YOUR_ACCESS_TOKEN    Either Production or SandBox AccessToken
        $preference = new Preference();
        $item = new Item();
        $item->title = $options;  //商品名称
        $item->category_id = 'electronics';
        $item->quantity = 1;
        $item->currency_id = self::Currency;
        $item->unit_price = (float)$pay_price;
        $preference->items = array($item);
        $preference->external_reference = $order_sn;
        $preference->back_urls = array(
            "success" => env('APP.DOMAIN') . "api/notice/mercado_pay?success=true&orderId=$order_sn&return_url=$return_url",
            "failure" => env('APP.DOMAIN') . "api/notice/mercado_pay?success=false&orderId=$order_sn&return_url=$return_url",
            "pending" => env('APP.DOMAIN') . "api/notice/mercado_pay?success=false&orderId=$order_sn&return_url=$return_url"
        );
        $preference->auto_return = "approved";
        $success = $preference->save();
        if($success) return $preference->init_point;
        return false;
    }

    //取消Mercado支付订单
    public static function cancel($payment_id,float $price = 0){
//        SDK::setAccessToken(self::accessToken);
//        $preference = new Refund();
//        $preference->payment_id = $payment_id;
//        $preference->amount = (float)$price;
//        $success = $preference->save();
//        if($preference->error == null ) return true;
//        return false;

        $url = "https://api.mercadopago.com/v1/payments/$payment_id/refunds";
        $headers = [
            "Authorization: Bearer " . self::accessToken,
            "Content-Type: application/json",
            "X-Idempotency-Key: " . uniqid() // 防止重复退款
        ];
        $data = [];
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => !empty($data) ? json_encode($data) : null,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 20
        ]);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        // 4. 处理响应
        if ($http_code == 201) {
            $response_data = json_decode($response, true);
            $refund_id = $response_data['id'];
            return "退款成功！退款ID: " . $refund_id;
        } else {
            return "退款失败！错误信息：".$response;
        }
    }

    public static function checkPayment($order_sn) {
        $url = "https://api.mercadopago.com/v1/payments/search?external_reference=$order_sn";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer ".self::accessToken
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200) {
            $searchData = json_decode($response, true);
            return $searchData['results'][0] ?? null; // 返回最新一条支付记录
        } else {
            return null;
            //return ["error" => "API请求失败，HTTP状态码: $httpCode"];
        }
    }
}

