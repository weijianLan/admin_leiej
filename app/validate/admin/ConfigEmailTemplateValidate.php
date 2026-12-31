<?php


namespace app\validate\admin;


use think\Validate;

class ConfigEmailTemplateValidate  extends Validate
{
    protected $failException = true;

    protected $rule = [
        'title|标题名称' => 'require|max:255',
        'title_english|标题名称(英文)' => 'require|max:255',
        'title_spanish|标题名称(西班牙语)' => 'require|max:255',
        'template_id|模板ID' => 'require|max:128',
        'content|内容' => 'require',
        'content_english|内容(英文)' => 'require',
        'content_spanish|内容(西班牙语)' => 'require',
    ];
}
