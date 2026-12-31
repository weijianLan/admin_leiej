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


namespace app\common\repositories\store\service;


use app\common\dao\store\service\StoreServiceDao;
use app\common\repositories\BaseRepository;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Route;

/**
 * Class StoreServiceRepository
 * @package app\common\repositories\store\service
 * @author xaboy
 * @day 2020/5/29
 * @mixin StoreServiceDao
 */
class StoreServiceRepository extends BaseRepository
{
    /**
     * StoreServiceRepository constructor.
     * @param StoreServiceDao $dao
     */
    public function __construct(StoreServiceDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param array $where
     * @param $page
     * @param $limit
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/5/29
     */
    public function getList(array $where, $page, $limit)
    {
        $query = $this->dao->search($where)->with(['user' => function ($query) {
            $query->field('nickname,avatar,uid');
        }]);
        $count = $query->count();
        $list = $query->page($page, $limit)->select();
        return compact('count', 'list');
    }

    /**
     * @return Form
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020/5/29
     */
    public function form()
    {
        return Elm::createForm(Route::buildUrl('merchantServiceCreate')->build(), [
            Elm::frameImage('uid', lang('user'), '/' . config('admin.merchant_prefix') . '/setting/userList?field=uid&type=1')->prop('srcKey', 'src')->width('675px')->height('500px')->modal(['modal' => false]),
            Elm::frameImage('avatar', lang('customer_service_avata'), '/' . config('admin.merchant_prefix') . '/setting/uploadPicture?field=avatar&type=1')->width('896px')->height('480px')->props(['footer' => false])->modal(['modal' => false]),
            Elm::input('nickname', lang('customer_service_nickname'))->required()->placeholder(lang('please_enter').lang('customer_service_nickname')),
            Elm::switches('status', lang('customer_service_status'), 1)->activeValue(1)->inactiveValue(0)->inactiveText(lang('Closed'))->activeText(lang('Open')),
//            Elm::switches('notify', '订单通知', 1)->activeValue(1)->inactiveValue(0)->inactiveText(lang('Closed'))->activeText(lang('Open'))->control([
//                [
//                    'value' => 1,
//                    'rule' => [
//                        Elm::input('phone', '通知电话')
//                    ]
//                ]
//            ])->hiddenStatus(),
//            Elm::switches('customer', '手机端订单管理', 1)->activeValue(1)->inactiveValue(0)->inactiveText(lang('Closed'))->activeText(lang('Open'))->hiddenStatus(),
            Elm::number('sort', lang('sort'), 0),
            Elm::switches('is_verify', lang('enable_verification'), 1)->activeValue(1)->inactiveValue(0)->inactiveText(lang('Closed'))->activeText(lang('Open'))->hiddenStatus(),
        ])->setTitle(lang('add_customer_service'));
    }

    /**
     * @param $id
     * @return Form
     * @throws FormBuilderException
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/5/29
     */
    public function updateForm($id)
    {
        $service = $this->dao->getWith($id, ['user' => function ($query) {
            $query->field('avatar,uid');
        }])->toArray();
        $service['uid'] = ['id' => $service['uid'], 'src' => $service['user']['avatar']];
        unset($service['user']);
        return $this->form()->formData($service)->setTitle(lang('edit_form'))->setAction(Route::buildUrl('merchantServiceUpdate', compact('id'))->build());
    }

    /**
     * @param $merId
     * @param $uid
     * @return array|mixed|\think\Model|null
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author xaboy
     * @day 2020/5/29
     */
    public function getChatService($merId, $uid)
    {
        $logRepository = app()->make(StoreServiceLogRepository::class);
        $lastServiceId = $logRepository->getLastServiceId($merId, $uid);
        $service = null;
        if ($lastServiceId)
            $service = $this->getValidServiceInfo($lastServiceId);
        if ($service) return $service;
        $service = $this->dao->getRandService($merId);
        if ($service) return $service;
    }

    public function getServices($uid, array $where = [])
    {
        $lang = get_multi_lang();
        $where['uid'] = $uid;
        $where['status'] = 1;
        return $this->search($where)->with(['merchant' => function ($query) use($lang){
            if (strcmp($lang,'chinese') != 0)
                $query->field("mer_id,mer_avatar,mer_name_$lang as mer_name");
            else
                $query->field('mer_id,mer_avatar,mer_name');
        }])->select();
    }
}
