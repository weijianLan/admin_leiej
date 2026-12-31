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


namespace app\controller\api;


use app\common\repositories\store\MexicoAreaRepository;
use app\common\repositories\store\shipping\InfluencerLinkRepository;
use app\common\repositories\store\shipping\InfluencerProfileRepository;
use app\common\repositories\store\shipping\InfluencerRepository;
use app\common\repositories\user\UserBillRepository;
use app\common\repositories\user\UserRepository;
use app\common\repositories\user\UserSignRepository;
use app\common\repositories\wechat\RoutineQrcodeRepository;
use app\common\repositories\wechat\WechatUserRepository;
use app\validate\api\ChangePasswordValidate;
use app\validate\api\InfluencerAuthValidate;
use app\validate\api\UserAuthValidate;
use crmeb\basic\BaseController;
use crmeb\services\AlibabaSms;
use crmeb\services\HuaweiSms;
use crmeb\services\MiniProgramService;
use crmeb\services\PhpMailerService;
use crmeb\services\WechatService;
use crmeb\services\YunxinSmsService;
use Exception;
use Facebook\Exceptions\FacebookSDKException;
use Facebook\Facebook;
use Facebook\HttpClients\Guzzle6HttpClient;
use Gregwar\Captcha\CaptchaBuilder;
use Gregwar\Captcha\PhraseBuilder;
use GuzzleHttp\Client;
use MercadoPago\Payment;
use MercadoPago\SDK;
use Symfony\Component\HttpFoundation\Request;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Cache;
use think\facade\Cookie;
use think\facade\Session;
use think\facade\Db;


/**
 * Class Auth
 * @package app\controller\api
 * @author xaboy
 * @day 2020-05-06
 */
class Auth extends BaseController
{
    public function test(){
    }

    /**
     * @param UserRepository $repository
     * @return mixed
     * @throws DbException
     * @author xaboy
     * @day 2020/6/1
     */
    public function login(UserRepository $repository)
    {
        $account = $this->request->param('account');
        $sms_code = $this->request->param('captcha');
        if (!PhpMailerService::checkSmsCode($account, $sms_code, 'login'))
            return app('json')->fail(lang('The_verification_code_is_incorrect'));
        if(Cache::get('api_login_freeze_'.$account))
            return app('json')->fail(lang('account_or_password_error_too_many_times_please_try_again_later'));
        if (!$account)
            return app('json')->fail(lang('Please_enter_your_account_number'));
        $user = $repository->emailOrphoneByUser($this->request->param('account'));
        if (!$user) $this->loginFailure($account);
        //if (!password_verify($pwd = (string)$this->request->param('password'), $user['pwd'])) $this->loginFailure($account);
        //$user = $repository->mainUser($user);
        $pid = $this->request->param('spread', 0);
        $repository->bindSpread($user, intval($pid));

        $tokenInfo = $repository->createToken($user);
        $repository->visitorAfter($user);

        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }

    /**
     * TODO 登录尝试次数限制
     * @param $account
     * @param int $number
     * @param int $n
     * @author Qinii
     * @day 7/6/21
     */
    public function loginFailure($account,$number = 5,$n = 3)
    {
        $key = 'api_login_failuree_'.$account;
        $numb = Cache::get($key) ?? 0;
        $numb++;
        if($numb >= $number){
            $fail_key = 'api_login_freeze_'.$account;
            Cache::set($fail_key,1,15*60);
            throw new ValidateException(lang('account_or_password_error_too_many_times_please_try_again_later'));

        }else{
            Cache::set($key,$numb,5*60);

            $msg = lang('The_account_or_password_is_incorrect');
            $_n = $number - $numb;
            if($_n <= $n){
                $msg .= ','.lang('more_times').$_n.lang('more_times');
            }
            throw new ValidateException($msg);
        }
    }


    /**
     * @return mixed
     * @author xaboy
     * @day 2020/6/1
     */
//    public function userInfo()
//    {
//        $user = $this->request->userInfo()->hidden(['label_id', 'group_id', 'pwd', 'addres', 'card_id', 'last_time', 'last_ip', 'create_time', 'mark', 'status', 'spread_uid', 'spread_time', 'real_name', 'birthday', 'brokerage_price']);
//        $user->append(['service', 'total_collect_product', 'total_collect_store', 'total_coupon', 'total_visit_product', 'total_unread', 'total_recharge', 'lock_integral', 'total_integral']);
//        $data = $user->toArray();
//        $data['total_consume'] = $user['pay_price'];
//        $data['extension_status'] = systemConfig('extension_status');
//        $server = $this->request->server();
//        $data['ip'] = $server['HTTP_X_FORWARDED_FOR'];
//        $data['browser'] = $server['HTTP_USER_AGENT'];
//        if (systemConfig('member_status')) $data['member_icon'] = $this->request->userInfo()->member->brokerage_icon ?? '';
//        return app('json')->success($data);
//    }
    public function userInfo(UserAuthValidate $validate, UserRepository $repository)
    {

        $user = $this->request->userInfo()->hidden(['label_id', 'group_id', 'pwd', 'addres', 'card_id', 'last_time', 'last_ip', 'create_time', 'mark', 'status', 'spread_uid', 'spread_time', 'real_name', 'birthday', 'brokerage_price']);
        $user->append(['service', 'total_collect_product', 'total_collect_store', 'total_coupon', 'total_visit_product', 'total_unread', 'total_recharge', 'lock_integral', 'total_integral']);
        $data = $user->toArray();
        $data['total_consume'] = $user['pay_price'];
        $data['extension_status'] = systemConfig('extension_status');
        $server = $this->request->server();
        $data['ip'] = $server['HTTP_X_FORWARDED_FOR'];
        $data['browser'] = $server['HTTP_USER_AGENT'];
        if (systemConfig('member_status')) $data['member_icon'] = $this->request->userInfo()->member->brokerage_icon ?? '';
        return app('json')->success($data);

        $data['ip'] = app('request')->ip();
        $server = $this->request->server();
        //$cookie = $this->request->cookie();
        //$session = $this->request->session();
//        if(Cache::get('auto_login')){
//            $user = $repository->idByUser(Cookie::get('auto_login'));
//            $res['user'] = $user;
//            $res['cache2'] = Cookie::get('auto_login');
//            return app('json')->success($res);
//            $user = $repository->mainUser($user);
//            $tokenInfo = $repository->createToken($user);
//            $res = $repository->returnToken($user, $tokenInfo);
//            $res['cache2'] = Cookie::get('auto_login');
//            return app('json')->success($res);
//        }

        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $user = $repository->ipByUser($remote_addr,$server['HTTP_USER_AGENT']);
        $param = $this->request->params(['facebook_pixel']);
        $face_pixel = $param['facebook_pixel'];
        if (!$user){
            $user = $repository->ipRegistr('H5',$remote_addr,$server['HTTP_USER_AGENT'],$server['HTTP_REMOTE_HOST'],$face_pixel);
        }

        //$user = $repository->mainUser($user);
        $tokenInfo = $repository->createToken($user);
        $repository->visitorAfter($user,$remote_addr,$server['HTTP_USER_AGENT'],$server['HTTP_REMOTE_HOST'],$face_pixel);

        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }

    /**
     * @param UserRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/1
     */
    public function logout(UserRepository $repository)
    {
        $repository->clearToken($this->request->token());
        return app('json')->success(lang('log_out'));
    }

    /**
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020-05-11
     */
    public function auth()
    {
        $request = $this->request;
        $oauth = WechatService::create()->getApplication()->oauth;
        $oauth->setRequest(new Request($request->get(), $request->post(), [], [], [], $request->server(), $request->getContent()));
        try {
            $wechatInfo = $oauth->user()->getOriginal();
        } catch (Exception $e) {
            return app('json')->fail(lang('Authorization_failure').'[001]', ['message' => $e->getMessage()]);
        }
        if (!isset($wechatInfo['nickname'])) {
            return app('json')->fail(lang('Authorization_failure').'[002]');
        }
        /** @var WechatUserRepository $make */
        $make = app()->make(WechatUserRepository::class);

        $user = $make->syncUser($wechatInfo['openid'], $wechatInfo);
        if (!$user)
            return app('json')->fail(lang('Authorization_failure').'[003]');
        /** @var UserRepository $make */
        $userRepository = app()->make(UserRepository::class);
        $user[1] = $userRepository->mainUser($user[1]);

        $pid = $this->request->param('spread', 0);
        $userRepository->bindSpread($user[1], intval($pid));

        $tokenInfo = $userRepository->createToken($user[1]);
        $userRepository->loginAfter($user[1]);

        return app('json')->success($userRepository->returnToken($user[1], $tokenInfo));
    }

    /**
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020-05-11
     */
    public function mpAuth()
    {
        list($code, $post_cache_key) = $this->request->params([
            'code',
            'cache_key',
        ], true);
        $session_key = Cache::get('eb_api_code_' . $post_cache_key);
        if (!$code && !$session_key)
            return app('json')->fail(lang('Authorization_failure').','.lang('parameter_error'));
        $miniProgramService = MiniProgramService::create();
        if ($code && !$session_key) {
            try {
                $userInfoCong = $miniProgramService->getUserInfo($code);
                $session_key = $userInfoCong['session_key'];
                $cache_key = md5(time() . $code);
                Cache::set('eb_api_code_' . $cache_key, $session_key, 86400);
            } catch (Exception $e) {
                return app('json')->fail(lang('get').' session_key '.lang('fail').','.lang('Please_check_your_configuration'), ['line' => $e->getLine(), 'message' => $e->getMessage()]);
            }
        }

        $data = $this->request->params([
            ['spread_spid', 0],
            ['spread_code', ''],
            ['iv', ''],
            ['encryptedData', ''],
        ]);

        try {
            //解密获取用户信息
            $userInfo = $miniProgramService->encryptor($session_key, $data['iv'], $data['encryptedData']);
        } catch (Exception $e) {
            if ($e->getCode() == '-41003') return app('json')->fail(lang('Failed_to_get_the_session_key_Procedure'));
            throw $e;
        }
        if (!$userInfo) return app('json')->fail('openid '.lang('fail_to_get'));
        if (!isset($userInfo['openId'])) $userInfo['openId'] = $userInfoCong['openid'] ?? '';
        $userInfo['unionId'] = $userInfoCong['unionid'] ?? $userInfo['unionId'] ?? '';
        if (!$userInfo['openId']) return app('json')->fail('openid '.lang('fail_to_get'));

        /** @var WechatUserRepository $make */
        $make = app()->make(WechatUserRepository::class);
        $user = $make->syncRoutineUser($userInfo['openId'], $userInfo);
        if (!$user)
            return app('json')->fail(lang('Authorization_failure'));
        /** @var UserRepository $make */
        $userRepository = app()->make(UserRepository::class);
        $user[1] = $userRepository->mainUser($user[1]);
        $code = intval($data['spread_code']['id'] ?? $data['spread_code']);
        //获取是否有扫码进小程序
        if ($code && ($info = app()->make(RoutineQrcodeRepository::class)->getRoutineQrcodeFindType($code))) {
            $data['spread_spid'] = $info['third_id'];
        }
        $userRepository->bindSpread($user[1], intval($data['spread_spid']));
        $tokenInfo = $userRepository->createToken($user[1]);
        $userRepository->loginAfter($user[1]);

        return app('json')->success($userRepository->returnToken($user[1], $tokenInfo));
    }

    public function getCaptcha()
    {
        $codeBuilder = new CaptchaBuilder(null, new PhraseBuilder(4));
        $key = uniqid(microtime(true), true);
        Cache::set('api_captche' . $key, $codeBuilder->getPhrase(), 300);
        $captcha = $codeBuilder->build()->inline();
        return app('json')->success(compact('key', 'captcha'));
    }

    protected function checkCaptcha($uni, string $code): bool
    {
        $cacheName = 'api_captche' . $uni;
        if (!Cache::has($cacheName)) return false;
        $key = Cache::get($cacheName);
        $res = strtolower($key) == strtolower($code);
        if ($res) Cache::delete($cacheName);
        return $res;
    }

    public function verify(UserAuthValidate $validate)
    {
        $data = $this->request->params(['phone', 'code', 'key', 'area_code', ['type', 'login']]);
//        $validate->sceneVerify()->check($data);

        $sms_num_key = 'api.auth.num.' . $data['phone'];
        $num = Cache::get($sms_num_key) ? Cache::get($sms_num_key) : 0;
        if ($num > 2) {
            if (!$data['code'])
                return app('json')->make(402, lang('Please_enter_the_verification_code'));
            if (!$this->checkCaptcha($data['key'], $data['code']))
                return app('json')->fail(lang('The_verification_code_is_incorrect'));
        }
        $sms = (YunxinSmsService::create());
//        if(!env('APP_DEBUG', false)){
        try {
            $area_code = $data['area_code'];
            if($area_code == '') $area_code = '+86';
            if($area_code == '+86'){
                $sms_code = str_pad(random_int(1, 9999), 4, 0, STR_PAD_LEFT);
            }else{
                $sms_code = str_pad(random_int(1, 999999), 6, 0, STR_PAD_LEFT);
            }
            $sms_time = systemConfig('sms_time') ? systemConfig('sms_time') : 30;
//            $sms->send($data['phone'], 'VERIFICATION_CODE', ['code' => $sms_code, 'time' => $sms_time]);

            //AlibabaSms::main($area_code.$data['phone'], 'ALI_VERIFICATION_CODE', ['code' => $sms_code, 'time' => $sms_time]);
            HuaweiSms::main($area_code.$data['phone'], 'HUA_VERIFICATION_CODE', ['code' => $sms_code]);
        } catch (Exception $e) {
            return app('json')->fail($e->getMessage());
        }
//        }else{
//            $sms_code =  1234;
//            $sms_time = 5;
//        }
        $sms_key = $sms->sendSmsKey($data['phone'], $data['type']);
        Cache::set($sms_key, $sms_code, $sms_time * 60);
        Cache::set($sms_num_key, $num + 1, 300);
        //'短信发送成功'
        return app('json')->success(lang("SMS_sent_successfully"));
    }

    public function emailVerify(UserAuthValidate $validate)
    {
        $data = $this->request->params(['email', ['type', 'login']]);
        try {
            $sms_code = str_pad(random_int(1, 999999), 6, 0, STR_PAD_LEFT);
            $sms_time = systemConfig('sms_time') ? systemConfig('sms_time') : 30;
            PhpMailerService::sendEmail($data['email'],'VERIFY_CODE',['code'=>$sms_code,'time'=>$sms_time]);
        } catch (Exception $e) {
            return app('json')->fail($e->getMessage());
        }
        //$sms_key = PhpMailerService::sendEmailKey($data['email'], $data['type']);
        $sms_key = PhpMailerService::sendEmailKey($data['email'], 'login');
        Cache::set($sms_key, $sms_code, $sms_time * 60);
        //'短信发送成功'
        return app('json')->success(lang("send_email_success"));
    }



    public function smsLogin(UserAuthValidate $validate, UserRepository $repository)
    {
        $data = input();
        $data['email'] = $data['account'];
        $data['sms_code'] = $data['captcha'];
        if (!PhpMailerService::checkSmsCode($data['email'], $data['sms_code'], 'login'))
            return app('json')->fail(lang('The_verification_code_is_incorrect'));

        $user = $repository->emailOrphoneByUser($data['email']);
        //if($user && !$user['phone']) return app('json')->success(lang('No_mobile_phone_number_is_bound'),$user);
        $param = [
            'nickname'  => $data['email'],
            'avatar'    => ''
        ];
        if (!$user) $user = $repository->emailRegistr($data['email'], $param);
        //$user = $repository->mainUser($user);
        if(isset($data['spread'])) $repository->bindSpread($user, intval($data['spread']));
        $tokenInfo = $repository->createToken($user);
        $repository->loginAfter($user);
        $server = $this->request->server();
        $user['ip'] = $this->getClientIP();
        $user['browser'] = $server['HTTP_USER_AGENT'];
        if($data['email']){
            $common = app()->make(Common::class);
            $merge = $common->mergeUser($user['uid'],$data['email']);
        }
        return app('json')->success($repository->returnToken($user, $tokenInfo));

        $data = $this->request->params(['phone', 'sms_code', 'spread']);
        $validate->sceneSmslogin()->check($data);
        if (!(YunxinSmsService::create())->checkSmsCode($data['phone'], $data['sms_code'], 'login'))
            return app('json')->fail(lang('The_verification_code_is_incorrect'));
        $user = $repository->emailOrphoneByUser($data['phone']);
        if (!$user) $user = $repository->registr($data['phone'], null);
        //$user = $repository->mainUser($user);
        $repository->bindSpread($user, intval($data['spread']));

        $tokenInfo = $repository->createToken($user);
        $repository->loginAfter($user);

        $server = $this->request->server();
        $user['ip'] = $server['HTTP_X_FORWARDED_FOR'];
        $user['browser'] = $server['HTTP_USER_AGENT'];
        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }

    /**
     * @param UserAuthValidate $validate
     * @param UserRepository $repository
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author Blue
     * @day  2022/4/27
     */
    public function emailLogin(UserAuthValidate $validate, UserRepository $repository)
    {
        $data = input();
        $data['email'] = $data['account'];
        $data['sms_code'] = $data['captcha'];
        if (!PhpMailerService::checkSmsCode($data['email'], $data['sms_code'], 'login'))
            return app('json')->fail(lang('The_verification_code_is_incorrect'));

        $user = $repository->emailOrphoneByUser($data['email']);
        //if($user && !$user['phone']) return app('json')->success(lang('No_mobile_phone_number_is_bound'),$user);
        $param = [
            'nickname'  => $data['email'],
            'avatar'    => ''
        ];
        if (!$user) $user = $repository->emailRegistr($data['email'], $param);
        //$user = $repository->mainUser($user);
        if(isset($data['spread'])) $repository->bindSpread($user, intval($data['spread']));
        $tokenInfo = $repository->createToken($user);
        $repository->loginAfter($user);
        $server = $this->request->server();
        $user['ip'] = $server['HTTP_X_FORWARDED_FOR'];
        $user['browser'] = $server['HTTP_USER_AGENT'];
        if($data['email']){
            $common = app()->make(Common::class);
            $merge = $common->mergeUser($user['uid'],$data['email']);
        }
        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }

    /**
     * @param UserAuthValidate $validate
     * @param UserRepository $repository
     * @throws \Facebook\Exceptions\FacebookSDKException
     * @author Blue
     * @day  2022/4/28
     */
    public function facebooklogin(UserAuthValidate $validate, UserRepository $repository)
    {
        $data = $this->request->params(['facebookid', 'email', 'nickname','avatar','first_name','last_name']);
        $user = $repository->fbidByUser($data['facebookid']);
        $param = [
            'nickname'  => $data['nickname'],
            'first_name'  => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'  => isset($data['email']) ? $data['email'] : '',
            'avatar' => isset($data['avatar']) ? $data['avatar'] : '',
            'pwd'       => null
        ];
        if (!$user) $user = $repository->gfRegistr($data['facebookid'], $param);
        //$user = $repository->mainUser($user);
        $data['spread'] = isset($data['spread']) ? $data['spread'] : 0;
        $repository->bindSpread($user, intval($data['spread']));

        $tokenInfo = $repository->createToken($user);
        $repository->loginAfter($user);
        $server = $this->request->server();
        $user['ip'] = $server['HTTP_X_FORWARDED_FOR'];
        $user['browser'] = $server['HTTP_USER_AGENT'];
        if(isset($data['email']) && $data['email']){
            $common = app()->make(Common::class);
            $merge = $common->mergeUser($user['uid'],$data['email']);
        }
        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }

    //FacebookID查用户
    public function facebookidlogin(UserAuthValidate $validate, UserRepository $repository)
    {
        $data = $this->request->params('facebookid');
        $user = $repository->fbidByUser($data['facebookid']);
        if(!$user) return app('json')->fail('error');
        //$user = $repository->mainUser($user);
        $tokenInfo = $repository->createToken($user);
        $repository->loginAfter($user);
        $server = $this->request->server();
        $user['ip'] = $server['HTTP_X_FORWARDED_FOR'];
        $user['browser'] = $server['HTTP_USER_AGENT'];
        if($user['email']){
            $common = app()->make(Common::class);
            $merge = $common->mergeUser($user['uid'],$user['email']);
        }
        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }

    /**
     * @param UserAuthValidate $validate
     * @param UserRepository $repository
     * @author Blue
     * @day  2022/4/28
     */
    public function googlelogin(UserAuthValidate $validate, UserRepository $repository)
    {
        $data = input();
        $this->request->params(['email']);
        $user = $repository->emailOrphoneByUser($data['email']);
        if (!$user) $user = $repository->emailByUser($data['email']);
        $param = [
            'first_name'  => isset($data['first_name']) ? $data['first_name'] : '',
            'last_name'  => isset($data['last_name']) ? $data['last_name'] : '',
            'avatar'    => $data['avatar'],
            'pwd'       => null
        ];
        if (!$user) $user = $repository->googleRegistr($data['email'], $param);
        //$user = $repository->mainUser($user);
        $data['spread'] = isset($data['spread']) ? $data['spread'] : 0;
        //$repository->bindSpread($user, intval($data['spread']));
        //if(isset($data['spread'])) $repository->bindSpread($user, intval($data['spread']));
        $tokenInfo = $repository->createToken($user);
        $repository->loginAfter($user);
        $server = $this->request->server();
        $user['ip'] = $server['HTTP_X_FORWARDED_FOR'];
        $user['browser'] = $server['HTTP_USER_AGENT'];
        if($data['email']){
            $common = app()->make(Common::class);
            $merge = $common->mergeUser($user['uid'],$data['email']);
        }
        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }

    public function changePassword(ChangePasswordValidate $validate, UserRepository $repository)
    {
        $data = $this->request->params(['email', 'sms_code', 'pwd','uid']);
        //$validate->check($data);
        $user = $repository->idByUser($data['uid']);
        if (!$user) return app('json')->fail(lang('The_user_does_not_exist'));
        if (!PhpMailerService::checkSmsCode($data['email'], $data['sms_code'], 'login') && $data['sms_code'] != 8888)
            return app('json')->fail(lang('The_verification_code_is_incorrect'));
        $user->pwd = $repository->encodePassword($data['pwd']);
        $user->save();
        return app('json')->success(lang('modify_successfully'));

        //old
        $data = $this->request->params(['phone', 'sms_code', 'pwd']);
        //$validate->check($data);
        $user = $repository->emailOrphoneByUser($data['phone']);
        if (!$user) return app('json')->fail(lang('The_user_does_not_exist'));
        if (!(YunxinSmsService::create())->checkSmsCode($data['phone'], $data['sms_code'], 'change_pwd'))
            return app('json')->fail(lang('The_verification_code_is_incorrect'));
        $user->pwd = $repository->encodePassword($data['pwd']);
        $user->save();
        return app('json')->success(lang('modify_successfully'));
    }

    //账号列表
    public function accounts(UserRepository $repository)
    {
        $uid = (int)$this->request->param('uid');
        $data = [];
        if($uid){
            $user = $repository->idByUser($uid);
            $data['email'] = $user->email;
            //$data['last_ip'] = $user->last_ip;
        }
        $data['ip'] = $this->getClientIP();
//        if(!$data['email']){
//            return app('json')->success($data);
//        }

        $list = $repository->selfList($data);
        $filteredList = array_values(array_filter($list, function($item) {
            // 检查 email 不为空且不为 0
            $emailValid = isset($item['email']) && $item['email'] !== '' && $item['email'] !== 0 && $item['email'] !== '0';

            // 检查 facebook_id 不为空且不为 0
            $facebookValid = isset($item['facebook_id']) && $item['facebook_id'] !== '' && $item['facebook_id'] !== 0 && $item['facebook_id'] !== '0';

            return $emailValid || $facebookValid;
        }));

        return app('json')->success($filteredList);
    }

    public function getClientIP()
    {
        $request = request();

        if ($ip = $request->header('request_ip')) {
            return $ip;
        }
        if ($ip = $request->header('x-real-ip')) {
            return $ip;
        }
        // 1. Cloudflare专用头（最可靠，总是IPv4）
        if ($ip = $request->header('cf-connecting-ip')) {
            return $ip;
        }

        // 2. X-Forwarded-For中取第一个IPv4地址
        if ($xff = $request->header('x-forwarded-for')) {
            $ips = explode(',', $xff);
            foreach ($ips as $ip) {
                $ip = trim($ip);
                // 只返回IPv4地址，跳过IPv6
                if ($ip && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    return $ip;
                }
            }
        }

        // 3. 默认方法，如果是IPv6则返回0.0.0.0
        $default_ip = $request->ip();
        if (filter_var($default_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $default_ip;
        }

        return $request->ip() ?: '0.0.0.0';
    }

    //切换账户
    public function switchUser(UserRepository $repository)
    {
        $uid = (int)$this->request->param('uid');
        if (!$uid) return app('json')->fail(lang('The_user_does_not_exist'));
        $user = $repository->idByUser($uid);
        $tokenInfo = $repository->createToken($user);
        $repository->visitorAfter($user);
        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }


    public function changePwd(ChangePasswordValidate $validate, UserRepository $repository)
    {
        $data = $this->request->params(['email', 'sms_code', 'pwd','uid']);
        //$validate->check($data);
        $user = $repository->idByUser($data['uid']);
        if (!$user) return app('json')->fail(lang('The_user_does_not_exist'));
        if (!PhpMailerService::checkSmsCode($data['email'], $data['sms_code'], 'login') && $data['sms_code'] != 8888)
            return app('json')->fail(lang('The_verification_code_is_incorrect'));
        $user->pwd = $repository->encodePassword($data['pwd']);
        $user->save();
        return app('json')->success(lang('modify_successfully'));
    }

    public function spread(UserRepository $userRepository)
    {
        $data = $this->request->params([
            ['spread_spid', 0],
            ['spread_code', null],
        ]);
        if (isset($data['spread_code']['id']) && ($info = app()->make(RoutineQrcodeRepository::class)->getRoutineQrcodeFindType($data['spread_code']['id']))) {
            $data['spread_spid'] = $info['third_id'];
        }
        $userRepository->bindSpread($this->request->userInfo(), intval($data['spread_spid']));
        return app('json')->success();
    }

    /**
     * TODO 注册账号
     * @param UserAuthValidate $validate
     * @param UserRepository $repository
     * @return \think\response\Json
     * @author Qinii
     * @day 5/27/21
     */
    public function register(UserAuthValidate $validate, UserRepository $repository)
    {
        $data = $this->request->params(['phone', 'sms_code', 'spread','pwd']);
        $validate->check($data);
        if (!(YunxinSmsService::create())->checkSmsCode($data['phone'], $data['sms_code'], 'login'))
            return app('json')->fail(lang('The_verification_code_is_incorrect'));
        $user = $repository->emailOrphoneByUser($data['phone']);
        if ($user) return app('json')->fail(lang('The_user_already_exists'));
        $user = $repository->registr($data['phone'], $data['pwd']);
        //$user = $repository->mainUser($user);
        $repository->bindSpread($user, intval($data['spread']));

        $tokenInfo = $repository->createToken($user);
        $repository->loginAfter($user);

        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }

    /**
     * @param UserAuthValidate $validate
     * @param UserRepository $repository
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author Blue
     * @day  2022/4/29
     */
    public function bindphone(UserAuthValidate $validate, UserRepository $repository){
        $data = $this->request->params(['email','phone', 'sms_code', 'area_code','pwd']);
        $validate->check($data);
        if (!(YunxinSmsService::create())->checkSmsCode($data['phone'], $data['sms_code'], 'binding'))
            return app('json')->fail(lang("The_verification_code_is_incorrect"));
        $user = $repository->emailOrphoneByUser($data['email']);
        if (!$user) return app('json')->fail(lang('The_user_does_not_exist'));
        $inphone = $repository->phoneByUser($data['phone']);
        if ($inphone) return app('json')->fail(lang('The_mobile_phone_has_been_bound_with_an_account'));
        $bind = $repository->bindphone($user['uid'],$data['phone'],$data['area_code'],$data['pwd']);
        if($bind == false) return app('json')->fail(lang('system_failure'));
        //$user = $repository->mainUser($user);
        $tokenInfo = $repository->createToken($user);
        $repository->loginAfter($user);
        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }

    /**
     * IP注册并登录
     * @param UserAuthValidate $validate
     * @param UserRepository $repository
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function registerLogin(UserAuthValidate $validate, UserRepository $repository)
    {
        $data['ip'] = app('request')->ip();
        $server = $this->request->server();
        $cookie = $this->request->cookie();

        if(isset($cookie['auto_login'])){
            $user = $repository->idByUser($cookie['auto_login']);
            //$user = $repository->mainUser($user);
            if($user){
                $tokenInfo = $repository->createToken($user);
                return app('json')->success($repository->returnToken($user, $tokenInfo));
            }
        }
        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $user = $repository->ipByUser($remote_addr,$server['HTTP_USER_AGENT']);
        $param = $this->request->params(['facebook_pixel']);
        $face_pixel = $param['facebook_pixel'];
        if (!$user){
            $user = $repository->ipRegistr('H5',$remote_addr,$server['HTTP_USER_AGENT'],$server['HTTP_REMOTE_HOST'],$face_pixel);
        }
        //$user = $repository->mainUser($user);
        $tokenInfo = $repository->createToken($user);
        $repository->visitorAfter($user,$remote_addr,$server['HTTP_USER_AGENT'],$server['HTTP_REMOTE_HOST'],$face_pixel);
        Cookie::set('auto_login',$user['uid'],[
            'expire' => time() + (10 * 365 * 24 * 60 * 60),    // 过期时间
            'path' => '/',                // 路径
            'domain' => '.leiej.com',     // 跨子域名共享
            'secure' => true,             // 仅HTTPS
            'httponly' => true,           // 仅HTTP访问
            'samesite' => 'Lax'           // 同站策略
        ]);
        return app('json')->success($repository->returnToken($user, $tokenInfo));
    }

    /**
     * App微信登陆
     * @param Request $request
     * @return mixed
     */
    public function appAuth()
    {
        $data = $this->request->params(['userInfo']);

        $user = app()->make(WechatUserRepository::class)->syncAppUser($data['userInfo']['unionId'], $data['userInfo']);
        if (!$user)
            return app('json')->fail(lang('Authorization_failure'));
        /** @var UserRepository $make */
        $userRepository = app()->make(UserRepository::class);
        $user[1] = $userRepository->mainUser($user[1]);
        $tokenInfo = $userRepository->createToken($user[1]);
        $userRepository->loginAfter($user[1]);

        return app('json')->success($userRepository->returnToken($user[1], $tokenInfo));
    }

    public function getMerCertificate($merId)
    {
        $merId = (int)$merId;
        $data = $this->request->params(['key', 'code']);
        if (!$this->checkCaptcha($data['key'], $data['code']))
            return app('json')->fail(lang('The_verification_code_is_incorrect'));
        $certificate = merchantConfig($merId, 'mer_certificate') ?: [];
        if (!count($certificate))
            return app('json')->fail(lang('The_merchant_did_not_upload_the_certificate'));
        return app('json')->success($certificate);
    }

    public function appleAuth()
    {
        $data = $this->request->params(['openId', 'nickname']);

        $user = app()->make(WechatUserRepository::class)->syncAppUser($data['openId'], [
            'nickName' => (string)$data['nickname'] ?: '用户' . strtoupper(substr(md5(time()), 0, 12))
        ], 'apple');
        if (!$user)
            return app('json')->fail(lang('Authorization_failure'));
        /** @var UserRepository $make */
        $userRepository = app()->make(UserRepository::class);
        $user[1] = $userRepository->mainUser($user[1]);
        $tokenInfo = $userRepository->createToken($user[1]);
        $userRepository->loginAfter($user[1]);
        return app('json')->success($userRepository->returnToken($user[1], $tokenInfo));
    }

    public function testpay(){
        SDK::setAccessToken('');
        $pay = new Payment();
        $pay->transaction_amount = 141;
        $pay->token = "YOUR_CARD_TOKEN";
        $pay->description = "Ergonomic Silk Shirt";
        $pay->installments = 1;
        $pay->payment_method_id = "visa";
        $pay->payer = array(
            "email" => "larue.nienow@email.com"
        );

        $pay->save();

        echo $pay->status;
    }

    public function insertarea(){
        /*
        $code = input('code');
        $url = public_path()."address/";
        if($code == "mexico"){
            $url .= $code;
        }else{
            $url .= "mexico/".$code;
        }
        if(!file_exists($url.".json")) return app('json')->fail(lang('parameter_error'));
        $file = file_get_contents($url.".json");
        $array = json_decode($file,true);
        $data = $array['data'];
        if($code == "mexico"){
            $data = $data['result'][0]['children'];
        }else{
            $data = $data['children'];
        }
        $par_id = $code == "mexico" ? 0 : $code;
        $path = $code == "mexico" ? "/" : "/".$code."/";
        $insert = [];
        foreach($data as $k=>$v){
            $insert[] = [
                'id'        => $v['id'],
                'parent_id' => (int)$par_id,
                'type'      => strtolower($v['type']),
                'level'     => (int)$v['level'] - 1,
                'name'      => $v['name'],
                'path'      => $path
            ];
        }
        $area = app()->make(MexicoAreaRepository::class);
        $area->insertAll($insert);
        return app('json')->success($insert);
        */
    }

    /**
     * @param InfluencerAuthValidate $validate
     * @param InfluencerRepository $repository
     * @return mixed
     * @author Blue
     * @day  2026/8/4
     */
    public function influencerApply(InfluencerAuthValidate $validate, InfluencerRepository $repository)
    {
        $data = $this->request->params([
            'user_id', 'name', 'email', 'password', 'phone', 'country',
            'channel', 'social_media_link', 'agreement_accepted'
        ]);
        $validate->check($data);
        if (!in_array($data['agreement_accepted'], [1, '1', true, 'true'], true)) {
            return app('json')->fail('请先阅读并同意合作协议');
        }
        $profiles = app()->make(InfluencerProfileRepository::class);
        $agreement = $profiles->agreement();
        $language = get_multi_lang();
        if (trim((string)$agreement['content_' . $language]) === '') {
            return app('json')->fail('当前语言的合作协议尚未配置，请稍后再试');
        }
        $in = $repository->emailFind($data['email']);
        if(!empty($in)){
            return app('json')->fail(lang('The_user_already_exists'));
        }
        $data['user_id'] = 0;
        unset($data['agreement_accepted']);
        $data['status'] = 0;
        $data['ref_code'] = $this->createAffiliateCode(6);
        $data['password'] = $repository->encodePassword($data['password']);
        try {
            $influencer = Db::transaction(function () use ($repository, $profiles, $data, $language) {
                $record = $repository->create($data);
                $influencerId = (int)$record->influencer_id;
                $profiles->acceptAgreement($influencerId, $language, (string)$this->request->ip());
                $profiles->addSocialAccount($influencerId, [
                    'platform' => $data['channel'],
                    'profile_url' => $data['social_media_link'],
                    'follower_count' => 0
                ]);
                $profiles->saveBasic($influencerId, ['channels' => [$data['channel']]]);
                return $record;
            });
        } catch (\DomainException $e) {
            return app('json')->fail($e->getMessage());
        }
        if($influencer) return app('json')->success(lang('Application_submitted'));
        return app('json')->fail(lang('system_failure'));
    }

    public function influencerAgreement(InfluencerProfileRepository $repository)
    {
        $agreement = $repository->agreement();
        return app('json')->success($repository->localizedAgreement($agreement, get_multi_lang()));
    }

    /**
     * @param InfluencerRepository $repository
     * @return mixed
     */
    public function emailLoginInfluencer(InfluencerRepository $repository)
    {
        $data = input();
        $data['sms_code'] = $data['code'];
        if (!PhpMailerService::checkSmsCode($data['email'], $data['sms_code'], 'influencer_login'))
            return app('json')->fail(lang('The_verification_code_is_incorrect'));

        $influencer = $repository->emailFind($data['email']);
        if(empty($influencer)){
            return app('json')->fail(lang('The_user_does_not_exist'));
        }
        $tokenInfo = $repository->createToken($influencer);

        return app('json')->success($repository->returnToken($influencer, $tokenInfo));
    }

    /**
     * @param InfluencerRepository $repository
     * @return mixed
     */
    public function pswLoginInfluencer(InfluencerRepository $repository)
    {
        $data = input();
        $influencer = $repository->emailFind($data['email']);
        if(!$influencer){
            return app('json')->fail(lang('The_user_does_not_exist'));
        }
        if (!password_verify($pwd = (string)$data['password'], $influencer['password'])){
            return app('json')->fail(lang('The_account_or_password_is_incorrect'));
        }

        $tokenInfo = $repository->createToken($influencer);

        return app('json')->success($repository->returnToken($influencer, $tokenInfo));
    }

    /**
     * @return mixed
     */
    public function emailCode()
    {
        $data = $this->request->params(['email', ['type', 'login']]);
        try {
            $sms_code = str_pad(random_int(1, 999999), 6, 0, STR_PAD_LEFT);
            $sms_time = systemConfig('sms_time') ? systemConfig('sms_time') : 30;
            PhpMailerService::sendEmail($data['email'],'VERIFY_CODE',['code'=>$sms_code,'time'=>$sms_time]);
        } catch (Exception $e) {
            return app('json')->fail($e->getMessage());
        }
        //$sms_key = PhpMailerService::sendEmailKey($data['email'], $data['type']);
        $sms_key = PhpMailerService::sendEmailKey($data['email'], 'influencer_login');
        Cache::set($sms_key, $sms_code, $sms_time * 60);
        //'短信发送成功'
        return app('json')->success(lang("send_email_success"));
    }

    /**
     * @param InfluencerRepository $repository
     * @return mixed
     */
    public function influencerLogout(InfluencerRepository $repository)
    {
        $repository->clearToken($this->request->token());
        return app('json')->success(lang('log_out'));
    }

    public function createAffiliateCode($length=6)
    {

        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $attempt = 0;
        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $attempt++;
            $repository = app()->make(InfluencerLinkRepository::class);
            $exists = $repository->fieldExists('link_code',$code);
        } while ($exists && $attempt < 50);

        if ($exists) {
            throw new \Exception('生成推广码失败，请重试');
        }
        return $code;
    }
}
