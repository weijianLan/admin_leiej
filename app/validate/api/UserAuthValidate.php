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

class UserAuthValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'phone|phone' => 'require',
        'pwd|password' => 'require|min:6',
        'sms_code|code' => 'require',
    ];
    protected $message  =   [
        'password.require' => 'Por favor, rellene la contraseña',
        'phone.require' => 'Por favor, rellene su número de teléfono móvil',
        'sms_code.require'  => 'Por favor, rellene el código de verificación'
    ];


    public function scenePwdlogin()
    {
        return $this->remove('sms_code','require|max:4');
    }

    public function sceneSmslogin()
    {
        return $this->remove('pwd','require|min:6');
    }

    public function sceneVerify()
    {
        return $this->remove('pwd','require|min:6')
            ->remove('sms_code','require|max:4');
    }
}
