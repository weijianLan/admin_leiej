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

class CommunityValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'image' => 'require|array',
        'content' => 'require|max:600',
        'spu_id' => 'array',
    ];
    protected $message = [
        'image.require' => 'Las imágenes deben cargarse',
        'content.require' => 'El contenido debe ser rellenado',
    ];

}
