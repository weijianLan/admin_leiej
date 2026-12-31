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


namespace app\controller\api\user;


use app\common\repositories\store\IntegralRepository;
use app\common\repositories\store\service\StoreServiceRepository;
use app\common\repositories\system\CacheRepository;
use app\common\repositories\user\MemberinterestsRepository;
use app\common\repositories\user\UserBrokerageRepository;
use crmeb\basic\BaseController;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\user\UserBillRepository;
use app\common\repositories\user\UserRepository;
use app\common\repositories\user\UserVisitRepository;
use crmeb\services\MiniProgramService;
use crmeb\services\PhpMailerService;
use crmeb\services\YunxinSmsService;
use think\App;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Cache;

class User extends BaseController
{
    public $repository;
    public $user;

    public function __construct(App $app, UserRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
        $this->user = $this->request->userInfo();
    }

    /**
     * @return mixed
     * @author xaboy
     * @day 2020/6/22
     */
    public function spread_image()
    {
        $type = $this->request->param('type');
        $res = $type == 'routine'
            ? $this->repository->routineSpreadImage($this->user)
            : $this->repository->wxSpreadImage($this->user);
        return app('json')->success($res);
    }

    public function spread_image_v2()
    {
        $type = $this->request->param('type');
        $user = $this->user;
        $siteName = systemConfig('site_name');
        $qrcode = $type == 'routine'
            ? $this->repository->mpQrcode($user)
            : $this->repository->wxQrcode($user);
        $poster = systemGroupData('spread_banner');
        $lang = in_array(input('lang'), ['english', 'spanish']) ? input('lang') : 'chinese';
        if($lang != 'chinese'){
            foreach ($poster as $k=>$v){
                $poster[$k]['pic'] = $v["pic_$lang"];
            }
        }
        $invite = [
            'chinese' => "邀请您加入",
            'english' => 'We invite you to join us',
            'spanish'  => 'Te invitamos a unirte'
        ];
        $nickname = $user['nickname'];
        $mark = $invite[$lang] . $siteName;
        return app('json')->success(compact('qrcode', 'poster', 'nickname', 'mark'));
    }

    public function spread_info()
    {
        $user = $this->user;
        $make = app()->make(UserBrokerageRepository::class);
        $user->append(['one_level_count', 'lock_brokerage', 'two_level_count', 'spread_total', 'yesterday_brokerage', 'total_extract', 'total_brokerage', 'total_brokerage_price']);
        $show_brokerage = (bool)$make->search(['type' => 0])->count();
        $data = [
            'total_brokerage_price' => $user->total_brokerage_price,
            'lock_brokerage' => $user->lock_brokerage,
            'one_level_count' => $user->one_level_count,
            'two_level_count' => $user->two_level_count,
            'spread_total' => $user->spread_total,
            'yesterday_brokerage' => $user->yesterday_brokerage,
            'total_extract' => $user->total_extract,
            'total_brokerage' => $user->total_brokerage,
            'brokerage_price' => $user->brokerage_price,
            'show_brokerage' => $show_brokerage,
            'brokerage' => $show_brokerage ? ($user->brokerage ?: ['brokerage_level' => 0, 'brokerage_name' => '普通分销员']) : null,
            'now_money' => $user->now_money,
            'broken_day' => (int)systemConfig('lock_brokerage_timer'),
            'user_extract_min' => (int)systemConfig('user_extract_min'),
        ];
        return app('json')->success($data);
    }

    public function brokerage_all()
    {
        return app('json')->success(app()->make(UserBrokerageRepository::class)->all(0));
    }

    public function brokerage_info()
    {
        $make = app()->make(UserBrokerageRepository::class);

        $user = $this->user;
        $brokerage = $user->brokerage;
        $next_brokerage = $make->getNextLevel($user->brokerage_level) ?: $brokerage;
        $brokerage_rate = null;
        if ($next_brokerage || $brokerage) {
            $brokerage_rate = $make->getLevelRate($user, $next_brokerage);
        }
        $down_brokerage = null;
        if ($next_brokerage) {
            $down_brokerage = $make->getNextLevel($next_brokerage->brokerage_level);
        }
        $lang = get_multi_lang();
        $brokerage_name = [
            'chinese'   => "普通分销员",
            'english'   => "General distributor",
            'spanish'   => "Agente de distribución general"
        ];
        $brokerage = $brokerage ?: ['brokerage_level' => 0, 'brokerage_name' => $brokerage_name[$lang]];
        return app('json')->success(compact('brokerage', 'next_brokerage', 'brokerage_rate', 'down_brokerage'));
    }

    public function brokerage_notice()
    {
        $user = $this->user;
        if (!$user->brokerage_level) {
            return app('json')->fail(lang('Without_notice'));
        }
        $make = app()->make(CacheRepository::class);
        $key = 'notice_' . $user->uid . '_' . $user->brokerage_level;
        if ($make->getResult($key)) {
            return app('json')->fail(lang('have_notified'));
        }
        $make->create(['key' => $key, 'result' => 1, 'expire_time' => 0]);
        $userBrokerageRepository = app()->make(UserBrokerageRepository::class);
        return app('json')->success(['type' => $userBrokerageRepository->getNextLevel($user->brokerage_level) ? 'level' : 'top']);
    }

    /**
     * @param UserBillRepository $billRepository
     * @return mixed
     * @author xaboy
     * @day 2020/6/22
     */
    public function bill(UserBillRepository $billRepository)
    {
        [$page, $limit] = $this->getPage();
        return app('json')->success($billRepository->userList([
            'now_money' => $this->request->param('type', 0),
            'status' => 1,
        ], $this->request->uid(), $page, $limit));
    }

    /**
     * @param UserBillRepository $billRepository
     * @return mixed
     * @author xaboy
     * @day 2020/6/22
     */
    public function brokerage_list(UserBillRepository $billRepository)
    {
        [$page, $limit] = $this->getPage();
        return app('json')->success($billRepository->userList([
            'category' => 'brokerage',
        ], $this->request->uid(), $page, $limit));
    }

    /**
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/6/22
     */
    public function spread_order()
    {
        [$page, $limit] = $this->getPage();
        return app('json')->success($this->repository->subOrder($this->request->uid(), $page, $limit));
    }

    /**
     * TODO
     * @return mixed
     * @author Qinii
     * @day 2020-06-18
     */
    public function binding()
    {
        $data = $this->request->params(['phone', 'sms_code']);
        if (!$data['sms_code'] || !(YunxinSmsService::create())->checkSmsCode($data['phone'], $data['sms_code'],'binding')) return app('json')->fail(lang('The_verification_code_is_incorrect'));
        $user = $this->repository->emailOrphoneByUser($data['phone']);
        if ($user) {
            $data = ['phone' => $data['phone']];
        } else {
            $data = ['account' => $data['phone'], 'phone' => $data['phone']];
        }
        $this->repository->update($this->request->uid(), $data);
        return app('json')->success(lang('Binding_success'));
    }

    /**
     * TODO 小程序获取手机号绑定
     * @author Qinii
     * @day 10/11/21
     */
    public function mpPhone()
    {
        $code = $this->request->param('code');
        $iv = $this->request->param('iv');
        $encryptedData = $this->request->param( 'encryptedData');
        $miniProgramService = MiniProgramService::create();
        $userInfoCong = $miniProgramService->getUserInfo($code);
        $session_key = $userInfoCong['session_key'];

        $data = $miniProgramService->encryptor($session_key, $iv, $encryptedData);

        $user = $this->repository->accountByUser($data['purePhoneNumber']);
        if ($user) {
            $data = ['phone' => $data['purePhoneNumber']];
        } else {
            $data = ['account' => $data['purePhoneNumber'], 'phone' => $data['purePhoneNumber']];
        }
        $this->repository->update($this->request->uid(), $data);
        return app('json')->success(lang('Binding_success'));
    }
    /**
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/6/22
     */
    public function spread_list()
    {
        [$level, $sort, $nickname] = $this->request->params(['level', 'sort', 'keyword'], true);
        $uid = $this->request->uid();
        [$page, $limit] = $this->getPage();
        return app('json')->success($level == 2
            ? $this->repository->getTwoLevelList($uid, $nickname, $sort, $page, $limit)
            : $this->repository->getOneLevelList($uid, $nickname, $sort, $page, $limit));
    }

    /**
     * @return mixed
     * @author xaboy
     * @day 2020/6/22
     */
    public function spread_top()
    {
        [$page, $limit] = $this->getPage();
        $type = $this->request->param('type', 0);
        return app('json')->success($type == 1
            ? $this->repository->spreadMonthTop($page, $limit)
            : $this->repository->spreadWeekTop($page, $limit));
    }

    /**
     * @return mixed
     * @author xaboy
     * @day 2020/6/22
     */
    public function brokerage_top()
    {
        [$page, $limit] = $this->getPage();
        $type = $this->request->param('type', 'week');
        $uid = $this->request->uid();
        return app('json')->success($type == 'month'
            ? $this->repository->brokerageMonthTop($uid, $page, $limit)
            : $this->repository->brokerageWeekTop($uid, $page, $limit));
    }

    public function history(UserVisitRepository $repository)
    {
        $uid = $this->request->uid();
        [$page, $limit] = $this->getPage();
        return app('json')->success($repository->getHistory($uid, $page, $limit));
    }

    public function deleteHistory($id, UserVisitRepository $repository)
    {
        $uid = $this->request->uid();

        if (!$repository->getWhereCount(['user_visit_id' => $id, 'uid' => $uid]))
            return app('json')->fail(lang('Data_does_not_exist'));
        $repository->delete($id);
        return app('json')->success(lang('successfully_delete'));
    }

    public function deleteHistoryBatch(UserVisitRepository $repository)
    {
        $uid = $this->request->uid();
        $data = $this->request->param('ids');
        if(!empty($data) && is_array($data)){
            foreach ($data as $id){
                if (!$repository->getWhereCount(['user_visit_id' => $id, 'uid' => $uid]))
                    return app('json')->fail(lang('Data_does_not_exist'));
            }
            $repository->batchDelete($data,null);
        }
        if($data == 1)
            $repository->batchDelete(null,$uid);

        return app('json')->success(lang('successfully_delete'));
    }

    public function account()
    {
        $user = $this->user;
        if (!$user->phone) return app('json')->fail(lang('Please_bind_your_mobile_phone_number_first'));
        return app('json')->success($this->repository->selfUserList($user->phone,$user->email));
    }

    public function switchUser()
    {
        $uid = (int)$this->request->param('uid');
        if (!$uid) return app('json')->fail(lang('The_user_does_not_exist'));
        $userInfo = $this->user;
        //if (!$userInfo->phone) return app('json')->fail(lang('Please_bind_your_mobile_phone_number_first'));
        $user = $this->repository->switchUser($userInfo, $uid);
        $tokenInfo = $this->repository->createToken($user);
        $this->repository->loginAfter($user);
        return app('json')->success($this->repository->returnToken($user, $tokenInfo));
    }

    public function edit()
    {
        $data = $this->request->params(['avatar','nickname','phone']);
        $uid = (int)$this->request->param('uid');
        if (!$uid) return app('json')->fail(lang('The_user_does_not_exist'));

        if(empty($data['avatar'])) unset($data['avatar']);
        if(empty($data['nickname'])) unset($data['nickname']);
        if(empty($data)) return app('json')->fail(lang('parameter_error'));
        $this->repository->update($uid,$data);
        return app('json')->success(lang('modify_successfully'));
    }

    public function bindEmail()
    {
        $data = $this->request->params(['email','sms_code','bind_email','uid']);
        if (!PhpMailerService::checkSmsCode($data['email'], $data['sms_code'], 'login'))
            return app('json')->fail(lang('The_verification_code_is_incorrect'));
        $uid = (int)$data['uid'];
        if (!$uid) return app('json')->fail(lang('The_user_does_not_exist'));

        $update = [
            'email' => $data['bind_email']
        ];
        $this->repository->update($uid,$update);
        return app('json')->success(lang('modify_successfully'));
    }

    /**
     * 用户认证
     * @return mixed
     * @throws DbException
     * @author Blue
     */
    public function editAccount()
    {
        $data = $this->request->params(['account_type','account_name','id_card','TFN','CURP','company_address','contacts','contacts_area','contacts_phone','contacts_email','file_url']);
        $uid = $this->request->uid();
        if (!$uid) return app('json')->fail(lang('The_user_does_not_exist'));
        $data['audit_status'] = 3;
        if(empty($data)) return app('json')->fail(lang('parameter_error'));
        $this->repository->update($this->request->uid(),$data);

        return app('json')->success(lang('modify_successfully'));
    }

    public function chagePassword()
    {
        $data = $this->request->params(['password', 'sms_code']);
        if (!$data['sms_code'] || !(YunxinSmsService::create())->checkSmsCode($data['phone'], $data['sms_code'],'binding')) return app('json')->fail('验证码不正确');
        $user = $this->repository->emailOrphoneByUser($data['phone']);
        if ($user) {
            $data = ['phone' => $data['phone']];
        } else {
            $data = ['account' => $data['phone'], 'phone' => $data['phone']];
        }
        $this->repository->update($this->request->uid(), $data);
        return app('json')->success(lang('Binding_success'));
    }

    public function getAgree($key)
    {
        $make = app()->make(CacheRepository::class);
        $data = $make->getResult($key);
        return app('json')->success($data);
    }

    public function integralInfo(UserBillRepository $make)
    {
        if (!systemConfig('integral_status')) {
            return app('json')->fail(lang('The_integral_function_is_disabled'));
        }

        $integral = $this->user->integral;
        $lockIntegral = $make->lockIntegral($this->user->uid);
        $deductionIntegral = $make->deductionIntegral($this->user->uid);
        $totalGainIntegral = $make->totalGainIntegral($this->user->uid);
        $make1 = app()->make(IntegralRepository::class);
        $nextClearDay = $make1->getTimeoutDay();
        $status = $nextClearDay < strtotime('+20 day');
        $invalidDay = $make1->getInvalidDay();
        if ($status && $integral > 0 && $invalidDay) {
            $validIntegral = $make->validIntegral($this->user->uid, date('Y-m-d H:i:s', $invalidDay), date('Y-m-d H:i:s', $nextClearDay));
            if ($integral > $validIntegral) {
                $nextClearIntegral = (int)bcsub($integral, $validIntegral, 0);
            } else {
                $nextClearIntegral = 0;
            }
        } else {
            $nextClearIntegral = 0;
        }
        $nextClearDay = date('m月d日', $nextClearDay);
        $clear = compact('nextClearDay', 'status', 'nextClearIntegral');

        return app('json')->success(compact('integral', 'lockIntegral', 'deductionIntegral', 'totalGainIntegral', 'clear'));
    }

    public function integralList(UserBillRepository $repository)
    {
        if (!systemConfig('integral_status')) {
            return app('json')->fail(lang('The_integral_function_is_disabled'));
        }
        [$page, $limit] = $this->getPage();
        $data = $repository->userList(['category' => 'integral'], $this->user->uid, $page, $limit);
        return app('json')->success($data);
    }

    public function services()
    {
        $uid = $this->user->uid;
        $where = $this->request->params(['is_verify', 'customer']);

        return app('json')->success(app()->make(StoreServiceRepository::class)->getServices($uid, $where));
    }

    public function memberInfo()
    {
        if (!systemConfig('member_status')) return app('json')->fail(lang('The_membership_function_is_not_enabled'));
        $make = app()->make(UserBrokerageRepository::class);
        $data['uid'] = $this->user->uid;
        $data['avatar'] = $this->user->avatar;
        $data['nickname'] = $this->user->nickname;
        $data['member_value'] = $this->user->member_value;
        $data['member'] = $this->user->member;
        $next_level = $make->getNextLevel($this->user->member_level,1);
        if (!$next_level &&  $data['member']) {
            $next_level = $this->user->member->toArray();
            $next_level['brokerage_rule']['value'] = 0;
        }
        $data['next_level'] = $next_level;
        $data['interests'] = app()->make(MemberinterestsRepository::class)->getInterestsByLevel($this->user->member_level,1);
        $data['today'] = app()->make(UserBillRepository::class)->search([
            'category' => 'sys_members',
            'uid' => $this->user->uid,
            'day' => date('Y-m-d',time())
        ])->sum('number');
        $config_key = ['member_pay_num', 'member_sign_num', 'member_reply_num', 'member_share_num'];
        if (systemConfig('community_status')) $config_key[] = 'member_community_num';
        $data['config'] = systemConfig($config_key);
        return app('json')->success($data);
    }

    public function notice()
    {
        $type = $this->request->param('type');
        if (empty($type))  return app('json')->fail(lang('parameter_error'));

        $arr = [
            '0' => 'brokerage_level',
            '1' => 'member_level',
        ];
        $filed = $arr[$type];
        if (!$this->user->$filed) {
            return app('json')->fail(lang('Without_notice'));
        }

        $make = app()->make(CacheRepository::class);
        $key = 'notice_'.$filed.'_'.$this->user->uid;
        if ($ret = $make->getWhere(['key' => $key])) {
            $userBrokerageRepository = app()->make(UserBrokerageRepository::class);
            $level = app()->make(UserBrokerageRepository::class)->getWhere(
                ['brokerage_level' => $ret->result, 'type' => $type],
                'brokerage_name,brokerage_icon,brokerage_rule'
            );
            $next_level = $userBrokerageRepository->getNextLevel($this->user->$filed, $type);
            $ret->delete();
            $type = $next_level ? 'level' : 'top';
            return app('json')->success(compact('type', 'level'));
        }
        return app('json')->fail(lang('have_notified'));

    }
}
