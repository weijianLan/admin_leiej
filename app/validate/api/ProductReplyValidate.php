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

class ProductReplyValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'comment' => 'require|max:128',
        'product_score' => 'require|integer|max:5',
        'service_score' => 'require|integer|max:5',
        'postage_score' => 'require|integer|max:5',
        'pics' => 'array|max:6',
    ];

    protected $message  =   [
        'comment.require' => 'Por favor, rellene los comentarios',
        'comment.max' => 'Los comentarios no pueden superar los 128 caracteres',
        'product_score.require'  => 'Puntuación de la mercancía Qing',
        'service_score.require'  => 'Por favor, califique la puntuación del servicio',
        'postage_score.require'  => 'Por favor, califique su puntuación de logística',
        'pics.require'  => 'Las imágenes deben cargarse',
        'pics.max' => 'Las reseñas pueden subir hasta 6 imágenes'
    ];
}
