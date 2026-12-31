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
namespace app\controller\admin\system;

use app\common\repositories\system\CacheRepository;
use crmeb\basic\BaseController;
use crmeb\services\YunxinSmsService;
use think\App;

class Cache extends BaseController
{
    /**
     * @var CacheRepository
     */
    protected $repository;

    /**
     * CacheRepository constructor.
     * @param App $app
     */
    public function __construct(App $app, CacheRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }


    /**
     * @Author:Qinii
     * @Date: 2020/9/15
     * @return mixed
     */
    public function getAgree($key)
    {
        $allow = [
            'sys_integral_rule',
            'sys_integral_rule_english',
            'sys_integral_rule_spanish',
            'sys_intention_agree',
            'sys_intention_agree_english',
            'sys_intention_agree_spanish',
            'sys_product_presell_agree',
            'sys_user_agree',
            'sys_user_agree_english',
            'sys_user_agree_spanish',
            'wechat_menus',
            'sys_receipt_agree',
            'sys_extension_agree',
            'sys_extension_agree_english',
            'sys_extension_agree_spanish',
            'sys_merchant_type',
            'sys_brokerage',
            'sys_brokerage_english',
            'sys_brokerage_spanish',
            'sys_member',
            'sys_member_english',
            'sys_member_spanish',
            ];
        if (!in_array($key, $allow)) return app('json')->fail('数据不存在');
        $data[$key] = $this->repository->getResult($key);
        if(in_array($key."_english", $allow)){
            $data[$key."_english"] = $this->repository->getResult($key."_english");
        }
        if(in_array($key."_spanish", $allow)){
            $data[$key."_spanish"] = $this->repository->getResult($key."_spanish");
        }
        $lang = get_multi_lang();
        if (strcmp($lang,'chinese') != 0 && (in_array($key."_english", $allow) || in_array($key."_spanish", $allow))){
            $data[$key] = $data[$key."_".$lang];
        }

        return app('json')->success($data);
    }


    /**
     * @Author:Qinii
     * @Date: 2020/9/15
     * @return mixed
     */
    public function saveAgree($key)
    {
        /**
         * sys_integral_rule 分销
         * sys_intention_agree 积分
         * sys_product_presell_agree 预售
         * sys_user_agree 用户
         * wechat_menus
         * sys_extension_agree
         *
         */
        $allow = [
            'sys_integral_rule',
            'sys_integral_rule_english',
            'sys_integral_rule_spanish',
            'sys_intention_agree',
            'sys_intention_agree_english',
            'sys_intention_agree_spanish',
            'sys_product_presell_agree',
            'sys_user_agree',
            'sys_user_agree_english',
            'sys_user_agree_spanish',
            'wechat_menus',
            'sys_receipt_agree',
            'sys_extension_agree',
            'sys_extension_agree_english',
            'sys_extension_agree_spanish',
            'sys_merchant_type',
            'sys_brokerage',
            'sys_brokerage_english',
            'sys_brokerage_spanish',
            'sys_member',
            'sys_member_english',
            'sys_member_spanish',
        ];
        if (!in_array($key, $allow)) return app('json')->fail('KEY不存在');

        $value = $this->request->param('agree');
        $this->repository->save($key, $value);
        if($this->request->param('agree_english')){
            $value_english = $this->request->param('agree_english');
            $this->repository->save($key."_english", $value_english);
        }
        if($this->request->param('agree_spanish')){
            $value_spanish = $this->request->param('agree_spanish');
            $this->repository->save($key."_spanish", $value_spanish);
        }
        return app('json')->success('保存成功');
    }
}
