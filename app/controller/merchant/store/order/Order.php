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

namespace app\controller\merchant\store\order;

use app\common\dao\store\order\StoreGroupOrderDao;
use app\common\model\store\order\StoreOrderPostage;
use app\common\repositories\store\ExcelRepository;
use app\common\repositories\store\order\MerchantReconciliationRepository;
use app\common\repositories\store\order\StoreGroupOrderRepository;
use app\common\repositories\store\order\StoreOrderProductRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\order\StoreOrderStatusRepository;
use app\common\repositories\store\order\StoreRefundOrderRepository;
use app\common\repositories\store\shipping\ExpressRepository;
use app\controller\admin\Common;
use crmeb\exceptions\UploadException;
use crmeb\jobs\BatchDeliveryJob;
use crmeb\services\YunxinSmsService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use think\App;
use crmeb\basic\BaseController;
use app\common\repositories\store\order\StoreOrderRepository as repository;
use think\facade\Db;
use think\facade\Queue;

class Order extends BaseController
{
    protected $repository;

    /**
     * Product constructor.
     * @param App $app
     * @param repository $repository
     */
    public function __construct(App $app, repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }


    public function title()
    {
        $where = $this->request->params(['status', 'date', 'order_sn', 'username', 'order_type', 'keywords', 'order_id', 'activity_type','pay_type']);
        $where['mer_id'] = $this->request->merId();
        if($where['pay_type'] == '0') $where['pay_type'] = 20;
        return app('json')->success($this->repository->getStat($where, $where['status']));
    }
    /**
     * 订单列表
     * @return mixed
     * @author Qinii
     */
    public function lst()
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['status', 'date', 'order_sn', 'username', 'order_type', 'keywords', 'order_id', 'activity_type', 'group_order_sn', 'store_name','pay_type']);
        $where['mer_id'] = $this->request->merId();
        if($where['pay_type'] == '0') $where['pay_type'] = 20;
        return app('json')->success($this->repository->merchantGetList($where, $page, $limit));
    }

    public function cancel($id)
    {
        $refundAccount = $this->request->params(['bank_name', 'bank_account', 'account_key', 'account_name']);
        $result = app()->make(StoreRefundOrderRepository::class)->cancelOrder(
            (int)$id,
            (int)$this->request->merId(),
            $refundAccount
        );
        return app('json')->success($result['message']);
    }

    public function takeTitle()
    {
        $where = $this->request->params(['date', 'order_sn', 'username', 'keywords']);
        $where['take_order'] = 1;
        $where['status'] = -1;
        $where['verify_date'] = $where['date'];
        unset($where['date']);
        $where['mer_id'] = $this->request->merId();
        return app('json')->success($this->repository->getStat($where, ''));
    }

    /**
     * TODO 自提订单列表
     * @return mixed
     * @author Qinii
     * @day 2020-08-17
     */
    public function takeLst()
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['date', 'order_sn', 'username', 'keywords']);
        $where['take_order'] = 1;
        $where['status'] = -1;
        $where['verify_date'] = $where['date'];
        unset($where['date']);
        $where['mer_id'] = $this->request->merId();
        return app('json')->success($this->repository->merchantGetList($where, $page, $limit));
    }


    /**
     *  订单头部统计
     * @return mixed
     * @author Qinii
     */
    public function chart()
    {
        return app('json')->success($this->repository->OrderTitleNumber($this->request->merId(), null));
    }

    /**
     * TODO 自提订单头部统计
     * @return mixed
     * @author Qinii
     * @day 2020-08-17
     */
    public function takeChart()
    {
        return app('json')->success($this->repository->OrderTitleNumber($this->request->merId(), 1));
    }


    /**
     * TODO 订单类型
     * @return mixed
     * @author Qinii
     * @day 2020-08-15
     */
    public function orderType()
    {
        $where['mer_id'] = $this->request->merId();
        return app('json')->success($this->repository->orderType($where));
    }

    /**
     * 物流表单
     * @param $order_id
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function postageForm($id)
    {
        $data = $this->repository
            ->getWhere(['order_id' => $id, 'mer_id' => $this->request->merId(), 'is_del' => 0],"*",['OrderPostage']);
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success(formToData($this->repository->postageForm($id, $data)));
    }

    public function addPostage($id)
    {
        $post = $this->request->param(['length','height','width','number','product_url','weight','mer_mark']);
        $data = $this->repository->getWhere(['order_id' => $id, 'mer_id' => $this->request->merId(), 'is_del' => 0],"*",['OrderPostage']);
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        if ($data['OrderPostage']) return app('json')->fail(lang('Data_already_exists'));
        $post['order_id'] = $id;
        app()->make(StoreOrderPostage::class)->create($post);
        app()->make(StoreOrderStatusRepository::class)->status($id, 'change', '订单物流已更新');
        return app('json')->success(lang('successfully_added'));
    }

    public function updatePostage($id)
    {
        $post = $this->request->param(['length','height','width','number','product_url','weight','mer_mark']);
        $data = $this->repository->getWhere(['order_id' => $id, 'mer_id' => $this->request->merId(), 'is_del' => 0],"*",['OrderPostage']);
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        app()->make(StoreOrderPostage::class)->where('order_id',$id)->update($post);
        return app('json')->success(lang('modify_successfully'));
    }

    /**
     * @param $id
     * @return mixed
     * @author Qinii
     */
    public function deliveryForm($id)
    {
        $data = $this->repository->getWhere(['order_id' => $id, 'mer_id' => $this->request->merId(), 'is_del' => 0]);
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        if (!$data['paid']) return app('json')->fail(lang('Order_unpaid'));
        if (!in_array($data['status'], [0, 1])) return app('json')->fail(lang('Order_status_error'));
        return app('json')->success(formToData($this->repository->sendProductForm($id, $data)));
    }

    /**
     * TODO 发货
     * @param $id
     * @return mixed
     * @author Qinii
     */
    public function delivery($id)
    {
        $type = $this->request->param('delivery_type');
        if (!$this->repository->merDeliveryExists($id, $this->request->merId()))
            return app('json')->fail(lang('Order_information_or_status_error'));
        if ($type == 4) {
            if (!systemConfig('crmeb_serve_dump')) return app('json')->fail(lang('The_electronic_unit_function_is_disabled'));
            $params = $this->request->params([
                'delivery_name',
                'from_name',
                'from_tel',
                'from_addr',
                'temp_id',
            ]);
            $this->repository->dump($id, $this->request->merId(), $params);
        } else {
            $data  = $this->request->params([
                'delivery_type',
                'delivery_name',
                'delivery_id',
            ]);
            if (preg_match('/([\x81-\xfe][\x40-\xfe])/', $data['delivery_id']))
                return app('json')->fail(lang('Please_enter_the_correct_tracking_number'));
            $this->repository->delivery($id, $data);
        }

        return app('json')->success(lang('Successful_delivery'));
    }

    /**
     * TODO
     * @return \think\response\Json
     * @author Qinii
     * @day 7/26/21
     */
    public function batchDelivery()
    {
        $params = $this->request->params([
            'temp_id',
            'order_id',
            'from_tel',
            'from_addr',
            'from_name',
            'delivery_id',
            'delivery_type',
            'delivery_name',

        ]);
        if (!in_array($params['delivery_type'], [2, 3, 4]))  return app('json')->fail('发货类型错误');
        if (!$params['order_id'])  return app('json')->fail('需要订单ID');
        $data = [
            'mer_id' => $this->request->merId(),
            'data' => $params
        ];
        if ($params['delivery_type'] == 4 && !systemConfig('crmeb_serve_dump'))
            return app('json')->fail(lang('The_electronic_unit_function_is_disabled'));
        //        $this->repository->batchDelivery($data['mer_id'],$data['data']);
        Queue::push(BatchDeliveryJob::class, $data);
        return app('json')->success(lang('Start_bulk_delivery'));
    }

    public function updateStatusForm($id)
    {
        return app('json')->success(formToData($this->repository->statusForm($id)));
    }

    /**
     * TODO 改订单状态
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-11
     */
    public function updateStatus($id)
    {
        $data = $this->request->params(['status']);
        $this->repository->editStatus($id, $data);
        if($data['status'] == 7){
            app()->make(StoreOrderStatusRepository::class)->status($id, 'change', '订单生产完成');
        }else{
            app()->make(StoreOrderStatusRepository::class)->status($id, 'change', '订单状态修改');
        }
        return app('json')->success(lang('modify_successfully'));
    }
    /**
     * TODO 改价form
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-11
     */
    public function updateForm($id)
    {
        if (!$this->repository->merStatusExists($id, $this->request->merId()))
            return app('json')->fail(lang('Order_information_or_status_error'));
        return app('json')->success(formToData($this->repository->form($id)));
    }

    /**
     * TODO 改价
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-11
     */
    public function update($id)
    {
        $data = $this->request->params(['total_price', 'pay_postage']);
        if ($data['total_price'] < 0 || $data['pay_postage'] < 0)
            return app('json')->fail(lang('The_amount_must_not_be_negative'));
        if (!$this->repository->merStatusExists($id, $this->request->merId()))
            return app('json')->fail(lang('Order_information_or_status_error'));
        $this->repository->eidt($id, $data);
        return app('json')->success(lang('modify_successfully'));
    }


    /**
     * 订单拆分
     * @param $id
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author Blue
     * @day  2022/11/26
     */
    public function split($id)
    {
        $data = $this->request->params(['order_product']);
        $this->repository->split($id, $data['order_product']);
        return app('json')->success(lang('success'));
    }

    /**
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-11
     */
    public function detail($id)
    {
        $data = $this->repository->getOne($id, $this->request->merId());
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success($data);
    }

    /**
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-11
     */
    public function status($id)
    {
        [$page, $limit] = $this->getPage();
        if (!$this->repository->getOne($id, $this->request->merId()))
            return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success($this->repository->getOrderStatus($id, $page, $limit));
    }

    /**
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-11
     */
    public function remarkForm($id)
    {
        return app('json')->success(formToData($this->repository->remarkForm($id)));
    }

    /**
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-11
     */
    public function remark($id)
    {
        if (!$this->repository->getOne($id, $this->request->merId()))
            return app('json')->fail(lang('Data_does_not_exist'));
        $data = $this->request->params(['remark']);
        $this->repository->update($id, $data);

        return app('json')->success(lang('success'));
    }

    /**
     * 修改金额
     * @param $id
     * @return mixed
     * @throws \think\db\exception\DbException
     * @author Blue
     * @day  2022/9/28
     */
    public function updatePrice($id)
    {
        if (!$order = $this->repository->getOne($id, $this->request->merId()))
            return app('json')->fail(lang('Data_does_not_exist'));
        $data = $this->request->params(['deposit_price','final_price']);
        $data['system_remark'] = "商户修改订单金额,定金:（".$order['deposit_price']."==>".$data['deposit_price']."）, 尾款:（".$order['final_price']."==>".$data['final_price']."）。";
        $data['total_price'] = $data['deposit_price'] + $data['final_price'];
        $data['pay_price'] = $data['deposit_price'] + $data['final_price'];
        $this->repository->update($id, $data);
        $group = app()->make(StoreGroupOrderDao::class);
        $groupOrder = $group->getOne($order['group_order_id']);
        $deposit_price = $groupOrder['deposit_price'] - $order['deposit_price'] + $data['deposit_price'];
        $final_price = $groupOrder['final_price'] - $order['final_price'] + $data['final_price'];
        $groupData = [
            'deposit_price'     => $deposit_price,
            'final_price'       => $final_price,
            'total_price'       => $deposit_price+$final_price,
            'pay_price'         => $deposit_price+$final_price
        ];
        $group->update($order['group_order_id'],$groupData);
        return app('json')->success(lang('success'));
    }

    /**
     * 核销
     * @param $code
     * @author xaboy
     * @day 2020/8/15
     */
    public function verify($code)
    {
        $this->repository->verifyOrder($code, $this->request->merId(), 0);
        return app('json')->success(lang('success'));
    }

    /**
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-06-11
     */
    public function delete($id)
    {
        if (!$this->repository->userDelExists($id, $this->request->merId()))
            return app('json')->fail(lang('Order_information_or_status_error'));
        $this->repository->merDelete($id);
        return app('json')->success(lang('successfully_delete'));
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
        return app('json')->success($this->repository->express($id, $this->request->merId()));
    }

    /**
     * TODO
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-07-30
     */
    public function reList($id)
    {
        [$page, $limit] = $this->getPage();
        $make = app()->make(MerchantReconciliationRepository::class);
        if (!$make->getWhereCount(['mer_id' => $this->request->merId(), 'reconciliation_id' => $id]))
            return app('json')->fail(lang('Data_does_not_exist'));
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
        $where = $this->request->params(['status', 'date', 'order_sn', 'order_type', 'username', 'keywords', 'take_order']);
        if ($where['take_order']) {
            $where['status'] = -1;
            $where['verify_date'] = $where['date'];
            unset($where['date']);
            unset($where['order_type']);
        }
        $where['mer_id'] = $this->request->merId();
        app()->make(ExcelRepository::class)->create($where, $this->request->adminId(), 'order', $this->request->merId());
        return app('json')->success(lang('Star_exporting_data'));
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
        $mer_id = $this->request->merId();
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
                        ->storeFindOderSn($mer_id,$order_sn);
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

    /**
     * TODO 打印小票
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 2020-07-30
     */
    public function printer($id)
    {
        $merId = $this->request->merId();
        $this->repository->checkPrinterConfig($merId);
        if (!$this->repository->getOne($id, $merId))
            return app('json')->fail(lang('Data_does_not_exist'));
        $this->repository->printer($id, $merId);
        return app('json')->success(lang('success'));
    }

    /**
     * TODO 导出发货单
     * @return \think\response\Json
     * @author Qinii
     * @day 3/13/21
     */
    public function deliveryExport()
    {
        $where = $this->request->params(['username', 'date', 'activity_type', 'order_type', 'username', 'keywords', 'id']);
        $where['mer_id'] = $this->request->merId();
        $where['status'] = 0;
        $where['paid'] = 1;
        $make = app()->make(StoreOrderRepository::class);
        if (is_array($where['id'])) $where['order_ids'] = $where['id'];
        $count = $make->search($where)->count();
        if (!$count) app('json')->fail(lang('no_data'));
        app()->make(ExcelRepository::class)->create($where, $this->request->adminId(), 'delivery', $this->request->merId());
        return app('json')->success(lang('Star_exporting_data'));
    }

    public function UpdPostageForm($id)
    {
        $param = $this->request->header();
        $token = $param['x-token'];
        $data = $this->repository
            ->getWhere(['order_id' => $id, 'is_del' => 0],"*",['OrderPostage']);
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success(formToData($this->repository->updPostageForm($id, $data,$token)));
    }

    public function merUpdPostageForm($id)
    {
        $param = $this->request->header();
        $token = $param['x-token'];
        $data = $this->repository
            ->getWhere(['order_id' => $id, 'is_del' => 0],"*",['OrderPostage']);
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));
        return app('json')->success(formToData($this->repository->merUpdPostageForm($id, $data,$token)));
    }

    public function updPostage($id)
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
                        return app('json')->fail(['msg'=>lang('fail'),'info'=>$retu,'code'=>400]);
                    }
                }
            }

            $this->repository->update($id,$upd);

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
        return app('json')->success(lang('success'));
    }

    public function merUpdPostage($id)
    {
        $post = $this->request->param(['length','height','width','number','weight','product_url','mer_mark','sys_mark','postage_fee','status','postage_name','postage_url','postage_code','url','express_id','model']);
        $data = $this->repository->getWhere(['order_id' => $id, 'is_del' => 0],"*",['OrderPostage']);
        if (!$data) return app('json')->fail(lang('Data_does_not_exist'));

        $post['number'] = 1;
        unset($post['model']);
        $refund = app()->make(StoreRefundOrderRepository::class)->getIsRefund($id);
        if ($refund) return app('json')->fail(lang('cannot_be_shipped_while_refund'));

        unset($post['express_id']);
        $post['customs_status'] = 2;
        $post['order_id'] = $id;
        $post['create_time'] = date("Y-m-d H:i:s");
        app()->make(StoreOrderPostage::class)->insert($post);
        $orderStatus[] = [
            'order_id' => $id,
            'change_message' => '补发物流',
            'change_type' => 'reissue_logistics',
            'other' => $post['postage_code']
        ];
        app()->make(StoreOrderStatusRepository::class)->insertAll($orderStatus);
        YunxinSmsService::sendMessage('DELIVER_GOODS_CODE',$id);
        return app('json')->success(lang('success'));
    }
}
