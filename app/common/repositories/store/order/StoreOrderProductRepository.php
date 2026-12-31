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


namespace app\common\repositories\store\order;


use app\common\dao\store\order\StoreOrderProductDao;
use app\common\repositories\BaseRepository;
use app\common\repositories\store\product\SpuRepository;

/**
 * Class StoreOrderProductRepository
 * @package app\common\repositories\store\order
 * @author xaboy
 * @day 2020/6/8
 * @mixin StoreOrderProductDao
 */
class StoreOrderProductRepository extends BaseRepository
{
    /**
     * StoreOrderProductRepository constructor.
     * @param StoreOrderProductDao $dao
     */
    public function __construct(StoreOrderProductDao $dao)
    {
        $this->dao = $dao;
    }

    public function getUserPayProduct(?string $keyword, int $uid, int $page, int $limit)
    {
        $query = $this->dao->getUserPayProduct($keyword, $uid)->group('product_id');
        $count = $query->count();
        $lang = in_array(input('lang'), ['english', 'spanish']) ? input('lang') : 'chinese';
        if($lang != 'chinese'){
            $field = "StoreOrderProduct.uid,StoreOrderProduct.product_id,StoreOrderProduct.product_type,spu_id,image,store_name_$lang as store_name,price";
        }else{
            $field = 'StoreOrderProduct.uid,StoreOrderProduct.product_id,StoreOrderProduct.product_type,spu_id,image,store_name,price';
        }
        $list = $query->setOption('field',[])->field($field)
            ->page($page, $limit)->select()->toArray();
       return compact('count', 'list');
    }

    public function getOne($order_id){
        return $this->dao->where('order_id',$order_id)->find();
    }

    public function getProductOne($id){
        return $this->dao->getProductList($id)->toArray();
    }

}
