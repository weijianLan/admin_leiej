<?php
// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2020 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------

// +----------------------------------------------------------------------
// | 短信配置
// +----------------------------------------------------------------------

return [
    //默认支付模式
    'default' => 'yunxin',
    //单个手机每日发送上限
    'maxPhoneCount' => 10,
    //验证码每分钟发送上线
    'maxMinuteCount' => 20,
    //单个IP每日发送上限
    'maxIpCount' => 50,
    //短信模板id
    'template_id' => [
        //验证码
        'VERIFICATION_CODE' => 538393,
        //发货提醒
        'DELIVER_GOODS_CODE' => 520269,
        //确认收货提醒
        'TAKE_DELIVERY_CODE' => 520271,
        //支付成功
        'PAY_SUCCESS_CODE' => 520268,
        //改价提醒
        'PRICE_REVISION_CODE' => 528288,
        //订单未支付
        'ORDER_PAY_FALSE' => 528116,
        //商家同意退款提醒
        'REFUND_SUCCESS_CODE' => 536113,
        //商家拒绝退款提醒
        'REFUND_FAIL_CODE' => 536112,
        //退款确认提醒
        'REFUND_CONFORM_CODE' => 536111,
        //管理员支付成功提醒
        'ADMIN_PAY_SUCCESS_CODE' => 520273,
        //管理员退货提醒
        'ADMIN_RETURN_GOODS_CODE' => 520274,
        //管理员确认收货
        'ADMIN_TAKE_DELIVERY_CODE' => 520422,
        //退货信息提醒
        'ADMIN_DELIVERY_CODE' => 536114,
        //直播通过通知
        'BROADCAST_ROOM_CODE' => 549311,
        //直播未通过通知
        'BROADCAST_ROOM_FAIL' => 549038,
        //预售订单尾款支付
        'PAY_PRESELL_CODE' => 543128,
        //商户申请入驻通过
        'APPLY_MER_SUCCESS' => 544837,
        //商户申请入驻未通过
        'APPLY_MER_FAIL' => 544838,
        //商户申请入驻未通过
        'ARRIVAL_CODE' => 549146,
        //积分即将到期提醒
        'INTEGRAL_INVALID' => 550529,
        //商户申请分账通过
        'APPLYMENTS_SUCCESS' => 550526,
        //商户申请分账未通过
        'APPLYMENTS_FAIL' => 550523,
        //商户申请分账待验证
        'APPLYMENTS_SIGN' => 550525,
    ],
    //阿里云短信accessKeyId
    "ali_accessKeyId"      => "LTAI5tEhti5yeTcvq6fd3QoD",
    //阿里云短信accessKeySecret
    "ali_accessKeySecret"  => "CNZov7VTr40XwnKCWE4MVmX03Od1VA",
    //阿里云短信 签名
    "ali_signName"      => "LEIEJ",
    //阿里云短信模板
    'aliyun_template' => [
        //验证码  code  time
        'ALI_VERIFICATION_CODE' => 'SMS_243481822',
        'ALI_VERIFICATION_CODE_C' => 'SMS_243536505',
        //验证码  code
        'ALI_VERIFY_CODE'       => 'SMS_243481843',
        'ALI_VERIFY_CODE_C'       => 'SMS_243460867',
        //发货提醒
        'ALI_DELIVER_GOODS_CODE' => 'SMS_243411929',
        'ALI_DELIVER_GOODS_CODE_C' => 'SMS_243606531',
        //确认收货提醒
        'ALI_TAKE_DELIVERY_CODE' => 'SMS_243396836',
        'ALI_TAKE_DELIVERY_CODE_C' => 'SMS_243641591',
        //支付成功
        'ALI_PAY_SUCCESS_CODE' => 'SMS_243436914',
        'ALI_PAY_SUCCESS_CODE_C' => 'SMS_243651594',
        //改价提醒
        'ALI_PRICE_REVISION_CODE' => 'SMS_243461834',
        'ALI_PRICE_REVISION_CODE_C' => 'SMS_243606529',
        //订单未支付
        'ALI_ORDER_PAY_FALSE' => 'SMS_243376889',
        'ALI_ORDER_PAY_FALSE_C' => 'SMS_243631486',
        //商家同意退款提醒
        'ALI_REFUND_SUCCESS_CODE' => 'SMS_243491917',
        'ALI_REFUND_SUCCESS_CODE_C' => 'SMS_243586645',
        //商家拒绝退款提醒
        'ALI_REFUND_FAIL_CODE' => 'SMS_243436943',
        'ALI_REFUND_FAIL_CODE_C' => 'SMS_243661514',
        //退款确认提醒
        'ALI_REFUND_CONFORM_CODE' => 'SMS_243376903',
        'ALI_REFUND_CONFORM_CODE_C' => 'SMS_243626517',
        //管理员支付成功提醒
        'ALI_ADMIN_PAY_SUCCESS_CODE' => 520273,
        //管理员退货提醒
        'ALI_ADMIN_RETURN_GOODS_CODE' => 520274,
        //管理员确认收货
        'ALI_ADMIN_TAKE_DELIVERY_CODE' => 520422,
        //退货信息提醒
        'ALI_ADMIN_DELIVERY_CODE' => 536114,
        //尾款支付提醒
        'ALI_PAY_PRESELL_CODE' => 'SMS_243421856',
        'ALI_PAY_PRESELL_CODE_C' => 'SMS_243626492',
        //商户申请入驻通过
        'ALI_APPLY_MER_SUCCESS' => 'SMS_243476806',
        'ALI_APPLY_MER_SUCCESS_C' => 'SMS_243626494',
        //商户申请入驻未通过
        'ALI_APPLY_MER_FAIL' => 'SMS_243481854',
        'ALI_APPLY_MER_FAIL_C' => 'SMS_243561569',
        //到货通知
        'ALI_ARRIVAL_CODE' => 'SMS_243356839',
        'ALI_ARRIVAL_CODE_C' => 'SMS_243521654',
        //异地登录通知
        'ALI_UNUSUAL_LOGIN_CODE' => 'SMS_243491937',
        'ALI_UNUSUAL_LOGIN_CODE_C' => 'SMS_243576535',
        //积分即将到期提醒
        'ALI_INTEGRAL_INVALID' => 550529,
        //商户申请分账通过
        'ALI_APPLYMENTS_SUCCESS' => 550526,
        //商户申请分账未通过
        'ALI_APPLYMENTS_FAIL' => 550523,
        //商户申请分账待验证
        'ALI_APPLYMENTS_SIGN' => 550525,
    ],

    //发送邮箱账号
    'email_user'        => 'dosyu123@163.com', // dosyu123@163.com  //support@leiej.com
    //发送邮箱密码或者授权码
    'email_password'    => 'TVUKCTFOTJNNMRNU',  //TVUKCTFOTJNNMRNU   //Xt2j7dqC6yCgG85q
    //密码 Dosyu2025
    'email_username'    => 'DOSYU',//LEIEJ


    //APP接入地址
    'huawei_APP_Site'        => 'https://smsapi.ap-southeast-1.myhuaweicloud.com',
    'huawei_APP_Site_C'        => 'https://smsapi.ap-southeast-1.myhuaweicloud.com',
    //APP_Key
    'huawei_APP_Key'        => '9mFJo4TXIY7GdGFd84H06oliRpH3',
    'huawei_APP_Key_C'        => 'o4uaIW6mdnH6cyO31Eox28L1c10I',
    //APP_Secret
    'huawei_APP_Secret'        => '6b7BTo6VF1S21MDkethH7WEwhOxq',
    'huawei_APP_Secret_C'        => 'jxidOsXzh6Uj6SuUf7ht6QdjHFEj',
    //通道号
    'huawei_sender'        => 'smsapp0000000081',
    'huawei_sender_C'        => '8822071333226',
    //通道号
    'huawei_signature'        => 'DOSYU',
    'huawei_signature_C'        => 'DOSYU',

    //华为云短信模板
    'huawei_template' => [
        //验证码  code
        'HUA_VERIFICATION_CODE' => 'f6197a27f1204b1a8c614fd07eb3bca5',
        'HUA_VERIFICATION_CODE_C' => '9037306ba6a84a5eb28e74a23a89f9bf',
        //验证码  code
        'HUA_VERIFY_CODE'       => 'SMS_243481843',
        'HUA_VERIFY_CODE_C'       => 'SMS_243460867',
        //发货提醒
        'HUA_DELIVER_GOODS_CODE' => 'SMS_243411929',
        'HUA_DELIVER_GOODS_CODE_C' => 'SMS_243606531',
        //确认收货提醒
        'HUA_TAKE_DELIVERY_CODE' => 'SMS_243396836',
        'HUA_TAKE_DELIVERY_CODE_C' => 'SMS_243641591',
        //支付成功
        'HUA_PAY_SUCCESS_CODE' => 'SMS_243436914',
        'HUA_PAY_SUCCESS_CODE_C' => 'SMS_243651594',
        //改价提醒
        'HUA_PRICE_REVISION_CODE' => 'SMS_243461834',
        'HUA_PRICE_REVISION_CODE_C' => 'SMS_243606529',
        //订单未支付
        'HUA_ORDER_PAY_FALSE' => 'SMS_243376889',
        'HUA_ORDER_PAY_FALSE_C' => 'SMS_243631486',
        //商家同意退款提醒
        'HUA_REFUND_SUCCESS_CODE' => 'SMS_243491917',
        'HUA_REFUND_SUCCESS_CODE_C' => 'SMS_243586645',
        //商家拒绝退款提醒
        'HUA_REFUND_FAIL_CODE' => 'SMS_243436943',
        'HUA_REFUND_FAIL_CODE_C' => 'SMS_243661514',
        //退款确认提醒
        'HUA_REFUND_CONFORM_CODE' => 'SMS_243376903',
        'HUA_REFUND_CONFORM_CODE_C' => 'SMS_243626517',
        //管理员支付成功提醒
        'HUA_ADMIN_PAY_SUCCESS_CODE' => 520273,
        //管理员退货提醒
        'HUA_ADMIN_RETURN_GOODS_CODE' => 520274,
        //管理员确认收货
        'HUA_ADMIN_TAKE_DELIVERY_CODE' => 520422,
        //退货信息提醒
        'HUA_ADMIN_DELIVERY_CODE' => 536114,
        //尾款支付提醒
        'HUA_PAY_PRESELL_CODE' => 'SMS_243421856',
        'HUA_PAY_PRESELL_CODE_C' => 'SMS_243626492',
        //商户申请入驻通过
        'HUA_APPLY_MER_SUCCESS' => 'SMS_243476806',
        'HUA_APPLY_MER_SUCCESS_C' => 'SMS_243626494',
        //商户申请入驻未通过
        'HUA_APPLY_MER_FAIL' => 'SMS_243481854',
        'HUA_APPLY_MER_FAIL_C' => 'SMS_243561569',
        //到货通知
        'HUA_ARRIVAL_CODE' => 'SMS_243356839',
        'HUA_ARRIVAL_CODE_C' => 'SMS_243521654',
        //异地登录通知
        'HUA_UNUSUAL_LOGIN_CODE' => 'SMS_243491937',
        'HUA_UNUSUAL_LOGIN_CODE_C' => 'SMS_243576535',
        //积分即将到期提醒
        'HUA_INTEGRAL_INVALID' => 550529,
        //商户申请分账通过
        'HUA_APPLYMENTS_SUCCESS' => 550526,
        //商户申请分账未通过
        'HUA_APPLYMENTS_FAIL' => 550523,
        //商户申请分账待验证
        'HUA_APPLYMENTS_SIGN' => 550525,
    ],
];
