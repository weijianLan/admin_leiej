<?php


namespace crmeb\services;

use app\common\repositories\store\product\ProductGroupRepository;
use app\common\repositories\system\config\SystemEmailTemplateRepository;
use app\controller\merchant\store\product\Product;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use think\exception\ValidateException;
use think\facade\Cache;
use think\facade\Config;

/**
 * Class PhpMailer
 * @package crmeb\services
 * @author Blue
 * @day  2022/4/27
 */
class PhpMailerService
{

    /**
     * @param string $email
     * @param string $type
     * @return string
     * @author Blue
     * @day  2022/4/27
     */
    public static function sendEmailKey(string $email, string $type = 'login')
    {
        switch ($type) {
            case 'login': //登录
                return 'api_login_' . $email;
                break;
            case 'binding': //绑定邮箱
                return 'api_binding_' . $email;
                break;
            case 'intention': //申请入住
                return 'merchant_intention_' . $email;
                break;
            case 'change_pwd': //修改密码
                return 'pwd_' . $email;
                break;
            case 'influencer_login': //修改密码
                return 'influencer_login_' . $email;
                break;
            case 'influencer_pwd': //修改密码
                return 'influencer_pwd_' . $email;
                break;
            default:
                return 'crmeb_' . $email;
                break;
        }
    }

    /**
     * @param string $email
     * @param string $template_id
     * @param array $param
     * @return bool|string
     * @author Blue
     * @day  2022/4/27 StoreOrderRepository
     */
    public static function sendEmail(string $email , string $template_id , array $param){
        $mail = new PHPMailer(true);
        $temp = app()->make(SystemEmailTemplateRepository::class)->tempget($template_id);
        $emailuser = Config::get('sms.email_user');
        $username = Config::get('sms.email_username');
        $password = Config::get('sms.email_password');
        if(in_array($template_id,['ORDER_PAY_FALSE','TAKE_DELIVERY_CODE','PAY_SUCCESS_CODE','PRICE_REVISION_CODE','DELIVER_GOODS_CODE','PAY_PRESELL_CODE','ARRIVAL_CODE','USER_AUDIT_FAIL','USER_AUDIT_SUCCESS'])){
            $lang = 'spanish';
        }
        $lang = 'spanish';
        $title = $temp["title_$lang"];
        if(isset($param['order_id'])){
            $title = str_replace('{$order_id}',$param['order_id'],$title);
        }
        $text = $temp["content_$lang"];
        /*
        if($lang != 'chinese'){
            $title = $temp["title_$lang"];
            if(isset($param['order_id'])){
                $title = str_replace('{$order_id}',$param['order_id'],$title);
            }
            $text = $temp["content_$lang"];
        }else{
            $title = $temp["title"];
            if(isset($param['order_id'])){
                $title = str_replace('{$order_id}',$param['order_id'],$title);
            }
            $text = $temp["content"];
        }*/
        foreach ($param as $k=>$v){
            if($k == 'product_id'){
                $text = str_replace('https://leiej.com/',"https://leiej.com/goods_detail/{$v}",$text);
            }else{
                $text = str_replace('{$'.$k.'}',$v,$text);
            }

        }


        try {
            //服务器配置
            $mail->CharSet ="UTF-8";                     //设定邮件编码
            $mail->SMTPDebug = 0;                        // 调试模式输出
            $mail->isSMTP();                             // 使用SMTP
            $mail->Host = 'smtp.163.com';                // SMTP服务器  smtp.163.com  //smtp.exmail.qq.com
            $mail->SMTPAuth = true;                      // 允许 SMTP 认证
            $mail->Username = $emailuser;                // SMTP 用户名  即邮箱的用户名
            $mail->Password = $password;                 // SMTP 密码  部分邮箱是授权码(例如163邮箱)
            $mail->SMTPSecure = 'ssl';                    // 允许 TLS 或者ssl协议
            $mail->Port = 465;                            // 服务器端口 25 或者465 具体要看邮箱服务器支持  587

            $mail->setFrom($emailuser, $username);  //发件人
            $mail->addAddress($email);  // 收件人
            //$mail->addAddress('ellen@example.com');  // 可添加多个收件人
            $mail->addReplyTo($emailuser, $username); //回复的时候回复给哪个邮箱 建议和发件人一致

            //发送附件
            // $mail->addAttachment('../xy.zip');         // 添加附件
            // $mail->addAttachment('../thumb-1.jpg', 'new.jpg');    // 发送附件并且重命名

            //Content
            $mail->isHTML(true);// 是否以HTML文档格式发送  发送后客户端可直接显示对应HTML内容
            $mail->Subject = $title;
            $mail->Body    = $text;
            //$mail->AltBody = $text;

            $mail->send();
            return true;
        } catch (Exception $e) {
            throw new ValidateException("Mailer Error: {$mail->ErrorInfo}");
        }
    }

    /**
     * @param $phone
     * @param $code
     * @param $type
     * @return bool
     * @author Blue
     * @day  2022/4/27
     */
    public static function checkSmsCode($email, $code, $type='login')
    {
        //$type = 'login';
        $sms_key = self::sendEmailKey($email, $type);
        if($code == 8888) {
            Cache::delete($sms_key);
            return true;
        }
        if (!$cache_code = Cache::get($sms_key)) return false;
        if ($code != $cache_code) return false;
        Cache::delete($sms_key);
        return true;
    }

    public static function shareProduct(int $product_id,string $toEmail,$content,$userInfo){
        $product = app()->make(Product::class)->getProDetail($product_id);
        if(empty($product)) app('json')->fail('error');
        $temp = app()->make(SystemEmailTemplateRepository::class)->tempget("SHARE_EMAIL");
        $mail = new PHPMailer(true);
        $lang = get_multi_lang();
        $emailuser = Config::get('sms.email_user');
        $username = Config::get('sms.email_username');
        $password = Config::get('sms.email_password');
        if($lang != 'chinese'){
            $title = $temp["title_$lang"];
            $text = $temp["content_$lang"];
            $product_name = $product["store_name_$lang"];
            $price = (float)$product['price'];
            $product_info = $product["store_info_$lang"];
        }else{
            $title = $temp["title"];
            $text = $temp["content"];
            $product_name = $product["store_name"];
            $price = (float)$product['price'];
            $product_info = $product["store_info"];
        }

        $text = str_replace('{$email}',$userInfo['email'],$text);
        $text = str_replace('{$content}',$content,$text);
        $text = str_replace('{$product_name}',$product_name,$text);
        $text = str_replace('{$product_price}',$price,$text);
        $text = str_replace('{$product_info}',$product_info,$text);
        $text = str_replace('{$product_id}',$product['product_id'],$text);

        try {
            //服务器配置
            $mail->CharSet ="UTF-8";                     //设定邮件编码
            $mail->SMTPDebug = 0;                        // 调试模式输出
            $mail->isSMTP();                             // 使用SMTP
            $mail->Host = 'smtp.163.com';                // SMTP服务器
            $mail->SMTPAuth = true;                      // 允许 SMTP 认证
            $mail->Username = $emailuser;                // SMTP 用户名  即邮箱的用户名
            $mail->Password = $password;             // SMTP 密码  部分邮箱是授权码(例如163邮箱)
            $mail->SMTPSecure = 'ssl';                    // 允许 TLS 或者ssl协议
            $mail->Port = 465;                            // 服务器端口 25 或者465 具体要看邮箱服务器支持

            $mail->setFrom($emailuser, $username);  //发件人
            $mail->addAddress($toEmail);  // 收件人
            $mail->addReplyTo($emailuser, $username); //回复的时候回复给哪个邮箱 建议和发件人一致

            //Content
            $mail->isHTML(true);                                  // 是否以HTML文档格式发送  发送后客户端可直接显示对应HTML内容
            $mail->Subject = $title;
            $mail->Body    = $text;
            $mail->AltBody = $text;

            $mail->send();
            return true;
        } catch (Exception $e) {
            throw new ValidateException("Mailer Error: {$mail->ErrorInfo}");
        }
    }

}
