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


namespace app\controller\admin\order;

use app\common\model\store\order\StoreGroupOrder;
use app\common\model\store\order\StoreOrderClearance;
use app\common\model\store\order\StoreOrderOffline;
use app\common\model\store\order\StoreOrderPostage;
use app\common\model\store\order\StoreOrderQualityInfo;
use app\common\repositories\store\order\StoreCartRepository;
use app\common\repositories\store\order\StoreGroupOrderRepository;
use app\common\repositories\store\order\StoreOrderProductRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\order\StoreOrderStatusRepository;
use app\common\repositories\store\order\StoreRefundOrderRepository;
use app\common\repositories\store\shipping\ExpressRepository;
use app\common\repositories\store\shipping\InfluencerLinkRepository;
use app\common\repositories\store\shipping\InfluencerOrderRepository;
use app\common\repositories\store\shipping\InfluencerRepository;
use app\common\repositories\store\shipping\OnlineCommissionRepository;
use app\common\repositories\store\shipping\OnlineLinkRepository;
use app\common\repositories\store\shipping\OnlineRepository;
use app\common\repositories\user\UserRepository;
use app\controller\admin\Common;
use crmeb\basic\BaseController;
use app\common\repositories\store\ExcelRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use app\common\repositories\store\order\StoreOrderRepository as repository;
use crmeb\services\YunxinSmsService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use think\App;
use think\Exception;
use think\facade\Db;

class Order extends BaseController
{
    protected $repository;

    public function __construct(App $app, repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }


    public function lst($id)
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['date','order_sn','order_type','keywords','username','activity_type','group_order_sn','store_name','pay_type']);
        $where['reconciliation_type'] = $this->request->param('status', 1);
        $where['mer_id'] = $id;
        if($where['pay_type'] == '0') $where['pay_type'] = 20;
        return app('json')->success($this->repository->adminMerGetList($where, $page, $limit));
    }

    public function cancel($id)
    {
        $refundAccount = $this->request->params(['bank_name', 'bank_account', 'account_key', 'account_name']);
        $result = app()->make(StoreRefundOrderRepository::class)->cancelOrder((int)$id, 0, $refundAccount);
        return app('json')->success($result['message']);
    }

    /**
     * 上传清关信息
     * @param $id
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function addClearance($id)
    {
        $post = $this->request->params(['url','price','status']);
        if ($post['price'] == 0){
            return \app('json')->fail('清关价格不能为0');
        }
        $orderInfo = $this->repository->get($id);
        try {
            if ($post['status'] == 1){
                Db::transaction(function () use($post,$id,$orderInfo){
                    $this->repository->update($id,['step'=>5,'status'=>12,'clearance_price'=>$post['price']]);
                    app()->make(StoreGroupOrderRepository::class)->update($orderInfo->group_order_id,['step'=>5,'clearance_price'=>$post['price']]);
                    $post['order_id'] = $id;
                    $exit = app()->make(StoreOrderClearance::class)->where('order_id',$id)->findOrEmpty();
                    if($exit->isEmpty()){
                        app()->make(StoreOrderClearance::class)->create($post);
                    }else{
                        app()->make(StoreOrderClearance::class)->where('order_id',$id)->update($post);
                    }

                });
            }else{
                app()->make(StoreOrderClearance::class)->create($post);
            }

        }catch (\Exception $exception){
            return app('json')->success($exception->getMessage());
        }

        return app('json')->success('添加成功！');
    }

    /**
     * 清关表单
     * @param $id
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function clearanceForm($id)
    {
        $param = $this->request->header();
        $token = $param['x-token'];
        $data = $this->repository
            ->getWhere(['order_id' => $id, 'is_del' => 0],"*",['OrderClearance']);
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success(formToData($this->repository->clearanceForm($id, $data,$token)));
    }


    /**
     * 上传质检报告
     * @param $id
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function addQualityInfo($id)
    {
        $post = $this->request->params(['url']);

        $orderInfo = $this->repository->get($id);
        foreach ($post['url'] as $k=>$v){
            $url[$k] = [
                'order_id' => $id,
                'url' => $v
            ];
        }
        try {
            Db::transaction(function () use($orderInfo,$url,$id){
                $orderInfo->OrderQualityInfo()->saveAll($url);
                $this->repository->update($id,['step'=>3,'status'=>8]);
                app()->make(StoreOrderStatusRepository::class)->status($id, 'change', '订单质检完成');
                app()->make(StoreGroupOrderRepository::class)->update($orderInfo->group_order_id,['step'=>3]);
            });
        }catch (\Exception $exception){
            return app('json')->success($exception->getMessage());
        }

        return app('json')->success('上传成功！');
    }

    public function updateQualityInfo($order_id)
    {
        \app()->make(StoreOrderQualityInfo::class)->where('order_id',$order_id)->delete();
        $post = $this->request->params(['url']);
        $orderInfo = $this->repository->get($order_id);
        foreach ($post['url'] as $k=>$v){
            $url[$k] = [
                'order_id' => $order_id,
                'url' => $v
            ];
        }

        $orderInfo->OrderQualityInfo()->saveAll($url);
        return app('json')->success('修改成功！');
    }

    public function markForm($id)
    {
        if (!$this->repository->getWhereCount([$this->repository->getPk() => $id]))
            return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success(formToData($this->repository->adminMarkForm($id)));
    }

    public function mark($id)
    {
        if (!$this->repository->getWhereCount([$this->repository->getPk() => $id]))
            return app('json')->fail(lang('Data_does_not_exist'));
        $data = $this->request->params(['admin_mark']);
        $this->repository->update($id, $data);
        return app('json')->success('备注成功');
    }

    public function title()
    {
        $where = $this->request->params(['type', 'date', 'mer_id','keywords','status','username','order_sn','is_trader','activity_type','pay_type']);
        if($where['pay_type'] == '0') $where['pay_type'] = 20;
        return app('json')->success($this->repository->getStat($where, $where['status']));
    }
    /**
     * TODO
     * @return mixed
     * @author Qinii
     * @day 2020-06-25
     */
    public function getAllList()
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['type', 'date', 'mer_id','keywords','status','username','order_sn','is_trader','activity_type','group_order_sn','store_name','time_type','pay_type']);
        if($where['pay_type'] == '0') $where['pay_type'] = 20;
        return app('json')->success($this->repository->adminGetList($where, $page, $limit));
    }

    public function takeTitle()
    {
        $where = $this->request->params(['date','order_sn','keywords','username','is_trader']);
        $where['take_order'] = 1;
        $where['status'] = '';
        $where['verify_date'] = $where['date'];
        unset($where['date']);
        return app('json')->success($this->repository->getStat($where, ''));
    }

    /**
     * TODO 自提订单列表
     * @return mixed
     * @author Qinii
     * @day 2020-08-17
     */
    public function getTakeList()
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['date','order_sn','keywords','username','is_trader']);
        $where['take_order'] = 1;
        $where['status'] = '';
        $where['verify_date'] = $where['date'];
        unset($where['date']);
        return app('json')->success($this->repository->adminGetList($where, $page, $limit));
    }

    /**
     * TODO
     * @return mixed
     * @author Qinii
     * @day 2020-08-17
     */
    public function chart()
    {
        return app('json')->success($this->repository->OrderTitleNumber(null,null));
    }

    /**
     * TODO 自提订单头部统计
     * @return mixed
     * @author Qinii
     * @day 2020-08-17
     */
    public function takeChart()
    {
        return app('json')->success($this->repository->OrderTitleNumber(null,1));
    }

    /**
     * TODO 订单类型
     * @return mixed
     * @author Qinii
     * @day 2020-08-15
     */
    public function orderType()
    {
        return app('json')->success($this->repository->orderType([]));
    }

    public function detail($id)
    {
        $data = $this->repository->getOne($id, null);
        if (!$data)
            return app('json')->fail(lang('Data_does_not_exist'));
        $data['user_address'] = str_replace('--',' ',$data['user_address']);
        return app('json')->success($data);
    }

    /**
     * TODO 快递查询
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-25
     */
    public function express($id)
    {
        if (!$this->repository->getWhereCount(['order_id' => $id, 'delivery_type' => 1]))
            return app('json')->fail('订单信息或状态错误');
        return app('json')->success($this->repository->express($id,null));
    }

    public function reList($id)
    {
        [$page, $limit] = $this->getPage();
        $where = ['reconciliation_id' => $id, 'type' => 0];
        return app('json')->success($this->repository->reconList($where, $page, $limit));
    }

    /**
     * TODO 导出文件
     * @author Qinii
     * @day 2020-07-30
     */
    public function excel()
    {
        $where = $this->request->params(['type', 'date', 'mer_id','keywords','status','username','order_sn','take_order','export_type','file_name','is_trader','activity_type','group_order_sn','store_name','time_type','pay_type']);
        if($where['take_order']){
            $where['verify_date'] = $where['date'];
            unset($where['date']);
        }
        app()->make(ExcelRepository::class)->create($where, $this->request->adminId(), 'order',0);
        return app('json')->success('开始导出数据');

    }

    public function UpdatePostageForm($id)
    {
        $param = $this->request->header();
        $token = $param['x-token'];
        $data = $this->repository
            ->getWhere(['order_id' => $id, 'is_del' => 0],"*",['OrderPostage']);
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success(formToData($this->repository->updatePostageForm($id, $data,$token)));
    }

    public function updatePostage($id)
    {
        $post = $this->request->param(['length','height','width','number','weight','product_url','mer_mark','sys_mark','postage_fee','status','postage_name','postage_url','postage_code','url','express_id','model']);
        if (isset($post['postage_fee']) && $post['postage_fee'] == 0){
            //return app('json')->fail('运费不能为0');
        }
        $data = $this->repository->getWhere(['order_id' => $id, 'is_del' => 0],"*",['OrderPostage']);
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        //$post['model'] = 0;
        $post['number'] = 1;
        $model = $post['model'];
        unset($post['model']);
        $refund = app()->make(StoreRefundOrderRepository::class)->getIsRefund($id);
        if ($refund) return app('json')->fail(lang('cannot_be_shipped_while_refund'));
        if($data['order_class'] == 1){
            $upd = [
                'status' => 1
            ];
            if($model == 1){
                if(isset($post['express_id']) && $post['express_id'] == 578){
                    $express = app()->make(ExpressRepository::class);
                    $expressInfo = $express->get($post['express_id']);
                    $storeProduct = app()->make(StoreOrderProductRepository::class);
                    $product = $storeProduct->getSearch(['order_id' => $id])->find();
                    $sku = $product['cart_info']['productAttr'];
                    $common = app()->make(Common::class);
                    $retu = $common->createIMile($id);
                    $logistics = $retu['return'];
                    if($logistics['code'] == 200){
                        $upd['delivery_name'] = $expressInfo['name'];
                        $upd['delivery_id'] = $logistics['data']['expressNo'];

                        $post['postage_name'] = $expressInfo['name'];
                        $post['postage_url'] = $expressInfo['website'];
                        $post['postage_code'] = $logistics['data']['expressNo'];
                        $post['postage_fee'] = $data['total_postage'];
                        $post['length'] = $sku['box_long'];
                        $post['width'] = $sku['box_wide'];
                        $post['height'] = $sku['box_high'];
                        $post['weight'] = $sku['weight'];
                        $post['number'] = $data['total_num'];
                    }else{
                        return app('json')->fail(['msg'=>'发货失败: ','info'=>$retu,'code'=>400]);
                    }
                }
            }

            $this->repository->update($id,$upd);

        }elseif ($post['status'] == 1 && $data['status'] == 0){
            //待清关
            //用户自己清关则直接跳转到待收货
            if ($data['clearance_type'] == 1){
                //用户自清关
                $this->repository->update($id,[
                    'status' => 1
                ]);
            }else{
                //平台清关
                $this->repository->update($id,[
                    'status' => 12
                ]);
            }

        }elseif ($post['status'] == 1 && $data['status'] == 8){
            //物流确认
            $this->repository->update($id,[
                'total_postage'=>$post['postage_fee'],
                'pay_postage'=>$post['postage_fee'],
                'status' => 11,
                'step' => 3
            ]);

            app()->make(StoreGroupOrderRepository::class)->update($data->group_order_id,
                [
                    'pay_postage'=>$post['postage_fee'],
                    'total_postage'=>$post['postage_fee'],
                    'step' => 3
                ]);
        }
        $postage = app()->make(StoreOrderPostage::class)->where('order_id',$id)->find();
        unset($post['express_id']);
        if(empty($postage)){
            $post['order_id'] = $id;
            $post['create_time'] = date("Y-m-d H:i:s");
            app()->make(StoreOrderPostage::class)->insert($post);
            YunxinSmsService::sendMessage('DELIVER_GOODS_CODE',$id);

        }else{
            app()->make(StoreOrderPostage::class)->where('order_id',$id)->save($post);
        }
        return app('json')->success('修改成功');
    }

    public function offlineForm($id,$type)
    {
        $data = $this->repository
            ->getWhere(['order_id' => $id, 'is_del' => 0])->toArray();
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        $formData = \app()->make(StoreOrderOffline::class)
            ->where('order_id',$id)
            ->where('type',$type)
            ->find()
            ->toArray();

        return app('json')->success(formToData($this->repository->offlineForm($id, $formData)));
    }

    public function offlineCheck($id)
    {
        $check = $this->request->param('is_check');
        $type = $this->request->param('type');
        $cause = $this->request->param('cause');
        $data = $this->repository
            ->getWhere(['order_id' => $id, 'is_del' => 0]);
        if ($data->isEmpty()) return app('json')->fail(lang('Data_does_not_exist'));

        Db::startTrans();
        try {
            $res = app()->make(StoreOrderOffline::class)
                ->where('order_id',$id)
                ->where('type',$type)
                ->update(['is_check'=>$check]);

            if ($check == 1 && $type == 1){
                $this->repository->update($id,[
                    'status' => 6,
                    'paid' => 2,
                    'pay_time'=>date('Y-m-d H:i:s'),
                    'step'=>2]
                );
                \app()->make(StoreGroupOrder::class)
                    ->where('group_order_id',$data['group_order_id'])
                    ->update([
                    'paid' => 2,
                    'pay_time'=>date('Y-m-d H:i:s'),
                    'step'=>2]
                );
            }
            if ($check == 1 && $type == 2){
                $this->repository->update($id,[
                    'status' => 0,
                    'final_pay_time'=>date('Y-m-d H:i:s'),
                    'step'=>4
                ]);
                \app()->make(StoreGroupOrder::class)
                    ->where('group_order_id',$data['group_order_id'])
                    ->update([
                        'final_pay_time'=>date('Y-m-d H:i:s'),
                        'step'=>4]
                );
            }

            if ($check == 1 && $type == 3){

                $this->repository->update($id,[
                    'status' => 1,
                    'paid' => 2,
                    'clearance_pay_time'=>date('Y-m-d H:i:s'),
                    'step'=>6]);
                \app()->make(StoreGroupOrder::class)
                    ->where('group_order_id',$data['group_order_id'])
                    ->update([
                            'clearance_pay_time'=>date('Y-m-d H:i:s'),
                            'step'=>6]
                    );
            }

            if ($check == 1 && $data['order_class'] == 1){
                $this->repository->update($id,[
                    'status' => 0,
                    'paid' => 2,
                    'step'=>6]);
                \app()->make(StoreGroupOrder::class)
                    ->where('group_order_id',$data['group_order_id'])
                    ->update(['step'=>6,
                            'paid'=>1,
                            'pay_time'=>date('Y-m-d H:i:s')
                        ]
                    );
            }
            if ($check == 2 && $type == 1){
                $this->repository->update($id,[
                        'pay_time'=>null,
                        'pay_type'=>0,
                        'audit_cause'=>$cause]
                );
                \app()->make(StoreGroupOrder::class)
                    ->where('group_order_id',$data['group_order_id'])
                    ->update([
                            'pay_type'=>0,
                            'is_remind'=>0,
                            'audit_cause'=>$cause]
                    );
                app()->make(StoreOrderOffline::class)
                    ->where('order_id',$id)
                    ->where('type',$type)
                    ->delete();
            }
            if ($check == 2 && $type == 2){
                $this->repository->update($id,[
                    'final_pay_time'=>null,
                    'final_pau_type'=>0,
                    'audit_cause'=>$cause
                ]);
                \app()->make(StoreGroupOrder::class)
                    ->where('group_order_id',$data['group_order_id'])
                    ->update([
                            'final_pay_time'=>null,
                            'final_pay_type'=>0,
                            'audit_cause'=>$cause]
                    );
                app()->make(StoreOrderOffline::class)
                    ->where('order_id',$id)
                    ->where('type',$type)
                    ->delete();
            }
            if ($check == 2 && $type == 3){
                $this->repository->update($id,[
                    'clearance_pay_time'=>null,
                    'clearance_pay_type'=>0,
                    'audit_cause'=>$cause]);
                \app()->make(StoreGroupOrder::class)
                    ->where('group_order_id',$data['group_order_id'])
                    ->update([
                            'clearance_pay_time'=>null,
                            'clearance_pay_type'=>0,
                            'audit_cause'=>$cause]
                    );
                app()->make(StoreOrderOffline::class)
                    ->where('order_id',$id)
                    ->where('type',$type)
                    ->delete();
            }
            if($data['influencer']){
                $influencerOrder = app()->make(InfluencerOrderRepository::class);
                $influencerOrder->editStatus($data['order_id'],['settle_status'=>2]);
                $infOrder = app()->make(InfluencerOrderRepository::class)->idFind($data['order_id']);
                if ($infOrder) {
                    $influencerId = (int)($infOrder['influencer_id'] ?? 0);
                    if (!$influencerId && $infOrder['influencer_link_id']) {
                        $link = app()->make(InfluencerLinkRepository::class)->idGet($infOrder['influencer_link_id']);
                        $influencerId = (int)($link['influencer_id'] ?? 0);
                    }
                    if ($influencerId) {
                        app()->make(InfluencerRepository::class)->frozenInc($influencerId,$infOrder['commission_money'],$infOrder['commission_base'],$infOrder['freight_amount'],$infOrder['pay_price']);
                        if ($infOrder['influencer_link_id']) {
                            app()->make(InfluencerLinkRepository::class)->linkInc($infOrder['influencer_link_id'],$infOrder['commission_money'],$infOrder['commission_base'],$infOrder['freight_amount'],$infOrder['pay_price']);
                        }
                    }
                }
            }
            if ($check == 1 && $type == 1){
                YunxinSmsService::sendMessage('DELIVER_NOTICE_ADMIN',$data['group_order_id']);
                YunxinSmsService::sendMessage('PAY_SUCCESS_CODE',$data['group_order_id']);
                $groupOrder = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_id' => $data['group_order_id']]);
                $user = app()->make(UserRepository::class)->get($groupOrder->uid);
                if($user['facebook_pixel']){
                    $server = $this->request->server();
                    $cookie = $this->request->cookie();
                    $order = app()->make(StoreOrderRepository::class);
                    $cartIds = $order->getCartIds($groupOrder->group_order_id);
                    $cart = app()->make(StoreCartRepository::class);
                    $products = $cart->getProductIds($cartIds);
                    $product_id = [];
                    $contents = [];
                    foreach ($products as $k=>$v){
                        $product_id[] = $v['product_id'];
                        $contents[] = [
                            'id' => $v['product_id'],
                            'quantity' => $v['cart_num'],
                            'item_price' => $v['price']
                        ];
                    }

                    $customData = [
                        'currency'      => 'MXN',
                        'value'         => $groupOrder->total_price,          // 订单总额（含税、运费等）
                        'content_type'  => 'product',
                        'content_ids'   => $product_id,          // 商品ID数组
                        'num_items'     => $groupOrder->total_num,       // 商品总件数
                        'contents'      => $contents,            // 每个商品明细
                        'order_id'      => (string) $groupOrder->group_order_sn,    // 订单号，用于去重
                    ];
                    \app\controller\api\Common::sendFbEvent('Purchase',$customData,$user,$server,$cookie);
                }
            }
            Db::commit();
            return \app('json')->success('审核成功');
        }catch (Exception $exception){
            Db::rollback();
            return app('json')->fail($exception->getMessage());
        }

    }


    public function deliver(){
        $file = $this->request->file('file');

        if ($file->getSize() > 10 * 1024 * 1024 * 10) {
            return app('json')->fail('文件不能大于50M');
        }

        //限制上传表格类型
        //application/vnd.ms-excel  为xls文件类型
        if ($file->getOriginalExtension() != 'xlsx') {
            return app('json')->fail('文件必须为xslx');
        }

        if (is_uploaded_file($file->getPathname())) {
            // 有Xls和Xlsx格式两种
            $objReader = IOFactory::createReader('Xlsx');

            $filename = $file->getPathname();
            $objPHPExcel = $objReader->load($filename);  //$filename可以是上传的表格，或者是指定的表格
            $sheet = $objPHPExcel->getSheet(0);   //excel中的第一张sheet
            $highestRow = $sheet->getHighestRow();       // 取得总行数
            //循环读取excel表格，整合成数组。如果是不指定key的二维，就用$data[i][j]表示
            $postage_url = 'https://www.imile.com/MX-es/track?';
            $postage_name = 'imile';
            $orderSns = [];
            $postData = [];
            $noOrder = [];
            for ($j = 2; $j <= $highestRow; $j++) {
                $order_sn = $objPHPExcel->getActiveSheet()->getCell("A" . $j)->getValue();
                if(!$order_sn) continue;
                $post_code = $objPHPExcel->getActiveSheet()->getCell("G" . $j)->getValue();
                $number = $objPHPExcel->getActiveSheet()->getCell("AB" . $j)->getValue();
                $weight = $objPHPExcel->getActiveSheet()->getCell("AC" . $j)->getValue();
                if(in_array($order_sn,$orderSns)){
                    $postData[$order_sn]['postage_code'] = $postData[$order_sn]['postage_code'] . ',' . $post_code;
                }else{
                    $data = $this->repository
                        ->findOderSn($order_sn);
                    if(empty($data)){
                        $noOrder[] = $order_sn;
                        continue;
                    }
                    $orderSns[] = $order_sn;
                    $postData[$order_sn] = [
                        'order_id' => $data['order_id'],
                        'postage_name' => $postage_name,
                        'postage_url' => $postage_url,
                        'postage_code' => $post_code,
                        'weight' => $weight,
                        'number' => $number,
                        'status' => 1,
                        'create_time' => date('Y-m-d H:i:s')
                    ];
                }
            }
            $inOrder = [];
            $insertAll = [];
            $updOrder = [];
            $orderPostRepository = app()->make(StoreOrderPostage::class);
            if(!$postData) return app('json')->fail('导入失败,未读取到数据');
            foreach ($postData as $k=>$v){
                $data = $orderPostRepository
                    ->orderIdGet($v['order_id']);
                if(!empty($data)){
                    $inOrder[] = $k;
                    continue;
                }
                $insertAll[] = $v;
                $updOrder[] = [
                    'order_id' => $v['order_id'],
                    'status' => 1,
                    'delivery_name' => $postage_name,
                    'delivery_id' => $v['postage_code']
                ];
            }

            $orderPostModel = app()->make(\app\common\model\store\order\StoreOrderPostage::class);
            Db::startTrans();
            try {
                foreach ($updOrder as $k=>$v){
                    $id = $v['order_id'];
                    $up = $v;
                    unset($up['order_id']);
                    $this->repository->update($id,$up);
                }
                $ins = $orderPostModel->insertAll($insertAll);
                Db::commit();
                foreach ($updOrder as $k=>$v){
                    YunxinSmsService::sendMessage('DELIVER_GOODS_CODE',$v['order_id']);
                }
                $string = '导入完成';
                if($noOrder){
                    $string .= ',订单号:' . implode(',',$noOrder) . '未查到相关订单信息。';
                }
                if($inOrder){
                    $string .= ',订单号:' . implode(',',$inOrder) . '已存在发货信息。';
                }
                return app('json')->success($string,['upd'=>$updOrder,'d'=>$data,'insert'=>$ins,'NotOrder'=>$noOrder,'haveOrder'=>$inOrder]);
            }catch (Exception $exception){
                Db::rollback();
                return app('json')->fail('导入失败'.$exception->getMessage(). "; -- " . $exception->getFile() .' : '.$exception->getLine(),$insertAll);
            }

        }
        return app('json')->fail('导入失败');
    }

    public function V1Clearance($id)
    {
        $post = $this->request->params(['url','price','status']);
        if ($post['price'] == 0){
            return \app('json')->fail('清关价格不能为0');
        }
        $orderInfo = $this->repository->get($id);
        try {
            if ($post['status'] == 1){
                Db::transaction(function () use($post,$id,$orderInfo){
                    $this->repository->update($id,['step'=>5,'status'=>12,'clearance_price'=>$post['price']]);
                    app()->make(StoreGroupOrderRepository::class)->update($orderInfo->group_order_id,['step'=>5,'clearance_price'=>$post['price']]);
                    $post['order_id'] = $id;
                    $exit = app()->make(StoreOrderClearance::class)->where('order_id',$id)->findOrEmpty();
                    if($exit->isEmpty()){
                        app()->make(StoreOrderClearance::class)->create($post);
                    }else{
                        app()->make(StoreOrderClearance::class)->where('order_id',$id)->update($post);
                    }

                });
            }else{
                app()->make(StoreOrderClearance::class)->create($post);
            }

        }catch (\Exception $exception){
            return app('json')->success($exception->getMessage());
        }

        return app('json')->success('添加成功！');
    }
}
