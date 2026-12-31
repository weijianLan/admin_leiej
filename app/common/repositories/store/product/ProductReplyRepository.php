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


namespace app\common\repositories\store\product;


use app\common\dao\BaseDao;
use app\common\dao\store\product\ProductReplyDao;
use app\common\repositories\BaseRepository;
use app\common\repositories\store\order\StoreOrderProductRepository;
use app\common\repositories\store\order\StoreOrderStatusRepository;
use app\common\repositories\user\UserBrokerageRepository;
use crmeb\jobs\UpdateProductReplyJob;
use crmeb\services\SwooleTaskService;
use FormBuilder\Exception\FormBuilderException;
use FormBuilder\Factory\Elm;
use FormBuilder\Form;
use function Symfony\Component\String\b;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Route;
use think\Model;
use think\facade\Queue;

/**
 * Class ProductReplyRepository
 * @package app\common\repositories\store\product
 * @author xaboy
 * @day 2020/5/30
 * @mixin ProductReplyDao
 */
class ProductReplyRepository extends BaseRepository
{
    /**
     * ProductReplyRepository constructor.
     * @param ProductReplyDao $dao
     */
    public function __construct(ProductReplyDao $dao)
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
     * @day 2020/6/1
     */
    public function getList(array $where, $page, $limit)
    {
        $query = $this->dao->searchJoinQuery($where)->order('A.reply_id DESC');
        $count = $query->count();
        $list = $query->page($page, $limit)->select();
        return compact('count', 'list');
    }

    /**
     * TODO
     * @param $where
     * @param $page
     * @param $limit
     * @return array
     * @author Qinii
     * @day 2020-06-30
     */
    public function getApiList($where, $page, $limit)
    {
        $query = $this->dao->search($where)->where('is_del', 0)
            ->when($where['type'] !== '', function ($query) use ($where) {
                $query->where($this->switchType($where['type']));
            })
            ->with(['orderProduct' => function ($query) {
                $query->field('order_product_id,cart_info');
            }])
            ->order('sort DESC,create_time DESC');
        $count = $query->count();
//        var_dump($count);
        $list = $query->page($page, $limit)->hidden(['is_virtual'])->select()->each(function ($item) {

//            $item['sku'] = $item['orderProduct']['cart_info']['productAttr']['sku'];
//            unset($item['orderProduct']);
            return $item;
        });
        foreach ($list as $k=>$v){
            $first = mb_substr($v['nickname'], 0, 2, 'UTF-8');
            $last = mb_substr($v['nickname'], -2, 2, 'UTF-8');
            $list[$k]['nickname'] = $first . '******' . $last;
            $list[$k]['create_time'] = date("Y-m-d",strtotime($v['create_time']));
            $list[$k]['create_times'] = date("Y-m-d",strtotime($v['create_time']));
        }

        $product = ['product_id' => $where['product_id'],'is_del' => 0];
        $stat = [
            'count' => $this->dao->search($product)->count(),
            'star5' => $this->dao->search($product)->where($this->switchType('star5'))->count(),
            'star4' => $this->dao->search($product)->where($this->switchType('star4'))->count(),
            'star3' => $this->dao->search($product)->where($this->switchType('star3'))->count(),
            'star2' => $this->dao->search($product)->where($this->switchType('star2'))->count(),
            'star1' => $this->dao->search($product)->where($this->switchType('star1'))->count()
        ];
        //$rate = ($stat['count'] > 0) ? bcdiv($stat['best'], $stat['count'], 2) * 100 . '%' : 100 . '%';
        $allStar = $stat['count'] * 5;
        $totalStar = 0;
        foreach ($stat as $k=>$v){
            if($k == 'count') continue;
            if($k == 'star1') $totalStar += $v;
            if($k == 'star2') $totalStar += $v * 2;
            if($k == 'star3') $totalStar += $v * 3;
            if($k == 'star4') $totalStar += $v * 4;
            if($k == 'star5') $totalStar += $v * 5;
        }
        $ret = app()->make(ProductRepository::class)->get($where['product_id']);
        $star = (($ret['rate'] == 0) ? 100 : ($ret['rate'] / 5) * 100  ).'%';
        $star = (($stat['count'] == 0) ? 100 : ($totalStar / $allStar) * 100  ).'%';
        $stat['star5'] = (($stat['star5'] == 0) ? 0 : ($stat['star5'] / $stat['count']) * 100  ).'%';
        $stat['star4'] = (($stat['star4'] == 0) ? 0 : ($stat['star4'] / $stat['count']) * 100  ).'%';
        $stat['star3'] = (($stat['star3'] == 0) ? 0 : ($stat['star3'] / $stat['count']) * 100  ).'%';
        $stat['star2'] = (($stat['star2'] == 0) ? 0 : ($stat['star2'] / $stat['count']) * 100  ).'%';
        $stat['star1'] = (($stat['star1'] == 0) ? 0 : ($stat['star1'] / $stat['count']) * 100  ).'%';
        $stat['rate'] = $totalStar == 0 ? 0 : round($totalStar / (int)$stat['count'] ,1);
        return compact('star','count', 'stat', 'list');
    }

    public function getStar($product_id){
        $product = ['product_id' => $product_id,'is_del' => 0];
        $stat = [
            'count' => $this->dao->search($product)->count(),
            'star5' => $this->dao->search($product)->where($this->switchType('star5'))->count(),
            'star4' => $this->dao->search($product)->where($this->switchType('star4'))->count(),
            'star3' => $this->dao->search($product)->where($this->switchType('star3'))->count(),
            'star2' => $this->dao->search($product)->where($this->switchType('star2'))->count(),
            'star1' => $this->dao->search($product)->where($this->switchType('star1'))->count()
        ];

        $totalStar = 0;
        foreach ($stat as $k=>$v){
            if($k == 'count') continue;
            if($k == 'star1') $totalStar += $v;
            if($k == 'star2') $totalStar += $v * 2;
            if($k == 'star3') $totalStar += $v * 3;
            if($k == 'star4') $totalStar += $v * 4;
            if($k == 'star5') $totalStar += $v * 5;
        }
        return $totalStar == 0 ? 0 : round($totalStar / (int)$stat['count'] ,1);
    }

    /**
     * TODO
     * @param $type
     * @author Qinii
     * @day 2020-06-30
     */
    public function switchType($type)
    {
        switch ($type) {
            case 'star5':
                $where = [['rate', '=', 5]];
                break;
            case 'star4':
                $where = [['rate', '=', 4]];
                break;
            case 'star3':
                $where = [['rate', '=', 3]];
                break;
            case 'star2':
                $where = [['rate', '=', 2]];
                break;
            case 'star1':
                $where = [['rate', '=', 1]];
                break;
            default:
                $where = [];
                break;
        }
        return $where;
    }

    /**
     * @param int $productId
     * @return Form
     * @throws FormBuilderException
     * @author xaboy
     * @day 2020/5/30
     */
    public function form(?int $productId)
    {
        $rule = [];
        if ($productId) {
            $rule[] = Elm::hidden('product_id', [['id' => $productId]]);
        } else {
            $rule[] = Elm::frameImage('product_id', '商品', '/' . config('admin.admin_prefix') . '/setting/storeProduct?field=product_id')->width('60%')->height('536px')->props(['srcKey' => 'src'])->modal(['modal' => false]);
        }
        $rule[] = Elm::input('nickname', '用户名称')->required();
        $rule[] = Elm::input('comment', '评价文字')->type('textarea')->required();
        $rule[] = Elm::rate('product_score', '商品分数', 5)->col(8)->max(5)->required();
        $rule[] = Elm::rate('service_score', '服务分数', 5)->col(8)->max(5)->required();
        $rule[] = Elm::rate('postage_score', '物流分数', 5)->col(8)->max(5)->required();
        $rule[] = Elm::input('create_time', '评论时间')->required();
        $rule[] = Elm::frameImage('avatar', '用户头像', '/' . config('admin.admin_prefix') . '/setting/uploadPicture?field=avatar&type=1')->width('896px')->height('480px')->props(['footer' => false])->modal(['modal' => false]);
        $rule[] = Elm::frameImages('pics', '评价图片', '/' . config('admin.admin_prefix') . '/setting/uploadPicture?field=pics&type=2')->maxLength(6)->width('896px')->height('480px')->spin(0)->modal(['modal' => false])->props(['footer' => false]);
        return Elm::createForm(Route::buildUrl('systemProductReplyCreate')->build(), $rule)->setTitle('添加虚拟评价');
    }

    public function replyForm(int $replyId, $merId = 0)
    {
        return Elm::createForm(Route::buildUrl($merId ? 'merchantProductReplyReply' : 'systemProductReplyReply', ['id' => $replyId])->build(), [
            Elm::textarea('content', lang('reply_content'))->required()
        ])->setTitle(lang('review_reply'));
    }

    public function auditForm(int $replyId, $merId = 0)
    {
        return Elm::createForm(Route::buildUrl('systemProductReplyAudit', ['id' => $replyId])->build(), [
            Elm::switches('status', "审核", 1)->activeValue(1)->inactiveValue(2)->inactiveText("不通过")->activeText("通过"),
        ])->setTitle("评论审核");
    }

    /**
     * @param array $productIds
     * @param array $data
     * @return int
     * @author xaboy
     * @day 2020/5/30
     */
    public function createVirtual(array $productIds, array $data)
    {

        //todo 虚拟产品 sku
        $data['is_virtual'] = 1;
        $data['product_type'] = 0;
        $data['uid'] = 0;
        $data['rate'] = ($data['product_score'] + $data['service_score'] + $data['postage_score']) / 3;
        $data['pics'] = implode(',', $data['pics']);
        $productRepository = app()->make(ProductRepository::class);
        $productIds = $productRepository->intersectionKey($productIds);
        $list = [];
        foreach ($productIds as $productId) {
            $data['product_id'] = $productId;
            $data['mer_id'] = $productRepository->productIdByMerId($productId);
            $list[] = $data;
        }
        $this->dao->insertAll($list);
        foreach ($productIds as $productId) {
            Queue::push(UpdateProductReplyJob::class, $productId);
        }
    }

    /**
     * @Author:Qinii
     * @Date: 2020/6/2
     * @param int $productId
     * @return array
     */
    public function getReplyRate(int $productId)
    {

        $res = $this->selectWhere(['product_id' => $productId,'is_del' =>0]);
        $best = $res->where('rate', '>=', 4)->where('rate', '<=', 5)->count();
        $count = $res->count();
        $rate = '';
        if ($best && $count) $rate = bcdiv($best, $count, 2) * 100 . '%';
        return compact('best', 'rate', 'count');
    }

    public function reply(array $data)
    {
        $storeOrderProductRepository = app()->make(StoreOrderProductRepository::class);
        $orderProduct = $storeOrderProductRepository->userOrderProduct($data['order_product_id'], $data['uid']);
        if (!$orderProduct || !$orderProduct->orderInfo)
            throw new ValidateException('订单不存在');
        if ($orderProduct->is_reply)
            throw new ValidateException('该商品已评价');
        $data['product_id'] = $orderProduct['product_id'];
        $data['unique'] = $orderProduct['cart_info']['productAttr']['unique'];
        $data['mer_id'] = $orderProduct->orderInfo['mer_id'];
        $data['product_type'] = $orderProduct['cart_info']['product']['product_type'];
        $data['rate'] = ($data['product_score'] + $data['service_score'] + $data['postage_score']) / 3;
        $data['status'] = 0;
        Db::transaction(function () use ($data, $orderProduct, $storeOrderProductRepository) {
            $this->dao->create($data);
            $orderProduct->is_reply = 1;
            $orderProduct->save();
            if (!$storeOrderProductRepository->noReplyProductCount($orderProduct->orderInfo->order_id)) {
                $orderProduct->orderInfo->status = 3;
                $orderProduct->orderInfo->save();
                //TODO 交易完成
                app()->make(StoreOrderStatusRepository::class)->status($orderProduct->orderInfo->order_id, 'over', '交易完成');
            }
        });
        SwooleTaskService::merchant('notice', [
            'type' => 'reply',
            'data' => [
                'title' => '新评价',
                'message' => '您有一条新的商品评价',
                'id' => $data['product_id']
            ]
        ], $data['mer_id']);
        app()->make(UserBrokerageRepository::class)->incMemberValue($data['uid'], 'member_reply_num', $data['order_product_id']);
        Queue::push(UpdateProductReplyJob::class, $orderProduct->product_id);
    }


    public function getRecommend()
    {
        $res = $this->dao->productReply();
        $list = $res->page(1,10)->select();
        foreach ($list as $k=>$v){
            $first = mb_substr($v['nickname'], 0, 2, 'UTF-8');
            $last = mb_substr($v['nickname'], -2, 2, 'UTF-8');
            $list[$k]['nickname'] = $first . '******' . $last;
            $list[$k]['create_times'] = date("Y-m-d",strtotime($v['create_time']));
            $list[$k]['pic'] = empty($v['pics']) ? '' : $v['pics'][0];
        }
        return $list;
    }
}
