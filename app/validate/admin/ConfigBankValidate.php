<?php


namespace app\validate\admin;


use think\Validate;

class ConfigBankValidate  extends Validate
{
    protected $failException = true;

    protected $rule = [
        'bank_name|银行' => 'require|max:255',
        //'bank_address|开户地址' => 'require|max:255',
        'username|账号' => 'require|max:255',
        'user_address|账号关键码' => 'require|max:255',
        'swift_code|收款商户姓名' => 'require|max:255',
        'is_show|是否显示' => 'require',
    ];
}
