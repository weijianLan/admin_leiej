<?php

namespace crmeb\services;

use crmeb\exceptions\SmsException;
use \Exception;
use think\facade\Config as sysConfig;
use AlibabaCloud\Tea\Exception\TeaError;
use AlibabaCloud\Tea\Utils\Utils;
use AlibabaCloud\SDK\Dysmsapi\V20170525\Dysmsapi;
use Darabonba\OpenApi\Models\Config;
use AlibabaCloud\SDK\Dysmsapi\V20170525\Models\SendSmsRequest;
use AlibabaCloud\Tea\Utils\Utils\RuntimeOptions;

/**
 * Class AlibabaSms
 * @package crmeb\services
 * @author Blue
 * @day  2022/6/15
 */
class AlibabaSms
{

    /**
     * 使用AK&SK初始化账号Client
     * @param string $accessKeyId
     * @param string $accessKeySecret
     * @return Dysmsapi Client
     */
    public static function createClient($accessKeyId, $accessKeySecret){
        $config = new Config([
            "accessKeyId" => $accessKeyId,
            "accessKeySecret" => $accessKeySecret
        ]);
        // 访问的域名
        $config->endpoint = "dysmsapi.aliyuncs.com";
        return new Dysmsapi($config);
    }

    /**
     * @param string[] $args
     * @return void
     */
    public static function main(string $phone,string $template_id , array $param){
        $accessKeyId = sysConfig::get('sms.ali_accessKeyId');
        $accessKeySecret = sysConfig::get('sms.ali_accessKeySecret');
        $client = self::createClient($accessKeyId, $accessKeySecret);
        //到货通知模板
        if($template_id == 'ALI_ARRIVAL_CODE'){
            $param['store_name'] = $param['site_name'];
            unset($param['site_name']);
        }
        if(strpos($phone,'+86') !== false || strpos($phone,'+') === false){
            //入驻通过和未通过通知模板
            if($template_id == 'ALI_APPLY_MER_SUCCESS' || $template_id == 'ALI_APPLY_MER_FAIL'){
                unset($param['site_name']);
            }
            if($template_id == 'ALI_VERIFICATION_CODE'){
                unset($param['time']);
            }
            if($template_id == 'ALI_ARRIVAL_CODE'){
                unset($param['store_name']);
            }
            $template_id .= "_C";
        }
        $sendSmsRequest = new SendSmsRequest([
            "phoneNumbers" => $phone,
            "signName" => sysConfig::get('sms.ali_signName'),
            "templateCode" => self::getTemplateCode($template_id),
            "templateParam" => json_encode($param)
        ]);
        $runtime = new RuntimeOptions([]);
        try {
            // 复制代码运行请自行打印 API 的返回值
            $client->sendSmsWithOptions($sendSmsRequest, $runtime);
        }
        catch (Exception $error) {
            throw new SmsException($error->getMessage());
        }

    }


    public static function getTemplateCode(string $templateId)
    {
        return sysConfig::get('sms.aliyun_template.' . $templateId);
    }
}
