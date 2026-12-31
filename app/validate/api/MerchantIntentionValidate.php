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

class MerchantIntentionValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'phone' => 'require',
        'area' => 'require',
        'email' => 'require',
        'name' => 'require',
        'mer_name' => 'require|max:32',
        'merchant_category_id' => 'require',
        'mer_type_id' => 'integer',
        'code' => 'require',
        'images' => 'array',
    ];
    protected $message  =   [
        'phone.require' => 'El número de teléfono móvil debe ser llenado',
        'name.require' => 'Se requiere nombre',
        'mer_name.require'  => 'El nombre de la tienda debe ser rellenado',
        'mer_name.max'  => 'El nombre del almacén no puede superar los 32 caracteres',
        'merchant_category_id.require'  => 'Las categorías de comerciantes deben seleccionarse',
        'mer_type_id.require'  => 'Se debe seleccionar el tipo de tienda',
        'code.require'  => 'Se requiere código de verificación',
        'images.require'  => 'Las calificaciones deben cargarse',
    ];
}
