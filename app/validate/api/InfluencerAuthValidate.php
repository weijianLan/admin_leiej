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

class InfluencerAuthValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name|name' => 'require',
        'email|email' => 'require|email',
        'password|password' => 'require|min:6',
        'channel|主要社媒平台' => 'require|in:TikTok,Facebook,Kol,Affiliate,Youtube,Instagram',
        'social_media_link|社媒主页链接' => 'require|url',
        'agreement_accepted|协议确认' => 'require',
    ];
    protected $message  =   [
        'password.require' => 'Por favor, rellene la contraseña',
        'email.require' => 'Por favor, escribe tu correo electrónico'
    ];

}
