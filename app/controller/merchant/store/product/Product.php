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

namespace app\controller\merchant\store\product;

use app\common\repositories\store\GuaranteeTemplateRepository;
use app\common\repositories\store\order\StoreCartRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\product\ProductLabelRepository;
use app\common\repositories\store\product\SpuRepository;
use app\common\services\BaiduTranslateService;
use crmeb\jobs\ChangeSpuStatusJob;
use crmeb\services\UploadService;
use think\App;
use crmeb\basic\BaseController;
use app\validate\merchant\StoreProductValidate as validate;
use app\common\repositories\store\product\ProductRepository as repository;
use think\exception\ValidateException;

class Product extends BaseController
{
    protected  $repository ;

    /**
     * Product constructor.
     * @param App $app
     * @param repository $repository
     */
    public function __construct(App $app ,repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @return mixed
     */
    public function lst()
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['cate_id','keyword',['type',1],'mer_cate_id','is_gift_bag','status','us_status','product_id','mer_labels','order']);
        $where = array_merge($where,$this->repository->switchType($where['type'],$this->request->merId(),0));
        return app('json')->success($this->repository->getList($this->request->merId(),$where, $page, $limit));
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @param $id
     * @return mixed
     */
    public function detail($id)
    {
        if(!$this->repository->merExists($this->request->merId(),$id))
            return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success($this->repository->getAdminOneProduct($id,null));
    }


    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @param validate $validate
     * @return mixed
     */
    public function create(validate $validate)
    {
        $merchant = $this->request->merchant();
        $data = $this->checkParams($validate);
        $data['mer_id'] = $this->request->merId();
        if ($data['is_gift_bag'] && !$this->repository->checkMerchantBagNumber($data['mer_id']))
            return app('json')->fail('礼包数量超过数量限制');
        $this->repository->check($data,$this->request->merId());
        $data['status'] = $this->request->merchant()->is_audit ? 0 : 1;
        $data['mer_status'] = ($merchant['is_del'] || !$merchant['mer_state'] || !$merchant['status']) ? 0 : 1;
        $data['rate'] = 5;
        $this->repository->create($data,0);
        return app('json')->success(lang('successfully_added'));
    }

    public function copy($id)
    {
        $merId = $this->request->merId();
        if (!$this->repository->merExists($merId, $id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $source = $this->repository->getWhere(['product_id' => $id]);
        if (!$source || $source->is_del || (int)$source->product_type !== 0)
            return app('json')->fail(lang('Data_does_not_exist'));

        $merchant = $this->request->merchant();
        $data = [
            'store_name' => $source->store_name . ' copy',
            'store_name_english' => $source->store_name_english . ' copy',
            'store_name_spanish' => $source->store_name_spanish . ' copy',
            'is_show' => 0,
            'status' => $merchant->is_audit ? 0 : 1,
            'mer_status' => ($merchant['is_del'] || !$merchant['mer_state'] || !$merchant['status']) ? 0 : 1,
            'mer_id' => $merId,
            'product_type' => 0,
        ];
        $this->repository->productCopy((int)$id, $data, 0);

        return app('json')->success(lang('successfully_added'));
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @param $id
     * @param validate $validate
     * @return mixed
     */
    public function update($id,validate $validate)
    {
        $merchant = $this->request->merchant();
        $data = $this->checkParams($validate);
        if (!$this->repository->merExists($this->request->merId(), $id))
            return app('json')->fail(lang('Data_does_not_exist'));
        $this->repository->check($data, $this->request->merId());
        $pro = $this->repository->getWhere(['product_id' => $id]);
        if ($pro->status == -2) {
            $data['status'] = 0;
        } else {
            $data['status'] = $this->request->merchant()->is_audit ? 0 : 1;
        }
        $data['is_show'] = isset($data['is_show']) ? (int)$data['is_show'] : (int)$pro->is_show;
        $data['mer_status'] = ($merchant['is_del'] || !$merchant['mer_state'] || !$merchant['status']) ? 0 : 1;
        $data['mer_id'] = $this->request->merId();
        $this->repository->edit($id, $data, $this->request->merId(), 0);
        return app('json')->success(lang('Edit_success'));
    }

    public function updatePrice($id,validate $validate)
    {
        $merchant = $this->request->merchant();
        $data = $this->checkParams($validate);
        if (!$this->repository->merExists($this->request->merId(), $id))
            return app('json')->fail(lang('Data_does_not_exist'));
        $this->repository->check($data, $this->request->merId());
        $data['mer_status'] = ($merchant['is_del'] || !$merchant['mer_state'] || !$merchant['status']) ? 0 : 1;
        $data['mer_id'] = $this->request->merId();
        $product = $this->repository->getWhere(['product_id' => $id]);
        $data['is_show'] = isset($data['is_show']) ? (int)$data['is_show'] : (int)$product->is_show;
        $data['status'] = 1;
        $this->repository->edit($id, $data, $this->request->merId(), 0);
        return app('json')->success(lang('Edit_success'));
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @param $id
     * @return mixed
     */
    public function delete($id)
    {
        if(!$this->repository->merExists($this->request->merId(),$id))
            return app('json')->fail(lang('Data_does_not_exist'));
        if($this->repository->getWhereCount(['product_id' => $id,'is_show' => 1,'status' => 1]))
            return app('json')->fail(lang('Goods_on_the_shelves'));
        $this->repository->delete($id);
        //queue(ChangeSpuStatusJob::class,['product_type' => 0,'id' => $id]);
        return app('json')->success(lang('Transfer_to_the_recycle_bin'));
    }


    public function destory($id)
    {
        if(!$this->repository->merDeleteExists($this->request->merId(),$id))
            return app('json')->fail(lang('Only_items_in_the_recycle_bin_can_be_deleted'));
        if(app()->make(StoreCartRepository::class)->getProductById($id))
            return app('json')->fail(lang('Items_that_have_been_added_to_shopping_cart_cannot_be_deleted'));
        $this->repository->destory($id);
        return app('json')->success(lang('successfully_delete'));
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @param int $id
     * @return mixed
     */
    public function switchStatus($id)
    {
        $status = $this->request->param('status', 1) == 1 ? 1 : 0;
        if(!$this->repository->merExists($this->request->merId(),$id))
            return app('json')->fail(lang('Data_does_not_exist'));
        $this->repository->switchStatus([$id], ['is_show' => $status]);
        return app('json')->success(lang('modify_successfully'));
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @return mixed
     */
    public function getStatusFilter()
    {
        return app('json')->success($this->repository->getFilter($this->request->merId(),lang('commodity'),0));
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/8
     * @Time: 14:39
     * @param validate $validate
     * @return array
     */
    public function checkParams(validate $validate)
    {
        $params = [
            "image", "demo_address","demo_num","slider_image", "store_name", "store_info", "keyword", "bar_code", ["brand_id",0],"guarantee_template_id",
            "cate_id", "mer_cate_id", "unit_name", "sort" , "is_show", "is_good",'is_gift_bag','once_count','integral_rate', "video_link",
            "temp_id", "content", "content_english", "content_spanish", "spec_type","extension_type", "attr", "attrValue",['give_coupon_ids',[]],'mer_labels','delivery_way','delivery_free',
            "store_name_english","store_name_spanish","store_info_english","store_info_spanish","keyword_english","keyword_spanish","unit_name_english","unit_name_spanish","to_days","to_days_int"// 多语言兼容
        ];
        $data = $this->request->params($params);
        app()->make(ProductLabelRepository::class)->checkHas($this->request->merId(),$data['mer_labels']);
        $validate->check($data);
        return $data;
    }

    /**
     * TODO
     * @return mixed
     * @author Qinii
     * @day 2020-06-24
     */
    public function config()
    {
        $data['extension_status'] = systemConfig('extension_status');
        $data['integral_status'] = 0;
        $data['integral_rate'] = 0;
        if(systemConfig('integral_status') && merchantConfig($this->request->merId(),'mer_integral_status')) {
            $data['integral_status'] = 1;
            $data['integral_rate'] = merchantConfig($this->request->merId(),'mer_integral_rate');
        }
        $data['delivery_way'] = $this->request->merchant()->delivery_way ? $this->request->merchant()->delivery_way : [2];
        return app('json')->success($data);
    }

    public function autoTranslate(BaiduTranslateService $translateService)
    {
        $data = $this->request->params(['store_name_spanish', 'store_info_spanish', 'unit_name_spanish', 'content_spanish']);
        return app('json')->success($translateService->translateProductFields($data));
    }


    /**
     * TODO
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-07-03
     */
    public function restore($id)
    {
        if(!$this->repository->merDeleteExists($this->request->merId(),$id))
            return app('json')->fail('只能恢复回收站的商品');
        $this->repository->restore($id);
        return app('json')->success(lang('Goods_have_been_restored'));
    }

    /**
     * @return \think\response\Json
     * @throws \think\Exception
     * @author xaboy
     * @day 2020/11/16
     */
    public function temp_key()
    {
        $upload = UploadService::create();
        $re = $upload->getTempKeys();
        return app('json')->success($re);
    }

    public function updateSort($id)
    {
        $sort = $this->request->param('sort');
        $this->repository->updateSort($id,$this->request->merId(),['sort' => $sort]);
        return app('json')->success(lang('modify_successfully'));
    }

    public function preview()
    {
        $data = $this->request->param();
        $data['merchant'] = [
            'mer_name' => $this->request->merchant()->mer_name,
            'is_trader' => $this->request->merchant()->is_trader,
            'mer_avatar' => $this->request->merchant()->mer_avatar,
            'product_score' => $this->request->merchant()->product_score,
            'service_score' => $this->request->merchant()->service_score,
            'postage_score' => $this->request->merchant()->postage_score,
            'service_phone' => $this->request->merchant()->service_phone,
            'care_count' => $this->request->merchant()->care_count,
            'type_name' => $this->request->merchant()->type_name->type_name ?? '',
            'care' => true,
            'recommend' => $this->request->merchant()->recommend,
        ];
        $data['mer_id'] = $this->request->merId();
        $data['status'] =  1;
        $data['mer_status'] = 1;
        $data['rate'] = 5;
        return app('json')->success($this->repository->preview($data));
    }

    public function setLabels($id)
    {
        $data = $this->request->params(['mer_labels']);
        app()->make(SpuRepository::class)->setLabels($id,0,$data,$this->request->merId());
        return app('json')->success(lang('modify_successfully'));
    }

    public function getProDetail(int $id){
        return $this->repository->getWhere(['product_id' => $id]);
    }

    public function payLists()
    {
        $data = StoreOrderRepository::PAY_TYPE_B;
        return app('json')->success($data);
    }
}
