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

use app\common\dao\store\shipping\OnlineLinkDao;
use app\common\model\store\shipping\Online;
use app\common\repositories\BaseRepository;
use app\common\dao\store\shipping\OnlineDao as dao;
use app\common\repositories\store\order\StoreRefundOrderRepository;
use app\common\repositories\user\UserVisitRepository;
use FormBuilder\Factory\Elm;
use think\facade\Route;

/**
 * Class ExpressRepository
 * @package app\common\repositories\store\shipping
 * @day 2020/6/13
 * @mixin dao
 */
class OnlineRepository extends BaseRepository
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
    public function expressIdExists(string $value,?int $id)
    {
        return $this->dao->merFieldExists('express_id',$value,null,$id);
    }

    /**
     * @param string $value
     * @param int|null $id
     * @return bool
     * @author Blue
     * @day  2023/8/10
     */
    public function mexicoIdExists(string $value,?int $id)
    {
        return $this->dao->merFieldExists('mexico_id',$value,null,$id);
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
        $query = $this->dao->search($where);
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->field('*')->select();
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
        $form = Elm::createForm(is_null($id) ? Route::buildUrl('systemOnlineCreate')->build() : Route::buildUrl('systemOnlineUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::input('partner', '合作方名称')->required(),
            Elm::input('online_name', '联系人名称')->required(),
            Elm::input('phone', '联系方式')->required(),
            //Elm::number('commission_rate', '佣金比例（%）', 0),
            Elm::select('source', '来源渠道', 1)->options([
                ['value' => 1, 'label' => 'TikTok'],
                ['value' => 2, 'label' => 'Facebook'],
                ['value' => 3, 'label' => 'Twitter'],
                ['value' => 4, 'label' => 'Pinterest'],
                ['value' => 5, 'label' => 'Youtube'],
                ['value' => 6, 'label' => 'Instagram']
            ]),
            Elm::select('source_type', '来源类型', 1)->options([
                ['value' => 1, 'label' => '网红'],
                ['value' => 2, 'label' => '广告账户'],
                ['value' => 3, 'label' => '代理商']
            ]),
            Elm::select('region', '合作地区', 1)->options([
                ['value' => 1, 'label' => '墨西哥'],
                ['value' => 2, 'label' => '巴西']
            ]),
            Elm::input('remark', '备注'),
        ]);

        return $form->setTitle(is_null($id) ? '添加合作方' : '编辑合作方')->formData($formData);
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
        return $this->dao->selectWhere([], 'online_id,online_name,phone,create_time,status')->toArray();
    }

    public function allOptions()
    {
        $data = Online::getDB()->where('status',1)->order('online_id DESC')->column('partner', 'online_id');
        $options = [];
        foreach ($data as $value => $label) {
            $options[] = compact('value', 'label');
        }
        return $options;
    }

    public function getOptions()
    {
        return $this->dao->selectWhere(['status' => 1], '*');
    }


    public function getVal($id)
    {
        return Online::getDB()->where('online_id',$id)->value('code');
    }

    public function commissionSearch(array $where,int $page, int $limit)
    {
        $linkDao = app()->make(OnlineLinkDao::class);
        $subQuery = $linkDao->linkGroup();
        $query = $this->dao->search($where);
        $query = $query->alias('o')
            ->field("o.*,SUM(c.order_amount) as order_amount,SUM(c.commission_amount) as commission_amount,count(c.online_id) as order_number,l.resource_platform")
            ->leftJoin('online_commission c','o.online_id=c.online_id')
            ->leftJoin([$subQuery => 'l'], 'o.online_id = l.online_id');
            //->leftJoin('online_link l','o.online_id=l.online_id');
        if(isset($where['date']) && $where['date']){
            getModelTime($query, $where['date'], 'c.create_time');
        }
        $query->group('l.online_id')->having('count(c.commission_id) > 0');
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->select()->toArray();
        $visit = app()->make(UserVisitRepository::class);
        $refundOrder = app()->make(StoreRefundOrderRepository::class);
        foreach ($list as $k=>$v){
            $visitWhere = [];
            $visitWhere['date'] = $where['date'];
            $visitWhere['keyword'] = 'influencer='.$v['online_id'];
            $visitCount = $visit->getInfluencerCount($visitWhere);
            $list[$k]['visitCount'] = $visitCount;
            $refundWhere = [];
            $refundWhere['order_create_time'] = $where['date'];
            $refundWhere['influencer'] = $v['online_id'];
            $refundWhere['status'] = 3;
            $refund = $refundOrder->influencerCount($refundWhere);
            $list[$k]['refundCount'] = $refund ? $refund['refund_number'] : 0;
            $list[$k]['refundTotal'] = $refund ? $refund['refund_price'] : 0;
            if($v['order_number'] != 0 && $visitCount != 0){
                $list[$k]['percent'] = round(((int)$v['order_number'] / (int)$visitCount) * 100,2);
            }else{
                $list[$k]['percent'] = 0;
            }
            $list[$k]['cart_amount_total'] = number_format($v['cart_amount_total'], 2);
            $list[$k]['commission_amount'] = number_format($v['commission_amount'], 2);
            $list[$k]['order_amount'] = number_format($v['order_amount'], 2);
            $list[$k]['pay_total_price'] = number_format($v['pay_total_price'], 2);
            $list[$k]['unpay_total_price'] = number_format($v['unpay_total_price'], 2);
        }

        return compact('count', 'list');
    }
}
