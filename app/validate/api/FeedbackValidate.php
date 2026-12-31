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


namespace app\validate\api;

use think\Validate;

class FeedbackValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'type|type' => 'require',
        'content|content' => 'require|>:10',
        'images|images' => 'array|max:6',
        'realname|realname' => 'require|>:1',
        'contact|contact' => 'require|checkContact'
    ];
    protected $message = [
        'type.require' => 'El tipo debe rellenarse',
        'content.require' => 'El contenido debe ser rellenado y el número de palabras no debe ser inferior a 10',
        'images.max' => 'Hasta 6 imágenes',
        'realname.require' => 'Se requiere nombre real',
        'contact.require' => 'Se requieren datos de contacto'
    ];

    protected function checkContact($val)
    {
        if ($this->regex($val, 'mobile') || $this->filter($val, 'email'))
            return true;
        else
            return 'Introduzca los datos de contacto correctos';
    }
}
