<?php

namespace app\validate\merchant;

use think\Validate;

class StoreCustomSpecTemplateValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'template_name|模板名称' => 'require|max:100',
        'other_param_value|自定义规格值' => 'require',
        'other_param|自定义规格' => 'require',
        'other_param_english|自定义规格_英文' => 'require',
        'other_param_spanish|自定义规格_西班牙语' => 'require',
    ];
}
