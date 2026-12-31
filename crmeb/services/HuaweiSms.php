<?php

namespace crmeb\services;


use GuzzleHttp\Client;
use think\exception\ValidateException;
use think\facade\Config as sysConfig;
use GuzzleHttp\Psr7;
use GuzzleHttp\Exception\RequestException;

/**
 * Class HuaweiSms
 * @package crmeb\services
 * @author Blue
 * @day  2022/7/4
 */
class HuaweiSms
{

    /**
     * @param string[] $args
     * @return void
     */
    public static function main(string $phone,string $template_id , array $param){
        //到货通知模板
        if($template_id == 'HUA_ARRIVAL_CODE'){
            $param['store_name'] = $param['site_name'];
            unset($param['site_name']);
        }
        $lang = '';
        if(strpos($phone,'+86') !== false || strpos($phone,'+') === false){
            //入驻通过和未通过通知模板
            if($template_id == 'HUA_APPLY_MER_SUCCESS' || $template_id == 'HUA_APPLY_MER_FAIL'){
                unset($param['site_name']);
            }
            if($template_id == 'HUA_ARRIVAL_CODE'){
                unset($param['store_name']);
            }
            $template_id .= "_C";
            $lang = "_C";
        }
        //必填,请参考"开发准备"获取如下数据,替换为实际值
        $url = sysConfig::get('sms.huawei_APP_Site'.$lang).'/sms/batchSendSms/v1'; //APP接入地址(在控制台"应用管理"页面获取)+接口访问URI
        $APP_KEY = sysConfig::get('sms.huawei_APP_Key'.$lang); //APP_Key
        $APP_SECRET = sysConfig::get('sms.huawei_APP_Secret'.$lang); //APP_Secret
        $sender = sysConfig::get('sms.huawei_sender'.$lang); //国内短信签名通道号或国际/港澳台短信通道号
        $TEMPLATE_ID = self::getTemplateCode($template_id); //模板ID

        //条件必填,国内短信关注,当templateId指定的模板类型为通用模板时生效且必填,必须是已审核通过的,与模板类型一致的签名名称
        //国际/港澳台短信不用关注该参数
        $signature = sysConfig::get('sms.huawei_signature'.$lang); //签名名称

        //必填,全局号码格式(包含国家码),示例:+86151****6789,多个号码之间用英文逗号分隔
        $receiver = $phone; //短信接收人号码

        //选填,短信状态报告接收地址,推荐使用域名,为空或者不填表示不接收状态报告
        $statusCallback = '';

        /**
         * 选填,使用无变量模板时请赋空值 $TEMPLATE_PARAS = '';
         * 单变量模板示例:模板内容为"您的验证码是${1}"时,$TEMPLATE_PARAS可填写为 '["369751"]'
         * 双变量模板示例:模板内容为"您有${1}件快递请到${2}领取"时,$TEMPLATE_PARAS可填写为'["3","人民公园正门"]'
         * 模板中的每个变量都必须赋值，且取值不能为空
         * 查看更多模板格式规范:产品介绍>模板和变量规范
         * @var string $TEMPLATE_PARAS
         */
//        if($lang == '_C'){
//            $data = '[';
//            $num = 0;
//            foreach ($param as $v){
//                if($num>0) $data .= ',';
//                $data .= '"'.$v.'"';
//                $num++;
//            }
//            $data .= ']';
//        }else{
//            $data = [];
//            foreach ($param as $v){
//                $data[] = $v;
//            }
//        }
        $data = '[';
        $num = 0;
        foreach ($param as $v){
            if($num>0) $data .= ',';
            $data .= '"'.$v.'"';
            $num++;
        }
        $data .= ']';
        $TEMPLATE_PARAS = $data; //模板变量，此处以单变量验证码短信为例，请客户自行生成6位验证码，并定义为字符串类型，以杜绝首位0丢失的问题（例如：002569变成了2569）。
        $client = new Client();
        try {
            $response = $client->request('POST', $url, [
                'form_params' => [
                    'from' => $sender,
                    'to' => $receiver,
                    'templateId' => $TEMPLATE_ID,
                    'templateParas' => $TEMPLATE_PARAS,
                    'statusCallback' => $statusCallback,
            'signature' => $signature //使用国内短信通用模板时,必须填写签名名称
                ],
                'headers' => [
                    'Authorization' => 'WSSE realm="SDP",profile="UsernameToken",type="Appkey"',
                    'X-WSSE' => self::buildWsseHeader($APP_KEY, $APP_SECRET)
                ],
                'verify' => false //为防止因HTTPS证书认证失败造成API调用失败，需要先忽略证书信任问题
            ]);
            //dd(Psr7\str($response));
        } catch (RequestException $e) {
            throw new ValidateException($e->getMessage());
//            dump($e);
//            echo Psr7\str($e->getRequest()), "\n";
//            if ($e->hasResponse()) {
//                echo Psr7\str($e->getResponse());
//            }
//            die;
        }

    }

    /**
     * 构造X-WSSE参数值
     * @param string $appKey
     * @param string $appSecret
     * @return string
     */
    public static function buildWsseHeader(string $appKey, string $appSecret){
        $now = date('Y-m-d\TH:i:s\Z'); //Created
        $nonce = uniqid(); //Nonce
        $base64 = base64_encode(hash('sha256', ($nonce . $now . $appSecret))); //PasswordDigest
        return sprintf("UsernameToken Username=\"%s\",PasswordDigest=\"%s\",Nonce=\"%s\",Created=\"%s\"",
            $appKey, $base64, $nonce, $now);
    }

    public static function getTemplateCode(string $templateId)
    {
        return sysConfig::get('sms.huawei_template.' . $templateId);
    }
}
