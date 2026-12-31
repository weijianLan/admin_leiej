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

namespace app\common\repositories\store\shipping;

use app\common\dao\store\shipping\OnlineDao;
use app\common\dao\store\shipping\OnlineLinkDao;
use app\common\repositories\BaseRepository;
use app\common\dao\store\shipping\OnlineLinkDao as dao;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\order\StoreRefundOrderRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\store\StoreCategoryRepository;
use app\common\repositories\user\UserVisitRepository;
use FormBuilder\Factory\Elm;
use think\facade\Route;

/**
 * Class ExpressRepository
 * @package app\common\repositories\store\shipping
 * @day 2020/6/13
 * @mixin dao
 */
class OnlineLinkRepository extends BaseRepository
{

    /**
     * ExpressRepository constructor.
     * @param dao $dao
     */
    public function __construct(dao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param string $value
     * @param int|null $id
     * @return bool
     * @author Blue
     * @day  2023/8/10
     */
    public function linkIdExists(string $value,?int $id)
    {
        return $this->dao->merFieldExists('link_id',$value,null,$id);
    }

    /**
     * @param string $value
     * @param int|null $id
     * @return bool
     * @author Blue
     * @day  2023/8/10
     */
    public function onlineIdExists(string $value,?int $id)
    {
        return $this->dao->merFieldExists('online_id',$value,null,$id);
    }

    /**
     * @param int $value
     * @return bool
     * @author Blue
     * @day  2023/8/10
     */
    public function fieldExists(int $value)
    {
        return $this->dao->merFieldExists($this->dao->getPk(),$value);
    }

    /**
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Blue
     * @day  2023/8/10
     */
    public function search(array $where,int $page, int $limit)
    {
        $query = $this->dao->OnSearch($where);
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->with([
                'online'
            ])
            ->field('*')->select();
        $product = app()->make(ProductRepository::class);
        $category = app()->make(StoreCategoryRepository::class);
        foreach ($list as $k=>$v){
            $partner = $v['online'] ? $v['online']['partner'] : '';
            if($v['link_type'] == 1){
                $list[$k]['partner'] = $partner.' - 首页';
                $list[$k]['content'] = '首页';
            }elseif ($v['link_type'] == 2){
                $list[$k]['partner'] = $partner.' - 分类ID'.$v['product_id'];
                $info = $category->getOne($v['product_id']);
                $list[$k]['content'] = $info['cate_name_spanish'];
            }elseif ($v['link_type'] == 3){
                $list[$k]['partner'] = $partner.' - 产品ID'.$v['product_id'];
                $info = $product->getOne($v['product_id']);
               $list[$k]['content'] = $info['store_name_spanish'];
            }else{
                $list[$k]['partner'] = $partner;
                $list[$k]['content'] = '首页';
            }
        }
        return compact('count', 'list');
    }

    /**
     * @param int $merId
     * @param int|null $id
     * @param array $formData
     * @return \FormBuilder\Form
     * @throws \FormBuilder\Exception\FormBuilderException
     * @author Blue
     * @day  2023/8/10
     */
    public function form(int $merId, ?int $id = null, array $formData = [])
    {
        $online = app()->make(OnlineRepository::class);
        $form = Elm::createForm(is_null($id) ? Route::buildUrl('systemOnlineLinkCreate')->build() : Route::buildUrl('systemOnlineLinkUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::select('online_id', '合作方名称')->options(function () use ($online) {
                return $online->allOptions();
            })->requiredNum()->col(12),
            Elm::number('product_id', '产品/分类ID', 0),
            Elm::number('commission_rate', '佣金比例（%）', 0),
            Elm::select('resource_platform', '推广平台', 1)->options([
                ['value' => 1, 'label' => 'TikTok'],
                ['value' => 2, 'label' => 'Facebook'],
                ['value' => 3, 'label' => 'Twitter'],
                ['value' => 4, 'label' => 'Pinterest'],
                ['value' => 5, 'label' => 'Youtube'],
                ['value' => 6, 'label' => 'Instagram']
            ]),
            Elm::select('link_type', '链接类型', 3)->options([
                ['value' => 1, 'label' => '首页'],
                ['value' => 2, 'label' => '分类页'],
                ['value' => 3, 'label' => '产品']
            ]),
        ]);

        return $form->setTitle(is_null($id) ? '添加推广链接' : '编辑推广链接')->formData($formData);
    }

    /**
     * @param int|null $merId
     * @param $id
     * @return \FormBuilder\Form
     * @throws \FormBuilder\Exception\FormBuilderException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author Blue
     * @day  2023/8/10
     */
    public function updateForm(?int$merId,$id)
    {
        return $this->form($merId, $id, $this->dao->get($id)->toArray());
    }

    /**
     * @param $id
     * @param $data
     * @return int
     * @throws \think\db\exception\DbException
     * @author Blue
     * @day  2023/8/10
     */
    public function switchStatus($id,$data)
    {
        return $this->dao->update($id,$data);
    }

    public function options()
    {
        return $this->dao->selectWhere([], 'link_id,online_id,product_id,create_time,url')->toArray();
    }

    public function commissionSearch(array $where,int $page, int $limit)
    {
        //$where['refund_status'] = 1;
        $query = $this->dao->search($where);
        $query = $query->alias('l')
            ->field("l.*, SUM(c.order_amount) as order_amount, SUM(IF(c.refund_status = 1 and order_pay_status = 1, c.commission_amount, 0)) as commission_amount, o.online_name, o.partner, o.source_type, o.source")
            ->leftJoin('online o', 'o.online_id = l.online_id')
            ->leftJoin('online_commission c','c.link_id=l.link_id');
        if(isset($where['date']) && $where['date']){
            getModelTime($query, $where['date'], 'c.create_time');
        }
        $query->group('l.link_id')->having('count(c.commission_id) > 0');
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->select()->toArray();
        $visit = app()->make(UserVisitRepository::class);
        $refundOrder = app()->make(StoreRefundOrderRepository::class);
        $commission = app()->make(OnlineCommissionRepository::class);
        foreach ($list as $k=>$v){
            $visitWhere = [];
            $visitWhere['date'] = $where['date'];
            $visitWhere['keyword'] = 'influencer='.$v['link_id'];

            if($v['link_type'] == 1){
                $list[$k]['partner'] = $v['partner'].' - 首页';
                $visitWhere['keyword'] = 'influencer='.$v['link_id'];
            }elseif ($v['link_type'] == 2){
                $list[$k]['partner'] = $v['partner'].' - 分类ID'.$v['product_id'];
                $visitWhere['keyword'] = 'sid='.$v['product_id'].'&influencer='.$v['link_id'];
            }elseif ($v['link_type'] == 3){
                $list[$k]['partner'] = $v['partner'].' - 产品ID'.$v['product_id'];
                $visitWhere['keyword'] = '/'.$v['product_id'].'/'.$v['link_id'];
            }
            $visitCount = $visit->getInfluencerCount($visitWhere);
            $list[$k]['visitCount'] = $visitCount['visitCount'];
            $list[$k]['onclickCount'] = $visitCount['onclickCount'];
            $refundWhere = [];
            $refundWhere['order_create_time'] = $where['date'];
            $refundWhere['influencer'] = $v['link_id'];
            $refundWhere['status'] = 3;
            $refund = $refundOrder->influencerCount($refundWhere);
            $list[$k]['refundCount'] = $refund ? $refund['refund_number'] : 0;
            $list[$k]['refundTotal'] = $refund ? $refund['refund_price'] : '0.00';

            $infoWhere = [];
            $infoWhere['date'] = $where['date'];
            $info = $commission->idGetInfo($v['link_id'],$infoWhere);
            $list[$k]['cart_amount_total'] = $info['cart_amount_total'];
            $list[$k]['cart_count'] = $info['cart_count'];
            $list[$k]['cart_num_total'] = $info['cart_num_total'];
            $list[$k]['order_count'] = $info['order_count'];
            $list[$k]['pay_count'] = $info['paid_count'];
            $list[$k]['unpay_count'] = $info['unpaid_count'];
            $list[$k]['pay_total_price'] = $info['pay_total_price'];
            $list[$k]['unpay_total_price'] = $info['unpay_total_price'];
            if($info['paid_count'] != 0 && $visitCount['visitCount'] != 0){
                $list[$k]['percent'] = round(((int)$info['paid_count'] / (int)$visitCount['visitCount']) * 100,2);
            }else{
                $list[$k]['percent'] = 0;
            }
        }

        return compact('count', 'list');
    }

}
