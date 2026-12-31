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
namespace app\controller\api\server;

use app\common\repositories\store\order\StoreCartRepository;
use app\common\repositories\store\product\ProductLabelRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\store\service\StoreServiceRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use app\validate\merchant\StoreProductValidate;
use crmeb\basic\BaseController;
use crmeb\services\UploadService;
use think\App;
use think\exception\HttpResponseException;

class StoreProduct extends BaseController
{
    protected $merId;
    protected $repository;

    public function __construct(App $app, ProductRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
        $this->merId = $this->request->route('merId');
    }

    /**
     * TODO 头部统计
     * @param $merId
     * @return \think\response\Json
     * @author Qinii
     * @day 8/24/21
     */
    public function title($merId)
    {
        return app('json')->success($this->repository->getFilter($merId, '', 0));
    }

    /**
     * TODO 列表
     * @param $merId
     * @return \think\response\Json
     * @author Qinii
     * @day 8/24/21
     */
    public function lst($merId)
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['cate_id', 'keyword', ['type',20], 'mer_cate_id', 'is_gift_bag', 'status', 'us_status', 'product_id', 'mer_labels','order']);
        $where = array_merge($where, $this->repository->switchType($where['type'], $merId, 0));
        return app('json')->success($this->repository->getList($merId, $where, $page, $limit));
    }

    /**
     * TODO 添加
     * @param $merId
     * @param StoreProductValidate $validate
     * @return \think\response\Json
     * @author Qinii
     * @day 8/24/21
     */
    public function create($merId, StoreProductValidate $validate)
    {
        $data = $this->checkParams($validate);
        $data['mer_id'] = $merId;
        $data['is_gift_bag'] = 0;
        $this->repository->check($data, $merId);
        $merchant = app()->make(MerchantRepository::class)->get($merId);

        $data['status'] = $merchant->is_audit ? 0 : 1;

        $data['mer_status'] = ($merchant['is_del'] || !$merchant['mer_state'] || !$merchant['status']) ? 0 : 1;
        $data['rate'] = 5;
        $this->repository->create($data, 0, 1);

        return app('json')->success(lang('successfully_added'));
    }

    /**
     * TODO 编辑
     * @param $merId
     * @param $id
     * @param StoreProductValidate $validate
     * @return \think\response\Json
     * @author Qinii
     * @day 8/24/21
     */
    public function update($merId, $id, StoreProductValidate $validate)
    {
        $merchant = app()->make(MerchantRepository::class)->get($merId);
        $data = $this->checkParams($validate);
        if (!$this->repository->merExists($merId, $id))
            return app('json')->fail(lang('Data_does_not_exist'));
        $this->repository->check($data, $merId);
        $pro = $this->repository->getWhere(['product_id' => $id]);
        if ($pro->status == -2) {
            $data['status'] = 0;
        } else {
            $data['status'] = $merchant->is_audit ? 0 : 1;
        }
        $data['mer_status'] = ($merchant['is_del'] || !$merchant['mer_state'] || !$merchant['status']) ? 0 : 1;
        $data['mer_id'] = $merId;
        $this->repository->edit($id, $data, $merId, 0, 1);
        return app('json')->success(lang('Edit_success'));
    }

    public function checkParams(StoreProductValidate $validate)
    {
        $params = [
            "image", "slider_image", "store_name", "store_info", "keyword", "bar_code", ["brand_id", 0], "guarantee_template_id",
            "cate_id", "mer_cate_id", "unit_name", "sort", "is_show", "is_good", ['is_gift_bag', 0], 'once_count', 'integral_rate', "video_link",
            "temp_id", "content", "spec_type", "extension_type", "attr", "attrValue", ['give_coupon_ids', []], 'mer_labels', ['delivery_way',2], 'delivery_free'
        ];
        $data = $this->request->params($params);
        app()->make(ProductLabelRepository::class)->checkHas($this->merId, $data['mer_labels']);
        $validate->check($data);
        return $data;
    }

    /**
     * TODO 详情
     * @param $merId
     * @param $id
     * @return \think\response\Json
     * @author Qinii
     * @day 8/24/21
     */
    public function detail($merId, $id)
    {
        if (!$this->repository->merExists($merId, $id))
            return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success($this->repository->getAdminOneProduct($id, 0, 1));
    }

    /**
     * TODO 修改状态
     * @param $merId
     * @param $id
     * @return \think\response\Json
     * @author Qinii
     * @day 8/24/21
     */
    public function switchStatus($merId, $id)
    {
        $status = $this->request->param('status', 0) == 1 ? 1 : 0;
        if (!$this->repository->merExists($merId, $id))
            return app('json')->fail(lang('Data_does_not_exist'));
        $this->repository->switchStatus([$id], ['is_show' => $status]);
        return app('json')->success(lang('modify_successfully'));
    }

    /**
     * TODO 加入回收站
     * @param $merId
     * @param $id
     * @return \think\response\Json
     * @author Qinii
     * @day 8/24/21
     */
    public function delete($merId, $id)
    {
        if (!$this->repository->merExists($merId, $id))
            return app('json')->fail(lang('Data_does_not_exist'));
        if ($this->repository->getWhereCount(['product_id' => $id, 'is_show' => 1, 'status' => 1]))
            return app('json')->fail(lang('Goods_on_the_shelves'));
        $this->repository->delete($id);
        return app('json')->success(lang('Transfer_to_the_recycle_bin'));
    }

    public function config($merId)
    {
        $data['extension_status'] = systemConfig('extension_status');
        $data['integral_status'] = 0;
        $data['integral_rate'] = 0;
        if(systemConfig('integral_status') && merchantConfig($merId,'mer_integral_status')) {
            $data['integral_status'] = 1;
            $data['integral_rate'] = merchantConfig($merId,'mer_integral_rate');
        }
        $merchant = app()->make(MerchantRepository::class)->get($merId);
        $data['delivery_way'] = $merchant->delivery_way;
        return app('json')->success($data);
    }

    public function restore($id)
    {
        if (!$this->repository->merDeleteExists($this->merId, $id))
            return app('json')->fail(lang('Only_items_in_the_recycle_bin_can_be_deleted'));
        $this->repository->restore($id);
        return app('json')->success(lang('Goods_have_been_restored'));
    }

    public function destory($id)
    {
        if (!$this->repository->merDeleteExists($this->merId, $id))
            return app('json')->fail(lang('Only_items_in_the_recycle_bin_can_be_deleted'));
        if (app()->make(StoreCartRepository::class)->getProductById($id))
            return app('json')->fail(lang('Items_that_have_been_added_to_shopping_cart_cannot_be_deleted'));
        $this->repository->destory($id);
        return app('json')->success(lang('successfully_delete'));
    }

    public function updateGood($id)
    {
        $is_good = $this->request->param('is_good', 0) == 1 ? 1 : 0;
        if (!$this->repository->merExists($this->merId, $id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $this->repository->update($id, ['is_good' => $is_good]);
        return app('json')->success(lang('modify_successfully'));
    }
}
