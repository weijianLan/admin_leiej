<?php


namespace app\validate\admin;


use think\Validate;

class ConfigUintValidate  extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name|单位名称' => 'require|max:64',
        'name_english|单位名称(英文)' => 'require|max:64',
        'name_spanish|单位名称(西班牙语)' => 'require|max:64',
    ];
}