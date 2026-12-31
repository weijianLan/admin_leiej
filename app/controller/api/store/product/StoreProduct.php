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


namespace app\controller\api\store\product;

use app\common\repositories\store\GuaranteeTemplateRepository;
use app\common\repositories\store\product\SpuRepository;
use app\common\repositories\system\groupData\GroupDataRepository;
use app\common\repositories\user\UserMerchantRepository;
use app\common\repositories\user\UserRepository;
use app\controller\api\Common;
use crmeb\jobs\ChangeSpuStatusJob;
use crmeb\services\PhpMailerService;
use think\App;
use crmeb\basic\BaseController;
use app\common\repositories\store\product\ProductRepository as repository;
use think\facade\Cache;

class StoreProduct extends BaseController
{
    /**
     * @var repository
     */
    protected $repository;
    protected $userInfo;

    /**
     * StoreProduct constructor.
     * @param App $app
     * @param repository $repository
     */
    public function __construct(App $app, repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
        $this->userInfo = $this->request->isLogin() ? $this->request->userInfo() : null;
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/28
     * @return mixede
     */
    public function lst()
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['keyword', 'cate_id', 'order', 'price_on', 'price_off', 'brand_id', 'pid','star']);
        $data = $this->repository->getApiSearch(null, $where, $page, $limit, $this->userInfo);
        return app('json')->success($data);
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/30
     * @param $id
     * @return mixed
     */
    public function detail($id)
    {
        $data = $this->repository->detail($id, $this->userInfo);
        if (!$data){
            queue(ChangeSpuStatusJob::class,['id' => $id,'product_type' => 0]);
            return app(  'json')->fail(lang('Goods_don_t_exist'));
        }

        if ($this->request->isLogin()) {
            app()->make(UserMerchantRepository::class)->updateLastTime($this->request->uid(), $data->mer_id);
            $user = app()->make(UserRepository::class)->get($this->request->uid());
            if($user['facebook_pixel']){
                $server = $this->request->server();
                $cookie = $this->request->cookie();
                $contents[] = [
                    'id' => $id,
                    'quantity' => 1,
                    'item_price' => $data['price'],
                    'title' => $data['store_name']
                ];
                $customData = [
                    'currency'      => 'MXN',
                    'value'         => $data['price'],
                    'content_type'  => 'product',
                    'content_ids'   => $id,
                    'num_items'     => 1,
                    'contents'      => $contents,
                ];
                $res = Common::sendFbEvent('PageView',$customData,$user,$server,$cookie);
                $text = json_encode($res);
                $fi = fopen("PayLog/pixel_view_log.txt",'a+');
                fwrite($fi,date("Y-m-d H:i:s").' : '.'UID:'.$this->request->uid().' : '.$text. "\r\n");
                fclose($fi);
            }
        }
        return app('json')->success($data);
    }

    public function productRecommend($id){
        [$page, $limit] = $this->getPage();
        return app('json')->success($this->repository->productRecommend($id,$page, $limit));
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/30
     * @return mixed
     */
    public function recommendList()
    {
        [$page, $limit] = $this->getPage();
        return app('json')->success($this->repository->recommend($this->userInfo, null, $page, $limit));
    }

    public function qrcode($id)
    {
        $id = (int)$id;
        $param = $this->request->params(['type', ['product_type', 0]]);
        $param['product_type'] = (int)$param['product_type'];
        if (!$id || !$product = $this->repository->existsProduct($id, $param['product_type']))
            return app('json')->fail(lang('Goods_don_t_exist'));

        if ($param['type'] == 'routine') {
            $url = $this->repository->routineQrCode($id, $param['product_type'], $this->request->userInfo());
        }else{
            $url = $this->repository->wxQrCode($id, $param['product_type'], $this->request->userInfo());
        }

        if (!$url) return app('json')->fail(lang('Failed_to_generate_qr_code'));
        return app('json')->success(compact('url'));
    }

    public function getBagList()
    {
        if(!systemConfig('extension_status'))  return app('json')->fail(lang('Activity_not_open'));
        [$page, $limit] = $this->getPage();
        $where = $this->repository->bagShow();
        return app('json')->success($this->repository->getBagList($where, $page, $limit));
    }

    public function getBagrecomm()
    {
        $where = $this->repository->bagShow();
        $where['is_best'] = 1;
        return app('json')->success($this->repository->selectWhere($where)->append(['merchant']));
    }

    public function getBagExplain()
    {
        if(!systemConfig('extension_status'))  return app('json')->fail(lang('Activity_not_open'));
        $lang = in_array(input('lang'), ['english', 'spanish']) ? input('lang') : 'chinese';
        if($lang != 'chinese'){
            $promoter_explain = "promoter_explain_$lang";
        }else{
            $promoter_explain = "promoter_explain";
        }
        $data = [
            'explain' => systemConfig($promoter_explain),
            'data' => app()->make(GroupDataRepository::class)->groupData('promoter_config', 0),
        ];
        return app('json')->success($data);
    }

    public function hot($type)
    {
        [$page, $limit] = $this->getPage();
        return app('json')->success($this->repository->getApiSearch(null, ['hot_type' => $type, 'is_gift_bag' => 0, 'is_used' => 1], $page, $limit, $this->userInfo));
    }

    public function guaranteeTemplate($id)
    {
        $where = [
            'guarantee_template_id' => $id,
            'status' => 1,
        ];
        $data = $this->repository->GuaranteeTemplate($where);
        return app('json')->success($data);
    }

    public function setIncreaseTake()
    {
        $product_id = $this->request->param('product_id');
        $unique = $this->request->param('unique');
        $type = $this->request->param('type');
        if($type == 1 && !$this->userInfo['phone']) return app('json')->fail(lang('Please_bind_your_mobile_phone_number_first'));
        $this->repository->increaseTake($this->request->uid(),$unique,$type,$product_id);
        return app('json')->success(lang('Subscribe_to_the_success'));
    }

    /**
     * TODO
     * @return \think\response\Json
     * @author Qinii
     * @day 6/15/21
     */
    public function preview()
    {
        $param = $this->request->params(['key','id','product_type']);
        $data = [];
        if($param['key']){
            $data = Cache::get($param['key']);
            Cache::delete($param['key']);
        }elseif($param['id']){
            $data = $this->repository->getPreview($param);
        }
        if(!$data) return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success($data);
    }

    /**
     * 分享商品
     * @param $id
     * @return mixed
     * @author Blue
     * @day  2022/9/26
     */
    public function shareProduct($id)
    {
        $param = $this->request->params(['toEmail','content']);
        $userInfo = $this->userInfo;
        PhpMailerService::shareProduct($id,$param['toEmail'],$param['content'],$userInfo);
        return app('json')->success('success');
    }
}
