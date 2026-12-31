<?php


namespace app\validate\admin;


use think\Validate;

class ConfigEmailNoticeValidate  extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name|名称' => 'require|max:64',
        'email|邮箱' => 'require',
    ];
}
