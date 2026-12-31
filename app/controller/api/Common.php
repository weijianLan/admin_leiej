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


namespace app\controller\api;


use app\common\dao\system\SystemVisitorLogDao;
use app\common\model\store\coupon\StoreCouponUser;
use app\common\model\store\order\StoreCart;
use app\common\model\store\order\StoreGroupOrder;
use app\common\model\store\order\StoreOrder;
use app\common\model\store\order\StoreOrderPostage;
use app\common\model\store\order\StoreOrderProduct;
use app\common\model\store\order\StoreRefundOrder;
use app\common\model\store\service\StoreService;
use app\common\model\store\service\StoreServiceLog;
use app\common\model\store\shipping\Express;
use app\common\model\store\shipping\Warehouse;
use app\common\model\system\config\SystemUnits;
use app\common\model\system\merchant\FinancialRecord;
use app\common\model\system\merchant\Merchant;
use app\common\model\system\merchant\MerchantIntention;
use app\common\model\user\UserAddress;
use app\common\model\user\UserHistory;
use app\common\model\user\UserInquiry;
use app\common\model\user\UserMerchant;
use app\common\model\user\UserRecharge;
use app\common\model\user\UserVisit;
use app\common\repositories\store\MexicoAreaRepository;
use app\common\repositories\store\order\StoreCartRepository;
use app\common\repositories\store\order\StoreGroupOrderRepository;
use app\common\repositories\store\order\StoreOrderNoRepository;
use app\common\repositories\store\order\StoreOrderProductRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\product\ProductAssistSetRepository;
use app\common\repositories\store\product\ProductAttrValueRepository;
use app\common\repositories\store\product\ProductGroupBuyingRepository;
use app\common\repositories\store\product\ProductGroupRepository;
use app\common\repositories\store\product\ProductPresellRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\system\config\SystemBankRepository;
use app\common\repositories\system\config\SystemProductExtendRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use app\common\repositories\system\sms\SystemExchangeRateRepository;
use app\common\repositories\user\UserAddressRepository;
use app\common\repositories\user\UserRechargeRepository;
use app\common\repositories\user\UserRepository;
use app\common\repositories\user\UserSignRepository;
use app\controller\admin\store\StoreProductReply;
use crmeb\basic\BaseController;
use app\common\repositories\store\shipping\ExpressRepository;
use app\common\repositories\store\StoreCategoryRepository;
use app\common\repositories\system\groupData\GroupDataRepository;
use app\common\repositories\user\UserVisitRepository;
use app\common\repositories\wechat\TemplateMessageRepository;
use crmeb\services\AlipayService;
use crmeb\services\CopyCommand;
use crmeb\services\MercadoService;
use crmeb\services\MiniProgramService;
use crmeb\services\PayPalService;
use crmeb\services\upload\storage\Cloudflare;
use crmeb\services\UploadService;
use crmeb\services\WechatService;
use crmeb\services\YunxinSmsService;
use Exception;
use Facebook\Facebook;
use Joypack\Tencent\Map\Bundle\Location;
use Joypack\Tencent\Map\Bundle\LocationOption;
use Stripe\StripeClient;
use Swoole\Coroutine\Redis;
use think\Cookie;
use think\exception\ValidateException;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Log;
use think\facade\Session;
use think\Response;

/**
 * Class Common
 * @package app\controller\api
 * @author xaboy
 * @day 2020/5/28
 */
class Common extends BaseController
{
    /**
     * @return mixed
     * @author xaboy
     * @day 2020/5/28
     */
    public function hotKeyword()
    {
        $type = $this->request->param('type');
        switch ($type)
        {
            case 0:
                $keyword = systemGroupData('hot_keyword');
                break;
            case 1:
                $keyword = systemGroupData('community_hot_keyword');
                break;
        }
        //$this->visitorLog();
        return app('json')->success($keyword);
    }

    /**
     * 获取组合数据
     * @return mixed
     * auth: Blue
     */
    public function getGroupData(){
        $type = $this->request->param('key');
        $keyword = systemGroupData($type);
        return app('json')->success($keyword);
    }

    public function express(ExpressRepository $repository)
    {
        return app('json')->success($repository->options());
    }

    public function menus()
    {
        $lst = systemGroupData('my_banner');
        $lang = in_array(input('lang'), ['english', 'spanish']) ? input('lang') : 'chinese';
        if($lang != 'chinese'){
            foreach ($lst as $k=>$v){
                $lst[$k]['name'] = $v["name_$lang"];
                $lst[$k]['pic'] = $v["pic_$lang"];
            }
        }
        return app('json')->success(['banner' => $lst, 'menu' => systemGroupData('my_menus')]);
    }

    public function refundMessage()
    {
        return app('json')->success(explode("\n", systemConfig('refund_message')));
    }

    public function config()
    {
        $cache = Cache::store('file');
        if($cache->has('h5_api_config')){
            return app('json')->success($cache->get('h5_api_config'));
        }
        $config = systemConfig(['integral_status', 'mer_location', 'alipay_open', 'hide_mer_status', 'mer_intention_open', 'share_info', 'share_title', 'share_pic', 'store_user_min_recharge', 'recharge_switch', 'balance_func_status', 'yue_pay_status', 'site_logo', 'routine_logo', 'site_name', 'login_logo', 'procudt_increase_status', 'sys_extension_type','member_status','copy_command_status','community_status']);
        $make = app()->make(TemplateMessageRepository::class);
//        $sys_intention_agree = app()->make(CacheRepository::class)->getResult('sys_intention_agree');
//        if (!$sys_intention_agree) {
//            $sys_intention_agree = systemConfig('sys_intention_agree');
//        }
        $title = app()->make(UserSignRepository::class)->signConfig();
        if (!$title) {
            $config['integral_status'] = 0;
        }
//        $config['sys_intention_agree'] = $sys_intention_agree;
//        $config['sys_intention_agree_english'] = app()->make(CacheRepository::class)->getResult('sys_intention_agree_english');
//        $config['sys_intention_agree_spanish'] = app()->make(CacheRepository::class)->getResult('sys_intention_agree_spanish');
        $lang = get_multi_lang();
        if (strcmp($lang,'chinese') != 0){
//            $config['sys_intention_agree'] = $config["sys_intention_agree_$lang"];
        }
        $config['tempid'] = $make->getSubscribe();
        $this->visitorLog();
        $cache->set('h5_api_config',$config,1800);
        return app('json')->success($config);
    }

    /**
     * @param GroupDataRepository $repository
     * @return mixed
     * @author xaboy
     * @day 2020/6/3
     */
    public function userRechargeQuota(GroupDataRepository $repository)
    {
        $recharge_quota = $repository->groupDataId('user_recharge_quota', 0);
        $lang = get_multi_lang();
        if (strcmp($lang,'chinese') != 0){
            $str = "recharge_attention_$lang";

        }else{
            $str = 'recharge_attention';
        }
        $recharge_attention = explode("\n", systemConfig($str));

        return app('json')->success(compact('recharge_quota', 'recharge_attention'));
    }

    /**
     * @param $field
     * @return mixed
     * @author xaboy
     * @day 2020/5/28
     */
    public function uploadImage($field)
    {
        $name = $this->request->param('name');
        $file = $this->request->file($field);
        if (!$file)
            return app('json')->fail(lang('Please_upload_pictures'));

        if ($name) {
            $f = $this->request->getOriginFile($field);
            if ($f) {
                $f['name'] = $name;
            }
            $this->request->setOriginFile($field, $f);
            $file = $this->request->file($field);
        }

        $file = is_array($file) ? $file[0] : $file;
        validate(["$field|图片" => [
            'fileSize' => config('upload.filesize'),
            'fileExt' => 'jpg,jpeg,png,bmp,gif',
            'fileMime' => 'image/jpeg,image/png,image/gif,application/octet-stream'
        ]])->check([$field => $file]);
        $type = systemConfig('upload_type');
        if($type == 5){
            $upload = UploadService::create(1);
            $info = $upload->to('def')->move($field);
            if ($info === false) {
                return app('json')->fail($upload->getError());
            }
            $res = $upload->getUploadInfo();
            $res['dir'] = tidy_url($res['dir']);
            $path = app()->getRootPath().'public'.str_replace('https://admin.leiej.com','',$res['dir']);
            $data = systemConfig(['r2_account_id', 'r2_bucket_name', 'r2_access_key_id', 'r2_secret_access_key','r2_domain']);
            $config = [
                'accountId' => $data['r2_account_id'],
                'accessKeyId' => $data['r2_access_key_id'],
                'secretAccessKey' => $data['r2_secret_access_key'],
                'bucketName' => $data['r2_bucket_name'],
                'domain' => $data['r2_domain']
            ];
            $upload = new Cloudflare($config);
            $_name = '.'.$file->getOriginalExtension();
            //$file_name = uniqid() . '_' . str_replace($_name,'',$file->getOriginalName()) . $_name;
            $file_name = uniqid() . '_' . time() . $_name;
            $objectKey = $data['r2_bucket_name'].'/' . $file_name;
            $result = $upload->uploadWithPresignedUrl($objectKey, $path);
            unlink($path);
            $res['dir'] = $result['url'];
        }else{
            $upload = UploadService::create($type);
            $info = $upload->to('def')->move($field);
            if ($info === false) {
                return app('json')->fail($upload->getError());
            }
            $res = $upload->getUploadInfo();
            $res['dir'] = tidy_url($res['dir']);
        }


        return app('json')->success(lang('upload_successful'), ['path' => $res['dir']]);
    }

    /**
     * @return Response
     * @author xaboy
     * @day 2020/6/3
     */
    public function wechatNotify()
    {
        try {
            return response(WechatService::create()->handleNotify()->getContent());
        } catch (Exception $e) {
            Log::info(lang('The_payment_callback_failed').':' . var_export([$e->getMessage(), $e->getFile() . ':' . $e->getLine()], true));
        }
    }

    /**
     * 电商收付通合并支付回调
     * @param $type
     */
    public function wechatCombinePayNotify($type)
    {
        if (!in_array($type, ['order', 'presell'], true))
            throw new ValidateException(lang('parameter_error'));
        try {
            WechatService::create()->handleCombinePayNotify($type);
        } catch (Exception $e) {
            Log::info(lang('The_payment_callback_of_e-commerce_paypass_failed').':' . var_export([$e->getMessage(), $e->getFile() . ':' . $e->getLine()], true));
        }
    }

    /**
     * 电商收付通合并支付回调
     * @param $type
     */
    public function routineCombinePayNotify($type)
    {
        if (!in_array($type, ['order', 'presell'], true))
            throw new ValidateException(lang('parameter_error'));
        try {
            WechatService::create()->handleCombinePayNotify($type);
        } catch (Exception $e) {
            Log::info(lang('applet').lang('The_payment_callback_of_e-commerce_paypass_failed').':' . var_export([$e->getMessage(), $e->getFile() . ':' . $e->getLine()], true));
        }
    }

    public function routineNotify()
    {
        try {
            return response(MiniProgramService::create()->handleNotify()->getContent());
        } catch (Exception $e) {
            Log::info(lang('The_payment_callback_failed').':' . var_export([$e->getMessage(), $e->getFile() . ':' . $e->getLine()], true));
        }
    }

    public function alipayNotify($type)
    {
        if (!in_array($type, ['order', 'user_recharge', 'presell'], true))
            throw new ValidateException(lang('parameter_error'));
        $post = $_POST;
        $get = $_GET;
        $_POST = $this->request->post();
        $_GET = $this->request->get();
        try {
            AlipayService::create()->notify($type);
        } catch (Exception $e) {
            Log::info(lang('Alipay').lang('The_payment_callback_failed').':' . var_export([$e->getMessage(), $e->getFile() . ':' . $e->getLine()], true));
        } finally {
            $_POST = $post;
            $_GET = $get;
        }
    }

    public function callback()
    {
        $post = $_POST;
        $get = $_GET;
        $_POST = $this->request->post();
        $_GET = $this->request->get();
        try {
            $paypal = new PayPalService();
            $paypal->Callback();
        } catch (Exception $e) {
            Log::info(lang('Alipay').lang('The_payment_callback_failed').':' . var_export([$e->getMessage(), $e->getFile() . ':' . $e->getLine()], true));
        } finally {
            $_POST = $post;
            $_GET = $get;
        }
    }

    public function paypalNotify()
    {
        // 获取请求参数
        $success   = $this->request->get('success');
        $orderId   = $this->request->get('orderId');        // 商户内部订单号
        $returnUrl = $this->request->get('return_url');     // 支付完成跳转地址
        $token     = $this->request->get('token');          // V2 的 Order ID（PayPal 自动添加）
        $payerId   = $this->request->get('PayerID');        // 买家 ID（V2 也需要，但 capture 时不需要手动传）

        // 记录原始请求日志
        $date = date('Y-m');
        $logDir = "PayLog/";
        if (!is_dir($logDir)) mkdir($logDir, 0755, true);
        file_put_contents($logDir . "paypal_pay_$date.txt", date("Y-m-d H:i:s") . ' : ' . json_encode($this->request->get()) . "\r\n", FILE_APPEND);

        // 取消支付处理
        if ($success == 'false') {
            if ($returnUrl) {
                echo "<script>window.location.href = '$returnUrl';</script>";
            }
            return "false";
        }

        // 必须存在 token（Order ID）
        if (!$token) {
            file_put_contents($logDir . "paypal_error_$date.txt", date("Y-m-d H:i:s") . ' : Missing token' . "\r\n", FILE_APPEND);
            echo "Missing PayPal Order ID";
            return "error";
        }

        // 获取 PayPal 配置
        $config = systemConfig(['paypal_client_id', 'paypal_secret']);
        if (empty($config['paypal_client_id']) || empty($config['paypal_secret'])) {
            file_put_contents($logDir . "paypal_error_$date.txt", date("Y-m-d H:i:s") . ' : PayPal config missing' . "\r\n", FILE_APPEND);
            return "error";
        }

        try {
            // 使用 V2 服务捕获订单
            $v2Service = new \crmeb\services\PayPal2Service(
                $config['paypal_client_id'],
                $config['paypal_secret'],
                true   // 线上环境，如需沙盒改为 false
            );

            $captureResult = $v2Service->captureOrder($token);
            if (!$captureResult) {
                file_put_contents($logDir . "paypal_error_$date.txt", date("Y-m-d H:i:s") . ' : Capture failed, token=' . $token . "\r\n", FILE_APPEND);
                echo "Capture failed";
                return "error";
            }

            // 提取支付信息
            $captureId = $captureResult['purchase_units'][0]['payments']['captures'][0]['id'] ?? '';
            $transactionState = $captureResult['purchase_units'][0]['payments']['captures'][0]['status'] ?? '';

            if ($transactionState !== 'COMPLETED') {
                file_put_contents($logDir . "paypal_error_$date.txt", date("Y-m-d H:i:s") . ' : Transaction state not completed, state=' . $transactionState . "\r\n", FILE_APPEND);
                echo "Payment not completed";
                return "error";
            }

            // ========== 业务处理：订单或充值 ==========
            $groupOrder = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_sn' => $orderId]);
            if (empty($groupOrder)) {
                // 可能是余额充值
                app()->make(UserRechargeRepository::class)->paySuccess($orderId);
            } else {
                if ($groupOrder->paid > 0) {
                    // 已支付，防止重复处理
                    http_response_code(200);
                    if ($returnUrl) {
                        echo "<script>window.location.href = '$returnUrl';</script>";
                    }
                    return "success";
                }
                // 更新订单状态
                app()->make(StoreOrderRepository::class)->paySuccess($groupOrder, 0, [], $captureId);

                // 触发 Facebook Pixel Purchase 事件
                $user = app()->make(UserRepository::class)->get($groupOrder->uid);
                if ($user && $user['facebook_pixel']) {
                    $server = $this->request->server();
                    $cookie = $this->request->cookie();
                    $orderRepo = app()->make(StoreOrderRepository::class);
                    $cartIds = $orderRepo->getCartIds($groupOrder->group_order_id);
                    $cart = app()->make(StoreCartRepository::class);
                    $products = $cart->getProductIds($cartIds);
                    $product_id = [];
                    $contents = [];
                    foreach ($products as $v) {
                        $product_id[] = $v['product_id'];
                        $contents[] = [
                            'id'         => $v['product_id'],
                            'quantity'   => $v['cart_num'],
                            'item_price' => $v['price']
                        ];
                    }
                    $customData = [
                        'currency'      => 'MXN',
                        'value'         => $groupOrder->total_price,
                        'content_type'  => 'product',
                        'content_ids'   => $product_id,
                        'num_items'     => $groupOrder->total_num,
                        'contents'      => $contents,
                        'order_id'      => (string) $groupOrder->group_order_sn,
                    ];
                    self::sendFbEvent('Purchase', $customData, $user, $server, $cookie);
                }
            }

            // 支付成功，跳转回前端 success 页面
            if ($returnUrl) {
                echo "<script>window.location.href = '$returnUrl';</script>";
            }
            return "success";

        } catch (\Exception $e) {
            file_put_contents($logDir . "paypal_error_$date.txt", date("Y-m-d H:i:s") . ' : ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n", FILE_APPEND);
            if ($returnUrl) {
                echo "<script>window.location.href = '$returnUrl';</script>";
            }
            return $e->getMessage();
        }
    }

    function mercadoNotify(){
        $status = $this->request->get('status');
        $payerId = $this->request->get('merchant_order_id');
        $payment_id = $this->request->get('payment_id');
        $orderId = $this->request->get('orderId');
        $type = $this->request->get('success');
        $url = $this->request->get('return_url');
        $par = $this->request->get();
        $dat = json_encode($this->request->get());
        if(isset($par['topic']) && $par['topic'] == 'payment'){
            return http_response_code(200);
        }
        $date = date('Y-m');
        $fi = fopen("PayLog/mercadoPay_$date.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$dat. "\r\n");
        fclose($fi);
        if ($type == 'false'){
            //取消支付
            echo " <script  language = 'javascript' type = 'text/javascript' > ";
            echo " window.location.href = '$url' ";
            echo " </script > ";
            return "false";
        }
        try{
            if($status == 'approved'){
                $groupOrder = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_sn' => $orderId]);
                //没有订单信息查余额充值信息
                if(empty($groupOrder)){
                    app()->make(UserRechargeRepository::class)->paySuccess($orderId);
                }else{
                    if($groupOrder->paid > 0){
                        return http_response_code(200);
                    }
                    //处理成功的逻辑，例如：判断支付金额与订单金额，更新订单状态等
                    app()->make(StoreOrderRepository::class)->paySuccess($groupOrder, 0, [],$payment_id);
                    //Purchase
                    // $user['remote_addr']  $user['user_agent']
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
                        self::sendFbEvent('Purchase',$customData,$user,$server,$cookie);
                    }
                }
                http_response_code(200);
//                return "success";//返回成功标识
                echo " <script  language = 'javascript' type = 'text/javascript' > ";
                echo " window.location.href = '$url' ";
                echo " </script > ";
                return "success";
            }else{

                //回调错误,状态不正确
                echo " <script  language = 'javascript' type = 'text/javascript' > ";
                echo " window.location.href = '$url' ";
                echo " </script > ";
                return "error";//返回错误标识

            }

        }catch(\Exception $e){
            echo " <script  language = 'javascript' type = 'text/javascript' > ";
            echo " window.location.href = '$url' ";
            echo " </script > ";
            return $e->getMessage();

        }

    }

    public function getVersion()
    {
        return app('json')->success(['version' => get_crmeb_version(), 'host' => request()->host(), 'system' => PHP_OS, 'php' => @phpversion()]);
    }

    /**
     * 获取图片base64
     * @return mixed
     */
    public function get_image_base64()
    {
        list($imageUrl, $codeUrl) = $this->request->params([
            ['image', ''],
            ['code', ''],
        ], true);
        try {
            $codeTmp = $code = $codeUrl ? image_to_base64($codeUrl) : '';
            if (!$codeTmp) {
                $putCodeUrl = put_image($codeUrl);
                $code = $putCodeUrl ? image_to_base64('./runtime/temp' . $putCodeUrl) : '';
                $code && unlink('./runtime/temp' . $putCodeUrl);
            }

            $imageTmp = $image = $imageUrl ? image_to_base64($imageUrl) : '';
            if (!$imageTmp) {
                $putImageUrl = put_image($imageUrl);
                $image = $putImageUrl ? image_to_base64('./runtime/temp' . $putImageUrl) : '';
                $image && unlink('./runtime/temp' . $putImageUrl);
            }
            return app('json')->success(compact('code', 'image'));
        } catch (Exception $e) {
            return app('json')->fail($e->getMessage());
        }
    }

    public function home()
    {
        $banner = systemGroupData('home_banner', 1, 10);
        $lang = in_array(input('lang'), ['english', 'spanish']) ? input('lang') : 'chinese';
        if($lang != 'chinese'){
            foreach ($banner as $k=>$v){
                $banner[$k]['pic'] = $v["pic_$lang"];
            }
        }
        $pc_banner = systemGroupData('pc_home_banner');
        $banner = $pc_banner;
        foreach ($banner as $k=>$v){
            $banner[$k]['pic'] = $v["image"];
            $banner[$k]['pic_english'] = $v["image"];
            $banner[$k]['pic_spanish'] = $v["image"];
            $banner[$k]['url'] = '';
        }
        $menu = systemGroupData('home_menu');
        $hot = systemGroupData('home_hot', 1, 4);
        $activity = systemGroupData('sys_activity', 1, 1)[0] ?? null;
        $ad = systemConfig(['home_ad_pic', 'home_ad_url']);
        $category = app()->make(StoreCategoryRepository::class)->getTwoLevel(0, get_multi_lang());
        $level = app()->make(StoreCategoryRepository::class)->getLevel2(0, get_multi_lang());
        $reply = app()->make(StoreProductReply::class)->getRecommend();

        return app('json')->success(compact('banner', 'menu', 'hot', 'ad', 'category', 'activity','level','reply'));
    }

    public function activityLst($id)
    {
        $merId = (int)$id;
        [$page, $limit] = $this->getPage();
        return app('json')->success($merId ? merchantGroupData($merId, 'mer_activity', $page, $limit) : systemGroupData('sys_activity', $page, $limit));
    }

    public function activityInfo($id)
    {
        $activity = app()->make(GroupDataRepository::class)->getData((int)$id);
        if (!$activity) {
            return app('json')->fail(lang('Activity_does_not_exist'));
        }
        $activity['merchant'] = $activity['group_mer_id'] ? app()->make(MerchantRepository::class)->search(['mer_id' => $activity['group_mer_id']])->field('mer_name,mer_avatar')->find() : null;
        return app('json')->success($activity);
    }

    public function visit()
    {
        //if (!$this->request->isLogin()) return app('json')->success();
        [$page, $type] = $this->request->params(['page', 'type'], true);
        $uid = 0;
        if ($this->request->isLogin()){
            $uid = $this->request->uid();
        }
        if (!$page) return app('json')->fail();
        $userVisitRepository = app()->make(UserVisitRepository::class);
        $type == 'routine' ? $userVisitRepository->visitSmallProgram($uid, $page) : $userVisitRepository->visitPage($uid, $page);
        return app('json')->success();
    }

    public function hotBanner($type)
    {
        if (!in_array($type, ['new', 'hot', 'best', 'good']))
            $data = [];
        else
            $data = systemGroupData($type . '_home_banner');
        return app('json')->success($data);
    }

    public function pay_key($key)
    {
        $cache = Cache::store('file');
        if (!$cache->has('pay_key' . $key)) {
            return app('json')->fail(lang('The_payment_link_does_not_exist'));
        }
        return app('json')->success($cache->get('pay_key' . $key));
    }

    public function lbs_geocoder()
    {
        $data = explode(',', $this->request->param('location', ''));
        $locationOption = new LocationOption(systemConfig('tx_map_key'));
        $locationOption->setLocation($data[0] ?? '', $data[1] ?? '');
        $location = new Location($locationOption);
        $res = $location->request();
        if ($res->error) {
            return app('json')->fail($res->error);
        }
        if ($res->status) {
            return app('json')->fail($res->message);
        }
        if (!$res->result) {
            return app('json')->fail(lang('fail_to_get'));
        }
        return app('json')->success($res->result);
    }

    public function getCommand($key)
    {
        if (!preg_match('/^(\/@[1-9]{1}).*\*\//',$key)){
            return app('json')->fail(lang('invalid_password'));
        }
        $userInfo = $this->request->isLogin() ? $this->request->userInfo() : null;
        $command = app()->make(CopyCommand::class)->getMassage($key);
        if (empty($command)) return app('json')->fail(lang('invalid_password'));
        $info = [];
        if ($command['uid']){
            $user = app()->make(UserRepository::class)->get($command['uid']);
            $info = [
                'uid' => $user['uid'],
                'nickname' => $user['nickname'],
                'avatar' => $user['avatar'],
            ];
        }
        switch ($command['type']){
            case 0:
                $data = app()->make(ProductRepository::class)->detail($command['id'], $userInfo);
                $ret['product_id'] = $command['id'];
                break;
            case 1:
                $data = app()->make(ProductRepository::class)->detail($command['id'], $userInfo);
                $ret['product_id'] = $command['id'];
                break;
            case 2:
                $data = app()->make(ProductPresellRepository::class)->apiDetail((int)$command['id'], $userInfo);
                $ret['activity_id'] = $command['id'];
                break;
            case 4:
                $data = app()->make(ProductGroupRepository::class)->apiDetail($command['id'], $userInfo);
                $ret['activity_id'] = $command['id'];
                break;
            case 30:
                $data = app()->make(ProductAssistSetRepository::class)->detail($command['id'],$userInfo);
                $ret['activity_id'] = $command['id'];
                break;
            case 40:
                $data = app()->make(ProductGroupBuyingRepository::class)->detail($command['id'],$userInfo);
                $ret['activity_id'] = $command['id'];
                break;
        }
        if ($userInfo && $command['uid']) app()->make(UserRepository::class)->bindSpread($userInfo, $command['uid']);
        $ret['product_type'] =  $command['type'];
        $ret['user'] =  $info;
        $ret['com'] =  $command['com'];
        $ret['data'] =  $data;
        return app('json')->success($ret);
    }

    public function script()
    {
        return \response(systemConfig('static_script'));
    }

    public function units()
    {
        $lang = get_multi_lang();
        $data = app()->make(SystemUnits::class)->getAll($lang);
        return app('json')->success($data);
    }

    public function bank()
    {
        $data = app()->make(SystemBankRepository::class)->all(['is_show'=>1]);
        return app('json')->success($data);
    }

    public function exchangeRate(){
        $app_id = 'wcluajmdqqfo1oni';
        $app_secret = 'aU16QU9wUDR0NWpjYnVsRU1mdngxZz09';
        //人民币换比索
        $url = "https://www.mxnzp.com/api/exchange_rate/aim?from=CNY&to=MXN&app_id=$app_id&app_secret=$app_secret";
        //比索换人民币
        $url = "https://www.mxnzp.com/api/exchange_rate/aim?from=MXN&to=CNY&app_id=$app_id&app_secret=$app_secret";
        $ch = curl_init();//初始化cURL
        curl_setopt($ch,CURLOPT_URL,$url);//抓取指定网页
        curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);//要求结果为字符串并输出到屏幕上
        curl_setopt($ch, CURLOPT_HEADER, 0);//设置header
        $output = curl_exec($ch);//执行并获得HTML内容
        curl_close($ch);//释放cURL句柄
        $res = json_decode($output,true);
        sleep(1);
        //人民币换美元
        $url = "https://www.mxnzp.com/api/exchange_rate/aim?from=CNY&to=USD&app_id=$app_id&app_secret=$app_secret";
        //比索换美元
        $url = "https://www.mxnzp.com/api/exchange_rate/aim?from=MXN&to=USD&app_id=$app_id&app_secret=$app_secret";
        $ch = curl_init();//初始化cURL
        curl_setopt($ch,CURLOPT_URL,$url);//抓取指定网页
        curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);//要求结果为字符串并输出到屏幕上
        curl_setopt($ch, CURLOPT_HEADER, 0);//设置header
        $output = curl_exec($ch);//执行并获得HTML内容
        curl_close($ch);//释放cURL句柄
        $usd = json_decode($output,true);
        //人民币为主
        $data = [
            'mex'   => isset($res['data']['price']) ? ((float)$res['data']['price']+0.025) : 2.8464,
            'usd'   => isset($usd['data']['price']) ? (float)$usd['data']['price'] : 0.1406,
            'rmb'   => 1,
            'create_date'   => date("Y-m-d H:i:s")
        ];

        $data = [
            'mex'   => 1,
            'usd'   => isset($usd['data']['price']) ? (float)$usd['data']['price'] : 0.054,
            'rmb'   => isset($res['data']['price']) ? ((float)$res['data']['price']) : 0.39,
            'create_date'   => date("Y-m-d H:i:s")
        ];
        app()->make(SystemExchangeRateRepository::class)->create($data);
        return app('json')->success(['success'=>'111','data'=>$data,'res'=>$usd]);
    }

    public function uploadCertificate(){
        $file = $this->request->file('file');
        if (!$file)
            return app('json')->fail('请上传文件');
        validate(["file|文件" => [
            'fileSize' => config('upload.filesize'),
            'fileExt' => 'docx,doc,pdf,jpg,jpeg,png,bmp',
            //'fileMime' => 'image/jpeg,image/png',
        ]])->check(['file' => $file]);
        $upload = UploadService::create();
        $data = $upload->to('attach')->move('file');
        if ($data === false) {
            return app('json')->fail($upload->getError());
        }
        return app('json')->success(['src' => $data->filePath]);
    }

    //物流信息
    public function logisticsInfo($code){
        $privatekey = '6a3fab9061804b4891f271d132b60e57';
        $apiAccount = '538556364817965075';
        $url = 'https://demoopenapi.jtjms-mx.com/webopenplatformapi/api/logistics/trace?uuid=8b5a819870fc44798a2c06091273a603';
        $datas = [
            'billCodes' => $code,
        ];
        $data['bizContent'] = json_encode($datas);
        $digest = base64_encode(pack('H*', strtoupper(md5($data['bizContent'].$privatekey))));
        $header = [
            'apiAccount: '.$apiAccount,
            'digest: '.$digest,
            'timestamp: '.$this->msectime(),
            'timezone: GMT-6'
        ];
        $success = $this->http_post($url,$data,$header);
        dd($success);

    }

    //物流下单
    public function logisticsOrder($groupOrder){
        $customerCode = 'J0086027778';
        $privatekey = '6a3fab9061804b4891f271d132b60e57';
        $apiAccount = '538556364817965075';
        $pwd = strtoupper(md5('Xysc123'.'jadada236t2'));
        $digest = base64_encode(pack('H*',md5($customerCode.$pwd.$privatekey)));
        $url = 'https://openapi.jtjms-mx.com/webopenplatformapi/api/order/addOrder';
        //$order = app()->make(StoreOrderRepository::class);
        //$mer = app()->make(MerchantRepository::class);
        $orderInfo = StoreOrder::where(['group_order_id'=>$groupOrder->group_order_id])->order('order_id DESC')->find();
        $mer_id = $orderInfo['mer_id'];
        if(!$mer_id){
            $warehouse_id = 0;
        }else{
            $warehouse_id = Merchant::where(['mer_id'=>$mer_id])->value('warehouse_id');
        }
        //$warehouse = app()->make(WarehouseRepository::class);
        if($warehouse_id != 0){
            $warehouseInfo = Warehouse::where(['id'=>$warehouse_id])->find();
        }else{
            $warehouseInfo = Warehouse::where(['sort'=>1])->find();
        }

        //寄件信息对象
        $sender = [
            'name' => $warehouseInfo['name'], //寄件人姓名   LEIEJ
            'postCode' => $warehouseInfo['post_code'], //寄件邮编   06000
            'mobile' => $warehouseInfo['mobile'], //寄件手机    5555187833
            'phone' => $warehouseInfo['phone'], //寄件电话 5555187833
            'countryCode' => 'MEX', //寄件国家三字码（如：墨西哥=MEX）    MEX
            'prov' => $warehouseInfo['prov'], //寄件州 Ciudad de México
            'city' => $warehouseInfo['city'], //寄件市 Ciudad de México
            'area' => $warehouseInfo['area'], //寄件区域  Cuauhtémoc
            //'address' => 'Av. Arcos de Belén 23, Int. 1606, Colonia Centro, Centro, Cuauhtémoc, 06000 Ciudad de México, CDMX', //寄件详细地址
            'address' => $warehouseInfo['address'], //寄件详细地址
        ];
        $address = explode('--',$groupOrder->user_address);
        //收件信息对象
        $receiver = [
            'name' => $groupOrder->real_name, //收件人姓名
            'postCode' => $address[4], //收件邮编
            'mailBox' => 'Chandler.yu@leiej.com', //收件邮箱
            'mobile' => $groupOrder->user_phone, //收件手机
            'phone' => $groupOrder->user_phone, //收件电话
            'countryCode' => 'MEX', //收件国家三字码（如：墨西哥=MEX）s
            'prov' => $address[6], //收件州
            'city' => $address[5], //收件市
            'area' => $address[3], //收件区域
            'address' => $address[2], //收件详细地址
        ];
        $datas = [
            'customerCode' => $customerCode, //客户编码
            'digest' => $digest, //签名
            'txlogisticId' => $groupOrder->group_order_sn, //客户订单号  自己系-统的订单号
            'expressType' => 'EZ', //快件类型
            'orderType' => 2, //订单类型
            'serviceType' => '01', //服务类型 ：02 门店寄件 ； 01 上门取件
            'deliveryType' => '03', //派送类型：03 派送上门 派件类型：06 门店自提
            'sender' => $sender, //寄件信息对象
            'receiver' => $receiver, //收件信息对象
            'goodsType' => 'bm000007', //物品类型（对应订单主表物品类型）:bm000001 文件bm000002 数码产品bm000003 生活用品bm000004 食品bm000005 服饰bm000006 其他bm000007 生鲜类bm000008 易碎品
            'length' => $groupOrder->total_length, //长，cm
            'width' => $groupOrder->total_width, //宽，cm
            'height' => $groupOrder->total_height, //高，cm
            'weight' => $groupOrder->total_weight, //重量，单位kg，范围0.01-30
            'operateType' => '1', //事件，客户填写“新增”则进行订单新增，；客户传“更新”，则进行订单更新1 新增2 修改
        ];
        $data['bizContent'] = json_encode($datas, JSON_UNESCAPED_UNICODE);
        $digests = base64_encode(pack('H*', strtoupper(md5($data['bizContent'].$privatekey))));
        $header = [
            'apiAccount: '.$apiAccount,
            'digest: '.$digests,
            'timestamp: '.$this->msectime(),
            'timezone: GMT-6'
        ];
        $success = $this->http_post($url,$data,$header);
        if($success['code'] == 1){
            return $success;
        }
        return $success;
    }


    public function calculateFreight(){
        $param = $this->request->param();
        $customerCode = 'Chandler.yu@leiej.com';
        $pwd = md5('Xysc123'.'jadada236t2');
        $privatekey = '6a3fab9061804b4891f271d132b60e57';
        $apiAccount = '538556364817965075';
        $digest = base64_encode(md5($customerCode.$pwd.$privatekey));
        $url = 'https://demoopenapi.jtjms-mx.com/webopenplatformapi/api/spmComCost/getComCost?uuid=8b5a819870fc44798a2c06091273a603';
        $datas = [
            'customerCode' => 'J0086024119',
            'digest'    => 'qUEPzqZV8BmGDpL3tmiWfQ==',
            'originZipCode' => '20300',  //寄件人邮编
            'destinationZipCode' => '47000', //收件人邮编
            'length' => 30, //长,cm
            'width' => 10, //宽,cm
            'height' => 60, //高,cm
            'weight' => 5.02, //重量,单位kg,范围0.01-30
            'productType' => 'EZ',
            'itemType' => 'bm000006' //物品类型
        ];
        $data['bizContent'] = json_encode($datas, JSON_UNESCAPED_UNICODE);
        $header = [
            'apiAccount: 292508153084379141',
            'digest: U40e5sumorgd3YgZzU61Mw==',
            'timestamp: 1565238848921',//$this->msectime()
            'timezone: GMT-6'
        ];
        $success = $this->http_post($url,$data,$header);
        dd($success);
    }

    public function msectime(){
        $now = microtime(true);
        $timestamp = floor($now);
        $microsecond = round(($now - $timestamp) * 1000);
        $str = date('YmdHis', $timestamp) . $microsecond;
        return str_pad($str, 17, '0', STR_PAD_RIGHT);
    }

    public function http_post($url,$data,$headers = null){
        $headers = ['Content-type: application/json;charset=UTF-8', 'Accept: application/json'];
        //if ($token) array_push($headers, "Authorization: {$token}");
        $data = json_encode($data, JSON_UNESCAPED_UNICODE);

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 5);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        $result = curl_exec($curl);
        curl_close($curl);
        return json_decode($result, true);

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 3);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data); //http_build_query($data)
        curl_setopt($curl, CURLOPT_URL, $url);
        if($headers != null) curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        $result = curl_exec($curl);
        curl_close($curl);
        return json_decode($result, true);
    }

    public function httpPost($url,$data){
        $data = http_build_query($data,null,'&',PHP_QUERY_RFC3986);
        $data = str_replace('%28','(',$data);
        $data = str_replace('%29',')',$data);
        $curl = curl_init();
        $a = '';
        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $data,

        ));
        $result = curl_exec($curl);
        if (curl_errno($curl)) {
            $a = curl_error($curl);//捕抓异常
        }
        curl_close($curl);
        return json_decode($result, true);

        $server = $this->request->server();
        //$data = http_build_query($data);
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl, CURLOPT_USERAGENT, $server['HTTP_USER_AGENT']);
        curl_setopt($curl, CURLOPT_REFERER, $server['HTTP_HOST']);
        curl_setopt($curl, CURLOPT_POST, 1);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
        curl_setopt($curl, CURLOPT_TIMEOUT, 300);
        curl_setopt($curl, CURLOPT_HEADER, 0);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        $result = curl_exec($curl);
        curl_close($curl);
        return json_decode($result, true);
    }

    public function http_get($url,$header = null){

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        //curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
        $result = curl_exec($curl);
        curl_close($curl);
        return json_decode($result, true);
    }

    public function expressLst(){
        $express = app()->make(Express::class);
        return app('json')->success($express->expressList());
    }

    //访客登记
    public function visitorLog(){
        $server = $this->request->server();
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $sys = $server['HTTP_USER_AGENT'];
        $visitor = app()->make(SystemVisitorLogDao::class);
        $in = $visitor->toDayIn($ip);
        if($in){
            return 'true';
        }

        $data = [
            'ip' => $ip,
            'browser' => $sys,
            'create_time' => date('Y-m-d H:i:s',time()-50400)
        ];
        return $visitor->add($data);
    }

    //首页标题
    public function homeTitleKey(){
        $lang = get_multi_lang();
        if($lang == 'chinese'){
            $key = [
                "home_title_one",
                "home_title_two",
                "home_title_three",
                "home_title_four",
                "home_title_five"
            ];
        }else{
            $key = [
                "home_title_one_$lang",
                "home_title_two_$lang",
                "home_title_three_$lang",
                "home_title_four_$lang",
                "home_title_five_$lang"
            ];
        }
        $data = merchantConfig(0, $key);
        if($lang == 'chinese'){
            $success = $data;
        }else{
            $success = [
                'home_title_one' => $data["home_title_one_$lang"],
                'home_title_two' => $data["home_title_two_$lang"],
                'home_title_three' => $data["home_title_three_$lang"],
                'home_title_four' => $data["home_title_four_$lang"],
                'home_title_five' => $data["home_title_five_$lang"],
            ];
        }

        return app('json')->success($success);
    }

    //信用卡支付回调
    public function stripeNotify(){
        $jsonStr = json_encode($this->request->post());
        $date = date('Y-m');
        $fi = fopen("PayLog/UseePay_token_$date.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$jsonStr. "\r\n");
        fclose($fi);

        $data = json_decode($jsonStr,true);
        if($data['resultCode'] == 'succeed'){
            $group_order_sn = $data['transactionId'];
            $payment_id = $data['reference'];
            $storeGroupOrder = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_sn' => $group_order_sn]);
            //没有订单信息查余额充值信息
            if(empty($storeGroupOrder)){
//            $GroupOrder = app()->make(StoreGroupOrderRepository::class);
//            $group = $storeGroupOrder->getOne($orderId);
//            app()->make(UserRechargeRepository::class)->paySuccess($group->group_order_sn);
            }else {
                if($storeGroupOrder->paid > 0){
                    return http_response_code(200);
                }
                //处理成功的逻辑，例如：判断支付金额与订单金额，更新订单状态等
                app()->make(StoreOrderRepository::class)->paySuccess($storeGroupOrder, 0, [], $payment_id,10);
                //Purchase
                // $user['remote_addr']  $user['user_agent']
                $user = app()->make(UserRepository::class)->get($storeGroupOrder->uid);
                if($user['facebook_pixel']){
                    $server = $this->request->server();
                    $cookie = $this->request->cookie();
                    $order = app()->make(StoreOrderRepository::class);
                    $cartIds = $order->getCartIds($storeGroupOrder->group_order_id);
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
                        'value'         => $storeGroupOrder->total_price,          // 订单总额（含税、运费等）
                        'content_type'  => 'product',
                        'content_ids'   => $product_id,          // 商品ID数组
                        'num_items'     => $storeGroupOrder->total_num,       // 商品总件数
                        'contents'      => $contents,            // 每个商品明细
                        'order_id'      => (string) $storeGroupOrder->group_order_sn,    // 订单号，用于去重
                    ];
                    self::sendFbEvent('Purchase',$customData,$user,$server,$cookie);
                }
            }
        }else{
            $group_order_sn = $data['transactionId'];
            $error_msg = $data['errorMsg'];
            $storeGroupOrder = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_sn' => $group_order_sn]);
            if($storeGroupOrder){
                app()->make(StoreOrderRepository::class)->payError($storeGroupOrder,$error_msg);
            }
        }

        http_response_code(200);
    }

    //OXXO支付回调
    public function oxxoNotify(){
        $jsonStr = json_encode($this->request->post());
        $date = date('Y-m');
        $fi = fopen("PayLog/OXXOPay_token_$date.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$jsonStr. "\r\n");
        fclose($fi);

        $data = json_decode($jsonStr,true);
        if($data['resultCode'] == 'succeed'){
            $group_order_sn = $data['transactionId'];
            $payment_id = $data['reference'];
            $storeGroupOrder = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_sn' => $group_order_sn]);
            //没有订单信息查余额充值信息
            if(empty($storeGroupOrder)){
//            $GroupOrder = app()->make(StoreGroupOrderRepository::class);
//            $group = $storeGroupOrder->getOne($orderId);
//            app()->make(UserRechargeRepository::class)->paySuccess($group->group_order_sn);
            }else {
                if($storeGroupOrder->paid > 0){
                    return http_response_code(200);
                }
                //处理成功的逻辑，例如：判断支付金额与订单金额，更新订单状态等
                app()->make(StoreOrderRepository::class)->paySuccess($storeGroupOrder, 0, [], $payment_id,11);
                //Purchase
                // $user['remote_addr']  $user['user_agent']

                $user = app()->make(UserRepository::class)->get($storeGroupOrder->uid);
                if($user['facebook_pixel']){
                    $server = $this->request->server();
                    $cookie = $this->request->cookie();
                    $order = app()->make(StoreOrderRepository::class);
                    $cartIds = $order->getCartIds($storeGroupOrder->group_order_id);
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
                        'value'         => $storeGroupOrder->total_price,          // 订单总额（含税、运费等）
                        'content_type'  => 'product',
                        'content_ids'   => $product_id,          // 商品ID数组
                        'num_items'     => $storeGroupOrder->total_num,       // 商品总件数
                        'contents'      => $contents,            // 每个商品明细
                        'order_id'      => (string) $storeGroupOrder->group_order_sn,    // 订单号，用于去重
                    ];
                    self::sendFbEvent('Purchase',$customData,$user,$server,$cookie);
                }
            }
        }

        http_response_code(200);
    }

    //Google支付回调
    public function googleNotify(){
        $jsonStr = json_encode($this->request->post());
        $date = date('Y-m');
        $fi = fopen("PayLog/GooglePay_$date.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$jsonStr. "\r\n");
        fclose($fi);

        $data = json_decode($jsonStr,true);
        if($data['resultCode'] == 'succeed'){
            $group_order_sn = $data['transactionId'];
            $payment_id = $data['reference'];
            $storeGroupOrder = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_sn' => $group_order_sn]);
            //没有订单信息查余额充值信息
            if(empty($storeGroupOrder)){
//            $GroupOrder = app()->make(StoreGroupOrderRepository::class);
//            $group = $storeGroupOrder->getOne($orderId);
//            app()->make(UserRechargeRepository::class)->paySuccess($group->group_order_sn);
            }else {
                if($storeGroupOrder->paid > 0){
                    return http_response_code(200);
                }
                //处理成功的逻辑，例如：判断支付金额与订单金额，更新订单状态等
                app()->make(StoreOrderRepository::class)->paySuccess($storeGroupOrder, 0, [], $payment_id,12);
                //Purchase
                // $user['remote_addr']  $user['user_agent']
                $user = app()->make(UserRepository::class)->get($storeGroupOrder->uid);
                if($user['facebook_pixel']){
                    $server = $this->request->server();
                    $cookie = $this->request->cookie();
                    $order = app()->make(StoreOrderRepository::class);
                    $cartIds = $order->getCartIds($storeGroupOrder->group_order_id);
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
                        'value'         => $storeGroupOrder->total_price,          // 订单总额（含税、运费等）
                        'content_type'  => 'product',
                        'content_ids'   => $product_id,          // 商品ID数组
                        'num_items'     => $storeGroupOrder->total_num,       // 商品总件数
                        'contents'      => $contents,            // 每个商品明细
                        'order_id'      => (string) $storeGroupOrder->group_order_sn,    // 订单号，用于去重
                    ];
                    self::sendFbEvent('Purchase',$customData,$user,$server,$cookie);
                }
            }
        }

        http_response_code(200);
    }

    //Apple支付回调
    public function appleNotify(){
        $jsonStr = json_encode($this->request->post());
        $date = date('Y-m');
        $fi = fopen("PayLog/ApplePay_$date.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$jsonStr. "\r\n");
        fclose($fi);

        $data = json_decode($jsonStr,true);
        if($data['resultCode'] == 'succeed'){
            $group_order_sn = $data['transactionId'];
            $payment_id = $data['reference'];
            $storeGroupOrder = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_sn' => $group_order_sn]);
            //没有订单信息查余额充值信息
            if(empty($storeGroupOrder)){
//            $GroupOrder = app()->make(StoreGroupOrderRepository::class);
//            $group = $storeGroupOrder->getOne($orderId);
//            app()->make(UserRechargeRepository::class)->paySuccess($group->group_order_sn);
            }else {
                if($storeGroupOrder->paid > 0){
                    return http_response_code(200);
                }
                //处理成功的逻辑，例如：判断支付金额与订单金额，更新订单状态等
                app()->make(StoreOrderRepository::class)->paySuccess($storeGroupOrder, 0, [], $payment_id,13);
                //Purchase
                // $user['remote_addr']  $user['user_agent']
                $user = app()->make(UserRepository::class)->get($storeGroupOrder->uid);
                if($user['facebook_pixel']){
                    $server = $this->request->server();
                    $cookie = $this->request->cookie();
                    $order = app()->make(StoreOrderRepository::class);
                    $cartIds = $order->getCartIds($storeGroupOrder->group_order_id);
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
                        'value'         => $storeGroupOrder->total_price,          // 订单总额（含税、运费等）
                        'content_type'  => 'product',
                        'content_ids'   => $product_id,          // 商品ID数组
                        'num_items'     => $storeGroupOrder->total_num,       // 商品总件数
                        'contents'      => $contents,            // 每个商品明细
                        'order_id'      => (string) $storeGroupOrder->group_order_sn,    // 订单号，用于去重
                    ];
                    self::sendFbEvent('Purchase',$customData,$user,$server,$cookie);
                }
            }
        }

        http_response_code(200);
    }

    //信用卡支付创建订单
    public function stripeCreate(){
        $stripeSecretKey = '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';
        $stripe = new StripeClient($stripeSecretKey);
        header('Content-Type: application/json');
        $orderId = $this->request->get('result');
        $storeGroupOrder = app()->make(StoreGroupOrderRepository::class);
        $group = $storeGroupOrder->getOne($orderId);
        $groupOrder = $storeGroupOrder->detail($group->uid, (int)$orderId, false, 0);
        if (!$groupOrder) return app('json')->fail(lang('The_order_does_not_exist_or_has_been_paid'));
        $groupOrderUpd = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_sn' => $group->group_order_sn]);

        $type = 'Visa';
        if (!in_array($type, StoreOrderRepository::PAY_TYPE))
            return app('json')->fail(lang('Please_select_the_correct_method_of_payment'));

        try {
            $paymentIntent = $stripe->paymentIntents->create([
                'amount' => (float)$group->pay_price * 100,
                'currency' => 'mxn',
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
            ]);

            $output = [
                'clientSecret' => $paymentIntent->client_secret,
            ];
            $groupOrderUpd->client_secret = $paymentIntent->client_secret;
            $groupOrderUpd->save();
            $store_order = app()->make(StoreOrderRepository::class)->changePayType($groupOrder, array_search($type, StoreOrderRepository::PAY_TYPE),0);

            $msg = $output;
        } catch (\Error $e) {
            http_response_code(500);
            $msg = ['error' => $e->getMessage()];
        }
        return app('json')->jsresponse($msg);
    }

    //信用卡支付成功跳转
    public function stripePay(){
        $url = 'https://www.leiej.com/user/order_list?type=1';
        echo " <script  language = 'javascript' type = 'text/javascript' > ";
        echo " window.location.href = '$url' ";
        echo " </script > ";
        return "success";
    }

    //信用卡退款
    public function stripeRefunds($payment_id,$refund_price){
        $stripeSecretKey = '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';
        $stripe = new StripeClient($stripeSecretKey);
        $res = $stripe->refunds->create([
            'payment_intent' => $payment_id,
            'amount' => $refund_price * 100
        ]);
        if($res){
            return true;
        }else{
            return false;
        }
    }

    //Useepay信用卡获取Token
    public function payGetToken($id, StoreGroupOrderRepository $groupOrderRepository){
        $res = $this->payTokenSend($id,$groupOrderRepository);
        if($res['errorCode'] == '1100'){
            $newId = $this->repeatOrder($id,$groupOrderRepository);
            $res = $this->payTokenSend($newId,$groupOrderRepository);
        }
        return app('json')->success($res);
    }

    public function payTokenSend($id,$groupOrderRepository){
        $group = $groupOrderRepository->getOne($id);
        $uid = $group['uid'];
        $userVisitRepository = app()->make(UserVisitRepository::class);
        $page = '点击VISA&MASTER支付';
        $server = $this->request->server();
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $user_agent = $server['HTTP_USER_AGENT'];
        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $device = get_mobile_info($server['HTTP_USER_AGENT']);
        $userVisitRepository->visitAll($uid, $page,'pay',$device,$ip,$user_agent,$remote_addr);
        $groupOrder = $groupOrderRepository->detail($uid, (int)$id ,true, 0);
        //$address = explode('--',$groupOrder['user_address']);
        $info = $groupOrder->append(['cancel_time', 'cancel_unix'])->toArray();
        $user = app()->make(UserRepository::class)->get($info['uid']);

        $addressInfo = app()->make(UserAddressRepository::class)->getId($info['address_id']);
        $code = app()->make(MexicoAreaRepository::class)->CityGetCode($addressInfo['city']);
        $type = 'Visa';
        $store_order = app()->make(StoreOrderRepository::class)->changePayType($groupOrder, array_search($type, StoreOrderRepository::PAY_TYPE),0);

        $groupOrder['user_address'] = str_replace('--',' ',$groupOrder['user_address']);
        $billingAddress = [
            'email'  => $user['email'],
            'firstName'  => $addressInfo['real_name'],
            'lastName'  => $addressInfo['last_name'],
            'street'  => $addressInfo['street'],
            'postalCode'  => $addressInfo['post_code'],
            'city'  => $addressInfo['state'],
            'state'  => $code,
            'country'  => 'MX',
        ];
        $goodsInfo = [];
        $product_id = 0;
        $products = [];
        $contentIds = [];
        $total_num = 0;
        foreach ($info['orderList'][0]['orderProduct'] as $k=>$v){
            //pixel
            $contentIds[] = $v['cart_info']['product']['product_id'];
            $products[] = [
                'id' => $v['cart_info']['product']['product_id'],
                'quantity'  => $v['product_num'],
                'item_price' => $v['product_price']
            ];
            $total_num += (int)$v['product_num'];

            $goods = [
                'id'    => $v['cart_info']['productAttr']['unique'],
                'name'  => $v['cart_info']['product']['store_name_spanish'],
                'body'  => $v['cart_info']['product']['store_name_spanish'],
                'quantity'  => $v['product_num'],
                'price'  => $v['product_price'],
            ];
            $goodsInfo[] = $goods;
            if($k == 0){
                $product_id = $v['cart_info']['product']['product_id'];
            }
        }

        $shippingAddress = [
            'email'  => $user['email'],
            'firstName'  => $addressInfo['real_name'],
            'lastName'  => $addressInfo['last_name'],
            'street'  => $addressInfo['street'],
            'postalCode'  => $addressInfo['post_code'],
            'city'  => $addressInfo['state'],
            'state'  => $code,
            'country'  => 'MX',
        ];
        $orderInfo = [
            'subject' => $info['orderList'][0]['orderProduct'][0]['cart_info']['product']['store_name_spanish'],
            'goodsInfo' => $goodsInfo,
            'shippingAddress' => $shippingAddress,
        ];
        $payerInfo = [
            'paymentMethod'     => 'credit_card_only',
            'authorizationMethod' => 'cvv',//cvv
            'billingAddress' => $billingAddress
        ];
        $userInfo = [
            'userId' => $groupOrder['uid'],
            'ip' => $user['last_ip'],
            'email' => $user['email']
        ];
        $type = $this->request->param('type','H5');
        if($type == 'PC'){
            $terminalType = 'WEB';
            $redirectUrl = 'https://www.leiej.com/user/order_list?type=1';
        }else{
            $terminalType = 'H5';
            $redirectUrl = 'https://m.leiej.com/pages/users/order_list/index';
            $redirectUrl = 'https://www.leiej.com/user/order_list?type=1';
        }
        $deviceInfo = [
            'fingerPrintId' => '设备指纹id',
            'mac' => '设备mac地址'
        ];
        $deviceInfo = json_encode($deviceInfo,JSON_UNESCAPED_UNICODE);
        $payerInfo = json_encode($payerInfo,JSON_UNESCAPED_UNICODE);
        $orderInfo = json_encode($orderInfo,JSON_UNESCAPED_UNICODE);
        $userInfo = json_encode($userInfo,JSON_UNESCAPED_UNICODE);
        $param = [
            'amount'    => (float)$info['pay_price'] * 100,
            'appId'     => 'www.leiej.com',
            'autoRedirect' => 'false',
            'country'   => 'MX',
            'currency'  => 'MXN',
            'deviceInfo' => $deviceInfo,
            'merchantNo' => env('USEEPAY.MERCHANT_ID'),
            'notifyUrl' => 'https://admin.leiej.com/api/notice/stripe',
            'orderInfo' => $orderInfo,
            'payerInfo' => $payerInfo,
            'redirectUrl' => $redirectUrl,
            'signType'  => 'MD5',
            'terminalType' => $terminalType,
            'transactionExpirationTime' => '1880',
            'transactionId' => $info['group_order_sn'],
            'transactionType' => 'pay',
            'userInfo'  => $userInfo,
            'version'   => '1.0',
            'payment_method' => 'credit_card_only'
        ];

        $str = '';
        ksort($param);
        //reset($param);
        foreach ($param as $k=>$v){
            $val = trim($v);
            if (strlen($val) > 0 && $k != 'sign') {
                $str .= '&' . $k . '=' . $val;
            }
        }
        //$param = str_replace("\\","",$param);
        $str = substr($str,1);
        $str .= '&pkey='. env('USEEPAY.MD5');
        $param['sign'] = strtolower(md5($str));

        $url = "https://pay-gateway.useepay.com/cashier";
        $res = $this->httpPost($url,$param);
        $res['product_id'] = $product_id;
        $res['aacc'] = 'aacc1';
        $jsonStr = json_encode($res);
        $date = date('Y-m');
        $fi = fopen("PayLog/Crete_OXXOVisaPay_$date.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$jsonStr. "\r\n");
        fclose($fi);

        $user = app()->make(UserRepository::class)->get($group['uid']);
        if($user['facebook_pixel']){
            $server = $this->request->server();
            $cookie = $this->request->cookie();
            $order = app()->make(StoreOrderRepository::class);
            $cartIds = $order->getCartIds($group['group_order_id']);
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
                'value'         => $group['total_price'],
                'content_type'  => 'product',
                'content_ids'   => $product_id,
                'num_items'     => $group['total_num'],
                'contents'      => $contents,
            ];
            self::sendFbEvent('InitiateCheckout',$customData,$user,$server,$cookie);
        }
        return $res;
    }

    //OXXO支付
    public function oxxoPay($id, StoreGroupOrderRepository $groupOrderRepository){
        $group = $groupOrderRepository->getOne($id);
        if($group['pay_type'] == 11 && $group['payment_info_time'] > date("Y-m-d H:i:s") && $group['payment_info']){
            $res = json_decode($group['payment_info'],true);
        }else{
            $res = $this->oxxoPaySend($id,$groupOrderRepository);
            if($res['errorCode'] == '1100'){
                $newId = $this->repeatOrder($id,$groupOrderRepository);
                $res = $this->oxxoPaySend($newId,$groupOrderRepository);
            }
        }
        return app('json')->success($res);
    }

    public function oxxoPaySend($id, $groupOrderRepository){
        $group = $groupOrderRepository->getOne($id);
        $uid = $group['uid'];
        $userVisitRepository = app()->make(UserVisitRepository::class);
        $page = '点击OXXO支付';
        $server = $this->request->server();
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $user_agent = $server['HTTP_USER_AGENT'];
        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $device = get_mobile_info($server['HTTP_USER_AGENT']);
        $userVisitRepository->visitAll($uid, $page,'pay',$device,$ip,$user_agent,$remote_addr);
        $groupOrder = $groupOrderRepository->detail($uid, (int)$id ,true, 0);
        $info = $groupOrder->append(['cancel_time', 'cancel_unix'])->toArray();
        $user = app()->make(UserRepository::class)->get($info['uid']);
        $addressInfo = app()->make(UserAddressRepository::class)->getId($info['address_id']);
        $code = app()->make(MexicoAreaRepository::class)->CityGetCode($addressInfo['city']);
        //$groupOrder['user_address'] = str_replace('--',' ',$groupOrder['user_address']);
        $redis = new Redis();
        $redis->connect(env('REDIS.REDIS_HOSTNAME'), env('REDIS.PORT'));
        $redis->auth(env('REDIS.REDIS_PASSWORD'));
        $redis->rPush('pay_notice:ids', $id);
//        $param = [
//            'id' => $id,
//            'send_time' => strtotime('+8 hours'),
//            'template_id' => 'ORDER_PAYMENT_REMINDER_01_OXXO'
//        ];
//        $redis->set("order:$id",json_encode($param));
//        $redis->rPush('pay_notice5:ids', $id);
        $param2 = [
            'id' => $id,
            'send_time' => strtotime('+5 minute'),
            'template_id' => 'ORDER_PAYMENT_REMINDER_01_OXXO'
        ];
        $redis->set("order5:$id",json_encode($param2));
        $goodsInfo = [];
        $product_id = 0;
        foreach ($info['orderList'][0]['orderProduct'] as $k=>$v){
            $goods = [
                'id'    => $v['cart_info']['productAttr']['unique'],
                'name'  => $v['cart_info']['product']['store_name_spanish'],
                'body'  => $v['cart_info']['product']['store_name_spanish'],
                'quantity'  => $v['product_num'],
                'price'  => $v['product_price'],
            ];
            $goodsInfo[] = $goods;
            if($k == 0){
                $product_id = $v['cart_info']['product']['product_id'];
            }
        }
        $shippingAddress = [
            'email'  => $user['email'],
            'firstName'  => $addressInfo['real_name'],
            'lastName'  => $addressInfo['last_name'],
            'street'  => $addressInfo['street'],
            'postalCode'  => $addressInfo['post_code'],
            'city'  => $addressInfo['state'],
            'state'  => $code,
            'country'  => 'MX',
        ];
        $orderInfo = [
            'subject' => $info['orderList'][0]['orderProduct'][0]['cart_info']['product']['store_name_spanish'],
            'goodsInfo' => $goodsInfo,
            'shippingAddress' => $shippingAddress,
        ];


        $payerInfo = [
            'paymentMethod'     => 'oxxo',
            //'authorizationMethod' => 'threeds2.0',
            'firstName'  => $addressInfo['real_name'],
            'lastName'  => $addressInfo['last_name'],
            'email' => $user['email'],
            'document' => 'Identity number',
            //'billingDescriptor' => '',
            //'billingAddress' => $billingAddress
        ];
        $userInfo = [
            'userId' => $groupOrder['uid'],
            'ip' => $user['last_ip'],
            'email' => $user['email'],
            'phoneNo' => $user['phone'],
            'createTime' => date('YmdHis'),
        ];
        $type = $this->request->param('type') ? $this->request->param('type') : 'H5';
        if($type == 'PC'){
            $redirectUrl = 'https://www.leiej.com/user/order_list?type=1';
        }else{
            $redirectUrl = 'https://m.leiej.com/pages/users/order_list/index';
            $redirectUrl = 'https://www.leiej.com/user/order_list?type=1';
        }
        $payerInfo = json_encode($payerInfo,JSON_UNESCAPED_UNICODE);
        $userInfo = json_encode($userInfo,JSON_UNESCAPED_UNICODE);
        $orderInfo = json_encode($orderInfo,JSON_UNESCAPED_UNICODE);
        $param = [
            'amount'    => (float)$info['pay_price'] * 100,
            'appId'     => 'www.leiej.com',
            'autoRedirect' => 'false',
            'country'   => 'MX',
            'currency'  => 'MXN',
            'merchantNo' => env('USEEPAY.MERCHANT_ID'), // test  500000000011162  线上 500000000015262
            'notifyUrl' => 'https://admin.leiej.com/api/notice/oxxo',
            'orderInfo' => $orderInfo,
            'payerInfo' => $payerInfo,
            'redirectUrl' => $redirectUrl,
            'signType'  => 'MD5',
            'echoParam'  => 'echoParam',
            'transactionExpirationTime' => '6',
            'transactionId' => $info['group_order_sn'],
            'transactionType' => 'pay',
            'userInfo'  => $userInfo,
            'version'   => '2.0',
            'payment_method' => 'oxxo'
        ];

        $str = '';
        ksort($param);
        //reset($param);
        foreach ($param as $k=>$v){
            $val = trim($v);
            if (strlen($val) > 0 && $k != 'sign') {
                $str .= '&' . $k . '=' . $val;
            }
        }
        //$param = str_replace("\\","",$param);
        $str = substr($str,1);
        //test
        //$pkey = '1NvQNLOY3jeniS60k020MUQE42590YMnfsH3Owh0WGNCcT0JdUWpn3J3H1wMslSO06d0ML1e7UIP1ypVedDUDdqGsJUFnAbh5L76BTOA9w1H4HXArkgVjuoxtzNMM7U1';
        //线上
        $pkey = env('USEEPAY.MD5');
        $str .= '&pkey='.$pkey;
        $param['sign'] = strtolower(md5($str));
        //test
        //$url = "https://pay-gateway1.uat.useepay.com/cashier";
        //线上
        $url = "https://pay-gateway.useepay.com/cashier";
        $res = $this->httpPost($url,$param);
        $res['product_id'] = $product_id;
        $jsonStr = json_encode($res);
        $date = date('Y-m');
        $fi = fopen("PayLog/Crete_OXXOPay_$date.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$jsonStr. "\r\n");
        fclose($fi);
        $products = [];
        $contentIds = [];
        $total_num = 0;
        foreach ($info['orderList'][0]['orderProduct'] as $k=>$v){
            //pixel
            $contentIds[] = $v['cart_info']['product']['product_id'];
            $products[] = [
                'id' => $v['cart_info']['product']['product_id'],
                'quantity'  => $v['product_num'],
                'item_price' => $v['product_price']
            ];
            $total_num += (int)$v['product_num'];
        }
        $user = app()->make(UserRepository::class)->get($group['uid']);
        if($user['facebook_pixel']){
            $server = $this->request->server();
            $cookie = $this->request->cookie();
            $order = app()->make(StoreOrderRepository::class);
            $cartIds = $order->getCartIds($group['group_order_id']);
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
                'value'         => $group['total_price'],
                'content_type'  => 'product',
                'content_ids'   => $product_id,
                'num_items'     => $group['total_num'],
                'contents'      => $contents,
            ];
            self::sendFbEvent('InitiateCheckout',$customData,$user,$server,$cookie);
        }

        $type = 'OXXO';
        $store_order = app()->make(StoreOrderRepository::class)->changePayType($groupOrder, array_search($type, StoreOrderRepository::PAY_TYPE),0,$res);

        return $res;
    }

    //Google支付
    public function googlePay($id, StoreGroupOrderRepository $groupOrderRepository){
        $group = $groupOrderRepository->getOne($id);
        if($group['pay_type'] == 12 && $group['payment_info_time'] > date("Y-m-d H:i:s") && $group['payment_info']){
            $res = json_decode($group['payment_info'],true);
        }else{
            $res = $this->googlePaySend($id,$groupOrderRepository);
            if($res['errorCode'] == '1100'){
                $newId = $this->repeatOrder($id,$groupOrderRepository);
                $res = $this->googlePaySend($newId,$groupOrderRepository);
            }
        }
        return app('json')->success($res);
    }

    public function googlePaySend($id,$groupOrderRepository){
        $group = $groupOrderRepository->getOne($id);
        $uid = $group['uid'];
        $userVisitRepository = app()->make(UserVisitRepository::class);
        $page = '点击GooglePay支付';
        $server = $this->request->server();
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $user_agent = $server['HTTP_USER_AGENT'];
        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $device = get_mobile_info($server['HTTP_USER_AGENT']);
        $userVisitRepository->visitAll($uid, $page,'pay',$device,$ip,$user_agent,$remote_addr);
        $groupOrder = $groupOrderRepository->detail($uid, (int)$id ,true, 0);
        $info = $groupOrder->append(['cancel_time', 'cancel_unix'])->toArray();
        $user = app()->make(UserRepository::class)->get($info['uid']);
        $addressInfo = app()->make(UserAddressRepository::class)->getId($info['address_id']);
        $code = app()->make(MexicoAreaRepository::class)->CityGetCode($addressInfo['city']);

        //$groupOrder['user_address'] = str_replace('--',' ',$groupOrder['user_address']);
        $goodsInfo = [];
        $product_id = 0;
        foreach ($info['orderList'][0]['orderProduct'] as $k=>$v){
            $goods = [
                'id'    => $v['cart_info']['productAttr']['unique'],
                'name'  => $v['cart_info']['product']['store_name_spanish'],
                'body'  => $v['cart_info']['product']['store_name_spanish'],
                'quantity'  => $v['product_num'],
                'price'  => $v['product_price'],
            ];
            $goodsInfo[] = $goods;
            if($k == 0){
                $product_id = $v['cart_info']['product']['product_id'];
            }
        }
        $shippingAddress = [
            'email'  => $user['email'],
            'firstName'  => $addressInfo['real_name'],
            'lastName'  => $addressInfo['last_name'],
            'street'  => $addressInfo['street'],
            'postalCode'  => $addressInfo['post_code'],
            'city'  => $addressInfo['state'],
            'state'  => $code,
            'country'  => 'MX',
        ];
        $orderInfo = [
            'subject' => $info['orderList'][0]['orderProduct'][0]['cart_info']['product']['store_name_spanish'],
            'goodsInfo' => $goodsInfo,
            'shippingAddress' => $shippingAddress,
        ];

        $payerInfo = [
            'paymentMethod'     => 'googlepay',
            //'authorizationMethod' => 'threeds2.0',
            'firstName'  => $addressInfo['real_name'],
            'lastName'  => $addressInfo['last_name'],
            'email' => $user['email'],
            'document' => 'Identity number',
            //'billingDescriptor' => '',
            //'billingAddress' => $billingAddress
        ];
        $userInfo = [
            'userId' => $groupOrder['uid'],
            'ip' => $user['last_ip'],
            'email' => $user['email'],
            'phoneNo' => $user['phone'],
            'createTime' => date('YmdHis'),
        ];

        $type = $this->request->param('type') ? $this->request->param('type') : 'H5';
        if($type == 'PC'){
            $redirectUrl = 'https://www.leiej.com/user/order_list?type=1';
        }else{
            $redirectUrl = 'https://m.leiej.com/pages/users/order_list/index';
            $redirectUrl = 'https://www.leiej.com/user/order_list?type=1';
        }
        $payerInfo = json_encode($payerInfo,JSON_UNESCAPED_UNICODE);
        $userInfo = json_encode($userInfo,JSON_UNESCAPED_UNICODE);
        $orderInfo = json_encode($orderInfo,JSON_UNESCAPED_UNICODE);
        $param = [
            'amount'    => (float)$info['pay_price'] * 100,
            'appId'     => 'www.leiej.com',
            'autoRedirect' => 'false',
            'country'   => 'MX',
            'currency'  => 'MXN',
            'merchantNo' => env('USEEPAY.MERCHANT_ID'), // test  500000000011162  线上 500000000015262
            'notifyUrl' => 'https://admin.leiej.com/api/notice/google',
            'orderInfo' => $orderInfo,
            'payerInfo' => $payerInfo,
            'redirectUrl' => $redirectUrl,
            'signType'  => 'MD5',
            'echoParam'  => 'echoParam',
            'transactionExpirationTime' => '1880',
            'transactionId' => $info['group_order_sn'],
            'transactionType' => 'pay',
            'userInfo'  => $userInfo,
            'version'   => '1.0',
            'payment_method' => 'google_pay'
        ];

        $str = '';
        ksort($param);
        //reset($param);
        foreach ($param as $k=>$v){
            $val = trim($v);
            if (strlen($val) > 0 && $k != 'sign') {
                $str .= '&' . $k . '=' . $val;
            }
        }
        //$param = str_replace("\\","",$param);
        $str = substr($str,1);
        //test
        //$pkey = '1NvQNLOY3jeniS60k020MUQE42590YMnfsH3Owh0WGNCcT0JdUWpn3J3H1wMslSO06d0ML1e7UIP1ypVedDUDdqGsJUFnAbh5L76BTOA9w1H4HXArkgVjuoxtzNMM7U1';
        //线上
        $pkey = env('USEEPAY.MD5');
        $str .= '&pkey='.$pkey;
        $param['sign'] = strtolower(md5($str));
        //test
        //$url = "https://pay-gateway1.uat.useepay.com/cashier";
        //线上
        $url = "https://pay-gateway.useepay.com/cashier";
        $res = $this->httpPost($url,$param);
        $res['product_id'] = $product_id;
        $jsonStr = json_encode($res);
        $date = date('Y-m');
        $fi = fopen("PayLog/Crete_OXXOGooglePay_$date.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$jsonStr. "\r\n");
        fclose($fi);
        $products = [];
        $contentIds = [];
        $total_num = 0;
        foreach ($info['orderList'][0]['orderProduct'] as $k=>$v){
            //pixel
            $contentIds[] = $v['cart_info']['product']['product_id'];
            $products[] = [
                'id' => $v['cart_info']['product']['product_id'],
                'quantity'  => $v['product_num'],
                'item_price' => $v['product_price']
            ];
            $total_num += (int)$v['product_num'];
        }
        $user = app()->make(UserRepository::class)->get($group['uid']);
        if($user['facebook_pixel']){
            $server = $this->request->server();
            $cookie = $this->request->cookie();
            $order = app()->make(StoreOrderRepository::class);
            $cartIds = $order->getCartIds($group['group_order_id']);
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
                'value'         => $group['total_price'],
                'content_type'  => 'product',
                'content_ids'   => $product_id,
                'num_items'     => $group['total_num'],
                'contents'      => $contents,
            ];
            self::sendFbEvent('InitiateCheckout',$customData,$user,$server,$cookie);
        }

        $type = 'GooglePay';
        $store_order = app()->make(StoreOrderRepository::class)->changePayType($groupOrder, array_search($type, StoreOrderRepository::PAY_TYPE),0,$res);
        return $res;
    }

    //Apple支付
    public function applePay($id, StoreGroupOrderRepository $groupOrderRepository){
        $group = $groupOrderRepository->getOne($id);
        if($group['pay_type'] == 13 && $group['payment_info_time'] > date("Y-m-d H:i:s") && $group['payment_info']){
            $res = json_decode($group['payment_info'],true);
        }else{
            $res = $this->applePaySend($id,$groupOrderRepository);
            if($res['errorCode'] == '1100'){
                $newId = $this->repeatOrder($id,$groupOrderRepository);
                $res = $this->applePaySend($newId,$groupOrderRepository);
            }
        }
        return app('json')->success($res);
    }

    public function applePaySend($id,$groupOrderRepository){
        $group = $groupOrderRepository->getOne($id);
        $uid = $group['uid'];
        $userVisitRepository = app()->make(UserVisitRepository::class);
        $page = '点击ApplePay支付';
        $server = $this->request->server();
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $user_agent = $server['HTTP_USER_AGENT'];
        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $device = get_mobile_info($server['HTTP_USER_AGENT']);
        $userVisitRepository->visitAll($uid, $page,'pay',$device,$ip,$user_agent,$remote_addr);
        $groupOrder = $groupOrderRepository->detail($uid, (int)$id ,true, 0);
        $info = $groupOrder->append(['cancel_time', 'cancel_unix'])->toArray();
        $user = app()->make(UserRepository::class)->get($info['uid']);
        $addressInfo = app()->make(UserAddressRepository::class)->getId($info['address_id']);
        $code = app()->make(MexicoAreaRepository::class)->CityGetCode($addressInfo['city']);

        //$groupOrder['user_address'] = str_replace('--',' ',$groupOrder['user_address']);
        $goodsInfo = [];
        $product_id = 0;
        foreach ($info['orderList'][0]['orderProduct'] as $k=>$v){
            $goods = [
                'id'    => $v['cart_info']['productAttr']['unique'],
                'name'  => $v['cart_info']['product']['store_name_spanish'],
                'body'  => $v['cart_info']['product']['store_name_spanish'],
                'quantity'  => $v['product_num'],
                'price'  => $v['product_price'],
            ];
            $goodsInfo[] = $goods;
            if($k == 0){
                $product_id = $v['cart_info']['product']['product_id'];
            }
        }
        $shippingAddress = [
            'email'  => $user['email'],
            'firstName'  => $addressInfo['real_name'],
            'lastName'  => $addressInfo['last_name'],
            'street'  => $addressInfo['street'],
            'postalCode'  => $addressInfo['post_code'],
            'city'  => $addressInfo['state'],
            'state'  => $code,
            'country'  => 'MX',
        ];
        $orderInfo = [
            'subject' => $info['orderList'][0]['orderProduct'][0]['cart_info']['product']['store_name_spanish'],
            'goodsInfo' => $goodsInfo,
            'shippingAddress' => $shippingAddress,
        ];

        $payerInfo = [
            'paymentMethod'     => 'applepay',//googlepay
            //'authorizationMethod' => 'threeds2.0',
            'firstName'  => $addressInfo['real_name'],
            'lastName'  => $addressInfo['last_name'],
            'email' => $user['email'],
            'document' => 'Identity number',
            //'billingDescriptor' => '',
            //'billingAddress' => $billingAddress
        ];
        $userInfo = [
            'userId' => $groupOrder['uid'],
            'ip' => $user['last_ip'],
            'email' => $user['email'],
            'phoneNo' => $user['phone'],
            'createTime' => date('YmdHis'),
        ];

        $type = $this->request->param('type') ? $this->request->param('type') : 'H5';
        if($type == 'PC'){
            $redirectUrl = 'https://www.leiej.com/user/order_list?type=1';
        }else{
            $redirectUrl = 'https://m.leiej.com/pages/users/order_list/index';
            $redirectUrl = 'https://www.leiej.com/user/order_list?type=1';
        }
        $payerInfo = json_encode($payerInfo,JSON_UNESCAPED_UNICODE);
        $userInfo = json_encode($userInfo,JSON_UNESCAPED_UNICODE);
        $orderInfo = json_encode($orderInfo,JSON_UNESCAPED_UNICODE);
        $param = [
            'amount'    => (float)$info['pay_price'] * 100,
            'appId'     => 'www.leiej.com',
            'autoRedirect' => 'false',
            'country'   => 'MX',
            'currency'  => 'MXN',
            'merchantNo' => env('USEEPAY.MERCHANT_ID'), // test  500000000011162  线上 500000000015262
            'notifyUrl' => 'https://admin.leiej.com/api/notice/apple',
            'orderInfo' => $orderInfo,
            'payerInfo' => $payerInfo,
            'redirectUrl' => $redirectUrl,
            'signType'  => 'MD5',
            'echoParam'  => 'echoParam',
            'transactionExpirationTime' => '1880',
            'transactionId' => $info['group_order_sn'],
            'transactionType' => 'pay',
            'userInfo'  => $userInfo,
            'version'   => '1.0',
            'payment_method' => 'apple_pay'
        ];

        $str = '';
        ksort($param);
        //reset($param);
        foreach ($param as $k=>$v){
            $val = trim($v);
            if (strlen($val) > 0 && $k != 'sign') {
                $str .= '&' . $k . '=' . $val;
            }
        }
        //$param = str_replace("\\","",$param);
        $str = substr($str,1);
        //test
        //$pkey = '1NvQNLOY3jeniS60k020MUQE42590YMnfsH3Owh0WGNCcT0JdUWpn3J3H1wMslSO06d0ML1e7UIP1ypVedDUDdqGsJUFnAbh5L76BTOA9w1H4HXArkgVjuoxtzNMM7U1';
        //线上
        $pkey = env('USEEPAY.MD5');
        $str .= '&pkey='.$pkey;
        $param['sign'] = strtolower(md5($str));
        //test
        //$url = "https://pay-gateway1.uat.useepay.com/cashier";
        //线上
        $url = "https://pay-gateway.useepay.com/cashier";
        $res = $this->httpPost($url,$param);
        $res['product_id'] = $product_id;
        $jsonStr = json_encode($res);
        $date = date('Y-m');
        $fi = fopen("PayLog/Crete_OXXOApplePay_$date.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$jsonStr. "\r\n");
        fclose($fi);
        $products = [];
        $contentIds = [];
        $total_num = 0;
        foreach ($info['orderList'][0]['orderProduct'] as $k=>$v){
            //pixel
            $contentIds[] = $v['cart_info']['product']['product_id'];
            $products[] = [
                'id' => $v['cart_info']['product']['product_id'],
                'quantity'  => $v['product_num'],
                'item_price' => $v['product_price']
            ];
            $total_num += (int)$v['product_num'];
        }
        $user = app()->make(UserRepository::class)->get($group['uid']);
        if($user['facebook_pixel']){
            $server = $this->request->server();
            $cookie = $this->request->cookie();
            $order = app()->make(StoreOrderRepository::class);
            $cartIds = $order->getCartIds($group['group_order_id']);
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
                'value'         => $group['total_price'],
                'content_type'  => 'product',
                'content_ids'   => $product_id,
                'num_items'     => $group['total_num'],
                'contents'      => $contents,
            ];
            self::sendFbEvent('InitiateCheckout',$customData,$user,$server,$cookie);
        }

        $type = 'ApplePay';
        $store_order = app()->make(StoreOrderRepository::class)->changePayType($groupOrder, array_search($type, StoreOrderRepository::PAY_TYPE),0,$res);
        return $res;
    }

    /**
     * facebook登陆
     * 下载SDK：https://github.com/facebookarchive/php-graph-sdk
     * @Author blue
     * @Date 2022/4/23 11:53
     */
    function facebook_login(){
        $return_url = $this->request->param('return_url');
        $fb = new Facebook([
            'app_id' => '1253307989276676',
            'app_secret' => '867cc47de997213dcf360c233cbc44c2',
            'default_graph_version' => 'v2.10',
        ]);
        $helper = $fb->getRedirectLoginHelper();
        $permissions = ['email']; // Optional permissions
        $return_url = urlencode($return_url);
        $redirect_uri = 'https://m.leiej.com/api/v2/facelogin'; // 授权地址必须要填写跟这个一样
        $loginUrl = $helper->getLoginUrl($redirect_uri, $permissions);
        $url = htmlspecialchars($loginUrl);
        $cookie = app()->make(Cookie::class);
        $cookie->set('return_url',$return_url);
        if(strpos($url,'&redirect_uri') === false){
            $url = str_replace("redirect_uri","&redirect_uri",$url);
        }
        echo "<script type='text/javascript'>
			window.setTimeout(\"window.location.href='{$url}';\",100 )
		</script>";
    }

    /**
     * facebook登陆回调
     * @Author blue
     * @Date 2022/4/23 11:53
     */
    public function face_login(){
        $code = $this->request->param('code');
        $err_code = $this->request->param('error_code');
        $cookie = app()->make(Cookie::class);
        $return_url = $cookie->get('return_url');
        $return_url = urldecode($return_url);
        if($err_code){
            echo "<script type='text/javascript'>
                window.setTimeout(\"window.location.href='{$return_url}';\",0 )	
            </script>";
            return ;
        }
        $redirect_uri = "https://m.leiej.com/api/v2/facelogin";
        $url = "https://graph.facebook.com/oauth/access_token?client_id=1253307989276676&client_secret=867cc47de997213dcf360c233cbc44c2&redirect_uri={$redirect_uri}&code={$code}";
        $info = $this->http_get($url);
        $accessToken = $info['access_token'];
        $user_url = "https://graph.facebook.com/v20.0/me?access_token={$accessToken}&debug=all&fields=id%2Cname%2Cfirst_name%2Clast_name%2Cpicture%2Cemail&format=json&method=get&origin_graph_explorer=1&pretty=0&suppress_http_code=1&transport=cors";

        $user = $this->http_get($user_url);
        $data = [
            'facebookid' => $user['id'],
            'email'     => isset($user['email']) ? $user['email'] : '',
            'nickname' => $user['name'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'avatar' => $user['picture']['data']['url'],
        ];

        $repository = app()->make(UserRepository::class);
        $user = $repository->fbidByUser($data['facebookid']);
        $param = [
            'nickname'  => $data['nickname'],
            'first_name'  => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'  => $data['email'],
            'pwd'       => null,
            'avatar' => $data['avatar'],
        ];
        if (!$user){
            $user = $repository->gfRegistr($data['facebookid'], $param);
        }else{
            $repository->updateUser($user['uid'],$param);
        }

        if(strpos($return_url,'?') !== false){
            $return_url .= '&flb=' . $data['facebookid'];
        }else{
            $return_url .= '?flb=' . $data['facebookid'];
        }
        echo "<script type='text/javascript'>
			window.setTimeout(\"window.location.href='{$return_url}';\",100 )	
		</script>";
    }

    //Imile授权登录
    public function imileAuth(){
        $param = ["grantType" => "clientCredential"];
        $info = $this->messageInfo($param);
        $url = "https://openapi.imile.com/auth/accessToken/grant";
        $res = $this->http_post($url,$info);
        return app('json')->success(['return'=>$res,'commit'=>$info]);
    }

    // 获取token
    public function getImileToken(){
        $param = ["grantType" => "clientCredential"];
        $info = $this->messageInfo($param);
        $url = "https://openapi.imile.com/auth/accessToken/grant";
        $res = $this->http_post($url,$info);
        return $res['data']['accessToken'];
    }

    //Imile 报文处理
    public function messageInfo($param,$token = ''){
        $customerId = 'C2103937201';
        $secretKey = 'MIICdwIBADANBgkqhkiG9w0BAQEFAASCAmEwggJdAgEAAoGBANEWXS0GCGNPBrxU';
        $time = time();
        $info = [
            'customerId' => $customerId,
            'signMethod' => "MD5",
            'format'   => "json",
            'version' => "1.0.0",
            'timestamp' => $time,
            'timeZone' => "+8"
        ];
        if($token) $info['accessToken'] = $token;
        $str = $secretKey;
        ksort($info);
        reset($info);
        foreach ($info as $k=>$v){
            $str .= $k . $v;
        }

        $param = json_encode($param);
        $param = str_replace("\\","",$param);
        $info['param'] = $param;
        $str .= $param . $secretKey;
        $info['sign'] = strtoupper(md5($str));
        return $info;
    }

    public function createImile(){
        //$groupOrder
//        $orderInfo = StoreOrder::where(['group_order_id'=>$groupOrder->group_order_id])->order('order_id DESC')->find();
//        $mer_id = $orderInfo['mer_id'];
//        if(!$mer_id){
//            $warehouse_id = 0;
//        }else{
//            $warehouse_id = Merchant::where(['mer_id'=>$mer_id])->value('warehouse_id');
//        }
//
//        if($warehouse_id != 0){
//            $warehouseInfo = Warehouse::where(['id'=>$warehouse_id])->find();
//        }else{
//            $warehouseInfo = Warehouse::where(['sort'=>1])->find();
//        }
        //龙华街道 43214321 汇海广场 龙华区 518000 state Chihuahua
        $address = explode(' ','龙华街道 43214321 汇海广场 龙华区 518000 state Chihuahua'); //$groupOrder->user_address


        $senderInfo = [
            'addressType' => 'warehouse', // Y 地点类型（customer-个人，warehouse-仓库，seller-卖家，dropOff-揽收点，CC-清关场地）
            'contactCompany' => 'LEIEJ', // N 地点(公司)简称$warehouseInfo['name']
            'contacts' => 'leiej', // Y 联系人$warehouseInfo['name']
            'phone' => '5555187833', // Y 联系电话 $warehouseInfo['phone']
            'backupPhone' => '5555187833', // N 备用联系电话 $warehouseInfo['mobile']
            'country' => 'MEX', // Y 国家
            'province' => 'mexico1', // N 省 $warehouseInfo['prov']
            'city' => 'mexico city', // Y 城市 $warehouseInfo['city']
            'area' => 'Cuauhtémoc', // N 区 $warehouseInfo['area']
            'address' => 'Av. Arcos de Belén 23, Int. 1606, Colonia Centro, Centro, Cuauhtémoc, 06000 Ciudad de México, CDMX', // Y 详细地址 $warehouseInfo['address']
            'longitude' => '',// N Decimal(10,6) 地址经度:建议至多保留 6 位小数
            'latitude' => '', // N Decimal(10,6) 地址纬度:建议至多保留 6 位小数
            'email' => '', // N 邮箱
            'suburb' => '', // N 社区
            'zipCode' => '27431', // Y 邮编 $warehouseInfo['post_code']
            'street' => '', // N 街道名称
            'externalNo' => '', // N 街道号
            'internalNo' => '', // N 门牌号
        ];

        $consigneeInfo = [
            'addressType' => 'customer', // Y 地点类型 （customer-个人/warehouse-仓库/seller-卖家）
            'contactCompany' => 'LEIEJ', // N 地点(公司)简称
            'contacts' => 'blue', // Y 联系人 $groupOrder->real_name
            'phone' => '5613315256', // Y 联系电话 $groupOrder->user_phone
            'backupPhone' => '', // N 备用联系电话
            'email' => '', // N 收件人邮箱
            'country' => 'MEX', // Y 国家
            'province' => 'Puebla Province', // N 省  $address[5]
            'city' => 'Ciudad City', // Y 城市 $address[6]
            'area' => $address[3], // N 区
            'address' => $address[2], // Y 详细地址
            'longitude' => '', // N Decimal(10,6) 地址经度:建议至多保留 6 位小数
            'latitude' => '', // N Decimal(10,6) 地址纬度:建议至多保留 6 位小数
            'suburb' => '', // N 社区
            'zipCode' => '98440', // Y 邮编  $address[4]
            'street' => $address[0], // N 街道名称
            'externalNo' => '', // N 街道号
            'internalNo' => $address[1], // N 门牌号
            'idNo' => '', // N 身份证 ID
            'idCardFrontImg' => '', // N 身份证正面照片
            'idCardBackImg' => '', // N 身份证反面照片
        ];
        $serviceInfo = [
            'logisticsProductCode' => 'LP51042900203', // Y 物流产品编码，如果订单信息与物流产品编码冲突则会拒收此订单，请联系iMile 负责人获取编码
            'pickupService' => "1",  // N 是否需要提货增值服务（0-否, 1-是，默认 0）
            'expectedPickupDate' => '', // N 期望提货时间(yyyy-MM-dd)
            'deliveryService' => 'Delivery', // N 送货服务，默认 Delivery  Delivery：送货上门  Self：客户自提  Self-dropoff：顾客自送
            'deliveryRequirements' => '派送要求', // N 派送要求
        ];

        //$volume = (float)$groupOrder->total_length * (float)$groupOrder->total_width * (float)$groupOrder->total_height;
        $volume = 4830;
        $packageInfo = [
            'goodsType' => 'Normal',  // Y 货物类别（Normal-无电普货，Sensitive-敏感货(化妆品/液体等)，Battery-带电货，PureBattery-纯电池/充电宝,File-文件，Parcel-包裹）
            'paymentMethod' => 'PPD',  // Y 预计货款支付方式（PPD-预付, Cash-现金, POS-刷卡)
            'collectingMoney' => "0", // Y 代收货款：支持两位小数  代收货款的币种 iMile 后台默认为目的国币种
            'clientDeclaredValue' => "10", // Y 客户上传申报价值  Decimal(10,2)
            'clientDeclaredCurrency' => 'Local', // Y 客户申报价值币种（Local：本地币种, USD：美元，EUR：欧元）
            'productValue' => '10',  // N 货品价值
            'productValueCurrency' => 'Local', // N 货品价值币种（Local：本地币种, USD：美元，EUR：欧元）
            'length' => "23", // N 包裹长度：单位 cm $groupOrder->total_length
            'width' => "14", // N 包裹宽度：单位 cm  $groupOrder->total_width
            'high' => "15", // N 包裹高度：单位 cm $groupOrder->total_height
            'totalVolume' => "$volume", // Y  Decimal(10,2) 包裹总体积：必须是大于 0 的数值；单位：cm³
            'grossWeight' => "5.213", //(float)$groupOrder->total_weight Y Decimal(10,3) 毛重:必须是大于 0 的数值;单位：kg，最多保留3 位小数
        ];
        $skuInfos = [[
            'skuNo' => '1291557bed20', // N 客户 SKU 编码
            'skuName' => 'DOSYU Mini', // Y SKU 名称
            'skuDesc' => 'DOSYU Mini', // N 商品备注
            'skuQty' => "3", // Y SKU 数量
            'skuDeclaredValue' => "5", // Y 单个 SKU 申报金额
            'skuWeight' => '0.5', // N 单个 SKU净重，单位：kg 收件国家为OMN 时必填
            'skuVolume' => '5000',// N 单个 SKU 体积，单位：cm³
            'skuHsCode' => '', // N 海关编码 (TUR 必填)
            'skuUrl' => '', // N SKU 说明 Url
        ]];
        $param = [
            'orderNo' => 'LE2409120000331',       //订单号码
            'orderType' => '100',  //订单类型 100:配送订单  200:退货订单  400:退款订单  800:转寄订单  1100:快递订单 1200:FM 订单
            'originalWaybillNo' => '',  //如果订单类型是转寄订单(forward)，则原运单号码必填
            //寄件人信息
            'senderInfo' => $senderInfo,
            //收件人信息
            'consigneeInfo' => $consigneeInfo,
            //服务信息
            'serviceInfo'  => $serviceInfo,
            //包裹信息
            'packageInfo' => $packageInfo,
            //商品明细列表
            'skuInfos' => $skuInfos,
        ];
        $token = $this->getImileToken();
        sleep(1);
        $info = $this->messageInfo($param,$token);
        $url = "https://openapi.52imile.cn/client/order/v2/createOrder";
        $res = $this->http_post($url,$info);
        return app('json')->success(['return'=>$res,'commit'=>$info]);
    }


    public function  delImile(){
        $param = [
            'orderCode' => 'LE2409120000331',  //订单编号
            'waybillNo' => '45141966609078',  //运单号
        ];
        $token = $this->getImileToken();
        sleep(1);
        $info = $this->messageInfo($param,$token);
        $url = "https://openapi.52imile.cn/client/order/deleteOrder";
        $res = $this->http_post($url,$info);
        if($res['code'] == '200'){
            return true;
        }else{
            return false;
        }
    }

    public function imileInfo(){
        $param = [
            'orderType' => 1,  //1、运单号码  2、客户订单编号
            'language' => 3,
            'orderNo' => ['6061126392303']
//            'orderNo' => [
//                'LE-G2606100004000',
//                'LE-G2606100004001',
//                'LE-G2606100003994',
//                'LE-G2606110004003'
//            ],  //运单号
        ];
        $token = $this->getImileToken();

        $info = $this->messageInfo($param,$token);
        $url = env('IMILE.order_info_url','https://openapi.imile.com/client/track/list');
        $res = $this->http_post($url,$info);
        return app('json')->success($res['data'][0]);
    }

    public function getImileInfo($order_id){
        $postage = app()->make(StoreOrderPostage::class)->where('order_id',$order_id)->find();
        if(!isset($postage['postage_code'])) return [];
        $order_no = $postage['postage_code'];
        $param = [
            'orderType' => 1,  //1、运单号码  2、客户订单编号
            'language' => 3,
            'orderNo' => [$order_no]
        ];
        $token = $this->getImileToken();
        //sleep(1);
        $info = $this->messageInfo($param,$token);
        $url = env('IMILE.order_info_url','https://openapi.imile.com/client/track/list');
        $res = $this->http_post($url,$info);
        if($res['code'] == '200'){
            return $res['data'][0];
        }else{
            return [];
        }
    }

    public function fbauth(){
        $appId = '1041578334183032';         // 替换为你的应用ID
        $appSecret = 'a8f6d573f72ef7aa74445dad2c93d707'; // 替换为你的应用密钥
        $shortLivedToken = 'LEIEJ_'.date("Ymd"); // 用户提供的短期令牌

// Facebook OAuth端点
        $url = "https://graph.facebook.com/v19.0/oauth/access_token";

// 构建请求参数
        $params = [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $appId,
            'client_secret' => $appSecret,
            'fb_exchange_token' => $shortLivedToken
        ];
        $res = $this->http_post($url,$params);
        return app('json')->success(['return'=>$res,'commit'=>$params]);
    }

    //商品推广配置
    public function siteConfig(){
        $lang = in_array(input('lang'), ['english', 'spanish']) ? input('lang') : 'chinese';

        $repository = app()->make(SystemProductExtendRepository::class);
        $list = $repository->lst(['status'=>1],0,10)['list'];
        foreach ($list as $k=>$v){
            if($lang != 'chinese'){
                $list[$k]['title'] = $v["title_$lang"];
                $list[$k]['content'] = $v["content_$lang"];
            }
        }
        return app('json')->success($list);
    }

    public function newOrder($id, StoreGroupOrderRepository $groupOrderRepository){
        $new_id = $this->repeatOrder($id,$groupOrderRepository);
        return app('json')->success(['data'=>$new_id]);
    }
    //重新下单
    public function repeatOrder($group_id, StoreGroupOrderRepository $groupOrderRepository){
        $attrValueRepository = app()->make(ProductAttrValueRepository::class);
        $productRepository = app()->make(ProductRepository::class);
        $product = app()->make(StoreOrderProductRepository::class);
        $order = app()->make(StoreOrderRepository::class);

        $group = $groupOrderRepository->getOne($group_id);
        $group = $group->toArray();
        unset($group['group_order_id']);
        $group['group_order_sn'] = $this->getNewOrderId(2);
        $orderList = $order->getOrderList(['group_order_id'=>$group_id]);
        $newGroup = $groupOrderRepository->create($group);
        $newGroup_id = $newGroup->group_order_id;
        foreach ($orderList as $k=>$v){
            $copyOrder = $v;
            unset($copyOrder['order_id']);
            $id = $v['order_id'];
            Db::transaction(function () use ($id, $copyOrder, $order,$newGroup_id, $product,$attrValueRepository,$productRepository) {
                $productList = $product->getProductOne($id);
                $order_products = [];
                $copyOrder['group_order_id'] = $newGroup_id;
                $copyOrder['order_sn'] = $this->getNewOrderId(1);
                $inorder = $order->create($copyOrder);
                foreach ($productList as $k=>$v){
                    $order_products[$k] = $v;
                    unset($order_products[$k]['order_product_id']);
                    $order_products[$k]['order_id'] = $inorder->order_id;
                    $order_products[$k]['cart_info'] = json_encode($v['cart_info']);
                    //减库存
                    $attrValueRepository->descStock($v['product_id'], $v['product_sku'], $v['product_num']);
                    $productRepository->descStock($v['product_id'], $v['product_num']);
                }
                $product->insertAll($order_products);
            });
        }
        return $newGroup_id;
    }

    public function getNewOrderId($order=1)
    {
        $no = app()->make(StoreOrderNoRepository::class)->getNo($order);
        $No = str_pad($no,7,0,0);
        return 'LE' . date("ymd") . $No;
    }

    public function getFooterAddress(){
        return app('json')->success(['data'=>systemConfig('system_address')]);
    }

    public static function sendPixel($pixel_id,$access_token,$param){
        $url = "https://graph.facebook.com/v18.0/{$pixel_id}/events";
        $data = [
            'data' => [$param],
            'access_token' => $access_token
        ];
        $options = [
            'http' => [
                'header'  => "Content-type: application/json\r\n",
                'method'  => 'POST',
                'content' => json_encode($data),
            ],
        ];
        $ch = curl_init();

        // 基本设置
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // 跟随重定向
        curl_setopt($ch, CURLOPT_TIMEOUT, 30); // 超时时间

        // 处理 SSL 验证
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $options['http']['content']);
        $rawHeaders = explode("\r\n", $options['http']['header']);
        $headers = [];
        foreach ($rawHeaders as $header) {
            if (!empty(trim($header))) {
                $headers[] = $header;
            }
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $result = curl_exec($ch);
        curl_close($ch);
        return json_decode($result, true);
    }

    public function sendcode(){
        $server = $this->request->server();
        $eventData = [
            'event_name' => 'Purchase',
            'event_time' => time(),
            'user_data' => [
                'ctwa_clid' => 'test123',
                'client_ip_address' => $server['HTTP_REMOTE_HOST'],
                'client_user_agent' => $server['HTTP_USER_AGENT'],
            ],
            'custom_data' => [
                'currency' => 'MXN',
                'value' => 311
            ],
        ];

        $res = self::sendPixel(env('PIXEL.PIXEL_ID'),env('PIXEL.TOKEN'),$eventData);
        //$res2 = self::sendPixel(env('PIXEL.PIXEL_ID_T'),env('PIXEL.TOKEN_T'),$eventData);
        return app('json')->success(['data'=>$res,'cc'=>'ss']);
    }

    public function timeSendCode(){
        $redis = new Redis();
        $redis->connect(env('REDIS.REDIS_HOSTNAME'), env('REDIS.PORT'));
        $redis->auth(env('REDIS.REDIS_PASSWORD'));
        $list = $redis->lRange('pay_notice:ids',0,-1);
        $no = 0;
        $send = 0;
        foreach ($list as $v){
            $data = json_decode($redis->get('order:'.$v),true);
            if(!$data){
                $redis->lRem('pay_notice:ids', $v, 1);
                continue;
            }
            if($data['send_time'] > time()){
                $no++;
                continue;
            }
            if(isset($data['template_id']) && $data['template_id']){
                if($data['template_id'] == 'ORDER_PAYMENT_REMINDER_02_OXXO'){
                    $data['template_id'] = 'ORDER_PAYMENT_REMINDER_01_OXXO';
                }
                YunxinSmsService::sendMessage($data['template_id'],$v);
            }else{
                YunxinSmsService::sendMessage('ORDER_PAYMENT_REMINDER_01',$v);
            }
            $redis->del('order:'.$v);
            $redis->lRem('pay_notice:ids', $v, 1);
            $send++;
        }
        $list24 = $redis->lRange('pay_notice24:ids',0,-1);
        foreach ($list24 as $v){
            $data = json_decode($redis->get('order24:'.$v),true);
            if(!$data){
                $redis->lRem('pay_notice24:ids', $v, 1);
                continue;
            }
            if($data['send_time'] > time()){
                $no++;
                continue;
            }
            if(isset($data['template_id']) && $data['template_id']){
                YunxinSmsService::sendMessage($data['template_id'],$v);
            }else{
                YunxinSmsService::sendMessage('ORDER_PAYMENT_REMINDER_01',$v);
            }
            $redis->del('order24:'.$v);
            $redis->lRem('pay_notice24:ids', $v, 1);
            $send++;
        }
        $list5 = $redis->lRange('pay_notice5:ids',0,-1);
        foreach ($list5 as $v){
            $data = json_decode($redis->get('order5:'.$v),true);
            if(!$data){
                $redis->lRem('pay_notice5:ids', $v, 1);
                continue;
            }
            if($data['send_time'] > time()){
                $no++;
                continue;
            }
            if(isset($data['template_id']) && $data['template_id']){
                YunxinSmsService::sendMessage($data['template_id'],$v);
            }else{
                YunxinSmsService::sendMessage('ORDER_PAYMENT_REMINDER_01',$v);
            }
            $redis->del('order5:'.$v);
            $redis->lRem('pay_notice5:ids', $v, 1);
            $send++;
        }
        return app('json')->success(['data'=>"本次发送: $send 条数据，待发送数据有: $no 条",'code'=>200]);
    }

    public function fiveSendCode(){
        $redis = new Redis();
        $redis->connect(env('REDIS.REDIS_HOSTNAME'), env('REDIS.PORT'));
        $redis->auth(env('REDIS.REDIS_PASSWORD'));
        $list = $redis->lRange('pay_notice5m:ids',0,-1);
        $no = 0;
        $send = 0;
        foreach ($list as $v){
            $data = json_decode($redis->get('order5m:'.$v),true);
            if(!$data){
                $redis->lRem('pay_notice5m:ids', $v, 1);
                continue;
            }
            if($data['send_time'] > time()){
                $no++;
                continue;
            }
            if(isset($data['template_id']) && $data['template_id']){
                if($data['template_id'] == 'ORDER_PAYMENT_REMINDER_02_OXXO'){
                    $data['template_id'] = 'ORDER_PAYMENT_REMINDER_01_OXXO';
                }
                YunxinSmsService::sendMessage($data['template_id'],$v);
            }else{
                YunxinSmsService::sendMessage('ORDER_PAYMENT_REMINDER_01_OXXO',$v);
            }
            $redis->del('order5m:'.$v);
            $redis->lRem('pay_notice5m:ids', $v, 1);
            $send++;
        }

        return app('json')->success(['data'=>"本次发送: $send 条数据，待发送数据有: $no 条",'code'=>200]);
    }

    /**
     * 取消订单通知
     * @return mixed
     */
    public function cancelOrderSend(){
        $redis = new Redis();
        $redis->connect(env('REDIS.REDIS_HOSTNAME'), env('REDIS.PORT'));
        $redis->auth(env('REDIS.REDIS_PASSWORD'));
        $no = 0;
        $send = 0;
        $cancel_list = $redis->lRange('cancel_notice:ids',0,-1);
        foreach ($cancel_list as $v){
            $data = json_decode($redis->get('cancel_order:'.$v),true);
            if(!$data){
                $redis->lRem('cancel_order:ids', $v, 1);
                continue;
            }
            if($data['send_time'] > time()){
                $no++;
                continue;
            }
            YunxinSmsService::sendMessage('CANCEL_ORDER',$v);
            $redis->del('cancel_order:'.$v);
            $redis->lRem('cancel_order:ids', $v, 1);
            $send++;
        }
        return app('json')->success(['data'=>"本次发送: $send 条数据，待发送数据有: $no 条",'code'=>200]);
    }

    public function deliveryOrder(){
        $redis = new Redis();
        $redis->connect(env('REDIS.REDIS_HOSTNAME'), env('REDIS.PORT'));
        $redis->auth(env('REDIS.REDIS_PASSWORD'));
        $no = 0;
        $send = 0;
        $list = $redis->lRange('delivery:ids',0,-1);
        $a = '';
        $storeOrderRes = app()->make(StoreOrderRepository::class);
        $all = [];
        foreach ($list as $v){
            $data = json_decode($redis->get('order:delivery:'.$v),true);
            if(!$data){
                $redis->lRem('order:delivery:', $v, 1);
                continue;
            }
            $all[] = $data;
            if($data['send_time'] > time()){
                $no++;
                continue;
            }
            if(isset($data['orderId'])){
                $a = $storeOrderRes->deliveryOrder($data['orderId']);
            }

            $redis->del('order:delivery:'.$v);
            $redis->lRem('delivery:ids', $v, 1);
            $send++;
        }

        $storeOrderRepository = app()->make(StoreOrderRepository::class);
        $paidList = $storeOrderRepository->paidOrderList();

        foreach ($paidList as $k=>$v){
            $a = $storeOrderRes->deliveryOrder($v['order_id']);
            $send++;
            $a = $a . 'ID: ' . $v['order_id'];
        }
        return app('json')->success(['data'=>"本次自动收货: $send 条订单，待收获订单还有: $no 条",'code'=>200,'err'=>$a]);
    }

    public function userVisit()
    {
        //if (!$this->request->isLogin()) return app('json')->success();
        $param = $this->request->params(['page']);
        $server = $this->request->server();
        $queryString = $server['QUERY_STRING'] ?? '';
        parse_str($queryString, $queryParams);
        if (strpos($queryString, 'page=') !== false) {
            $pagePart = substr($queryString, strpos($queryString, 'page=') + 5);
            $pageValue = $pagePart;
            $param['page'] = urldecode($pageValue);
        }

        $page = $param['page'];
        $uid = 0;
        if ($this->request->isLogin()){
            $uid = $this->request->uid();
        }

        if (!$page) return app('json')->fail();
        $userVisitRepository = app()->make(UserVisitRepository::class);

        $device = get_mobile_info($server['HTTP_USER_AGENT']);
        $server = $this->request->server();
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $user_agent = $server['HTTP_USER_AGENT'];
        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $influencerLinkId = 0;
        $pageQuery = parse_url($page, PHP_URL_QUERY);
        if ($pageQuery === false || $pageQuery === null) {
            $pageQuery = ltrim($page, '?');
        }
        parse_str($pageQuery, $pageParams);
        $linkCode = trim((string)($pageParams['influencer'] ?? ''));
        if ($linkCode !== '') {
            $influencerLinkId = (int)Db::name('influencer_link')
                ->where('link_code', $linkCode)
                ->value('influencer_link_id');
        }
        $userVisitRepository->visitAll($uid, $page,'page',$device,$ip,$user_agent,$remote_addr,$influencerLinkId);
        return app('json')->success(['success'=>'success']);
    }

    public function checkMercado(){
        $redis = new Redis();
        $redis->connect(env('REDIS.REDIS_HOSTNAME'), env('REDIS.PORT'));
        $redis->auth(env('REDIS.REDIS_PASSWORD'));
        $no = 0;
        $send = 0;
        $list = $redis->lRange('check_mercado:ids',0,-1);
        foreach ($list as $orderId){
            $data = json_decode($redis->get('check_mercado:'.$orderId),true);
            if(!$data){
                $redis->lRem('check_mercado:ids', $orderId, 1);
                continue;
            }
            if($data['close_time'] < time()){
                $redis->del('check_mercado:'.$orderId);
                $redis->lRem('check_mercado:ids', $orderId, 1);
                continue;
            }
            $send++;
            $order = MercadoService::checkPayment($orderId);
            if($order){
                $status = $order['status'];
                $payment_id = $order['id'];
                if($status != 'approved'){
                    continue;
                }
                $dat = json_encode($order);
                $date = date('Y-m');
                $fi = fopen("PayLog/mercadoPay_$date.txt",'a+');
                fwrite($fi,date("Y-m-d H:i:s").' : '.$dat. "\r\n");
                fclose($fi);
                try{
                    $groupOrder = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_sn' => $orderId]);
                    if($groupOrder->paid > 0){
                        continue;
                    }
                    //没有订单信息查余额充值信息
                    if(empty($groupOrder)){
                        app()->make(UserRechargeRepository::class)->paySuccess($orderId);
                    }else{
                        //处理成功的逻辑，例如：判断支付金额与订单金额，更新订单状态等
                        app()->make(StoreOrderRepository::class)->paySuccess($groupOrder, 0, [],$payment_id);
                        $redis->del('check_mercado:'.$orderId);
                        $redis->lRem('check_mercado:ids', $orderId, 1);
                        $no++;
                        //Purchase
                        // $user['remote_addr']  $user['user_agent']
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
                            self::sendFbEvent('Purchase',$customData,$user,$server,$cookie);
                        }
                    }
                }catch(\Exception $e){
                    return $e->getMessage();
                }
            }
        }
        return app('json')->success(['data'=>"本次验证数据: $send 条数据，确认支付订单有: $no 条",'code'=>200]);
    }

    public function apiTestCode(){
        $order = app()->make(StoreOrderRepository::class);
        $where = [
            'uid' => 163
        ];
        $list = $order->getCancel($where,1,20);
        return app('json')->success(['data'=>$list,'code'=>200]);
        $uid = 45496;
        $server = $this->request->server();
        $cookie = $this->request->cookie();
        $userR = app()->make(UserRepository::class);
        $user = $userR->getByUser($uid);
        $eventData = [];
        if($user['facebook_pixel']){
            $customData = [
                'currency'      => 'MXN',
                'value'         => 169,
                'content_type'  => 'product',
                'content_ids'   => [(string) ''],  // 推荐使用数组
                'contents'      => [
                    [
                        'id'         => (string) 858,
                        'quantity'   => 1,
                        'item_price' => 169,
                        'title'      => 'Mini-ventilador-enfriador-con-humidificador-y-luz-RGB-Portátil--USB-silencioso-y-de-escritorio',
                    ]
                ],
                'num_items'     => 1,
            ];
            $eventData = Common::sendFbEvent('AddToCart', $customData, $user,$server,$cookie);
        }

        return app('json')->success(['data'=>$eventData,'code'=>200]);
    }
    
    public function mergeUser($uid,$email){
        $user = app()->make(UserRepository::class);
        $userList = $user->emailSelectUsers($email);
        $uids = [];
        foreach ($userList as $k=>$v){
            $uids[] = $v['uid'];
        }
        return Db::transaction(function () use ($uids,$uid) {
            $financialRecord = app()->make(FinancialRecord::class);
            $merchantIntention = app()->make(MerchantIntention::class);
            $storeCart = app()->make(StoreCart::class);
            $storeCouponUser = app()->make(StoreCouponUser::class);
            $storeGroupOrder = app()->make(StoreGroupOrder::class);
            $storeOrder = app()->make(StoreOrder::class);
            $storeOrderProduct = app()->make(StoreOrderProduct::class);
            $storeRefundOrder = app()->make(StoreRefundOrder::class);
            $storeService = app()->make(StoreService::class);
            $storeServiceLog = app()->make(StoreServiceLog::class);
            $userAddress = app()->make(UserAddress::class);
            $userHistory = app()->make(UserHistory::class);
            $userInquiry = app()->make(UserInquiry::class);
            //$userMerchant = app()->make(UserMerchant::class);
            $userRecharge = app()->make(UserRecharge::class);
            $userVisit = app()->make(UserVisit::class);
            $where = [];
            $where['uid'] = ['in',$uids];
            $data = ['uid'=>$uid];
            $financialRecord->whereIn('user_id',$uids)->update(['user_id'=>$uid]);
            $merchantIntention->whereIn('uid',$uids)->update($data);
            $storeCart->whereIn('uid',$uids)->update($data);
            $storeCouponUser->whereIn('uid',$uids)->update($data);
            $storeGroupOrder->whereIn('uid',$uids)->update($data);
            $storeOrder->whereIn('uid',$uids)->update($data);
            $storeOrderProduct->whereIn('uid',$uids)->update($data);
            $storeRefundOrder->whereIn('uid',$uids)->update($data);
            $storeService->whereIn('uid',$uids)->update($data);
            $storeServiceLog->whereIn('uid',$uids)->update($data);
            $userAddress->whereIn('uid',$uids)->update($data);
            $addressFist = $userAddress->where('uid',$uid)->where('is_default',1)->find();
            if($addressFist){
                $userAddress->whereNotIn('address_id',$addressFist['address_id'])->where('is_default',1)->update(['is_default'=>0]);
            }
            $userHistory->whereIn('uid',$uids)->update($data);
            $userInquiry->whereIn('u_id',$uids)->update(['u_id'=>$uid]);
            //$userMerchant->whereIn('uid',$uids)->update($data);
            $userRecharge->whereIn('uid',$uids)->update($data);
            $userVisit->whereIn('uid',$uids)->update($data);
        });
    }

    public function insertarea(){
        /*
        $code = input('code');
        $url = public_path()."address/";
        if($code == "mexico"){
            $url .= $code;
        }else{
            $url .= "mexico/".$code;
        }
        if(!file_exists($url.".json")) return app('json')->fail(lang('parameter_error'));
        $file = file_get_contents($url.".json");
        $array = json_decode($file,true);
        $data = $array['data'];
        if($code == "mexico"){
            $data = $data['result'][0]['children'];
        }else{
            $data = $data['children'];
        }
        $par_id = $code == "mexico" ? 0 : $code;
        $path = $code == "mexico" ? "/" : "/".$code."/";
        $insert = [];
        foreach($data as $k=>$v){
            $insert[] = [
                'id'        => $v['id'],
                'parent_id' => (int)$par_id,
                'type'      => strtolower($v['type']),
                'level'     => (int)$v['level'] - 1,
                'name'      => $v['name'],
                'path'      => $path
            ];
        }
        $area = app()->make(MexicoAreaRepository::class);
        $area->insertAll($insert);
        return app('json')->success($insert);
        */
    }

    public function clearTourist(){
        $code = input('code');
        $url = public_path()."address/";
        if($code == "mexico"){
            $url .= $code;
        }else{
            $url .= "mexico/".$code;
        }
        if(!file_exists($url.".json")) return app('json')->fail(lang('parameter_error'));
        $file = file_get_contents($url.".json");
        $array = json_decode($file,true);
        $data = $array['data'];
        if($code == "mexico"){
            $data = $data['result'][0]['children'];
        }else{
            $data = $data['children'];
        }
        $par_id = $code == "mexico" ? 0 : $code;
        $path = $code == "mexico" ? "/" : "/".$code."/";
        $insert = [];
        foreach($data as $k=>$v){
            $insert[] = [
                'id'        => $v['id'],
                'parent_id' => (int)$par_id,
                'type'      => strtolower($v['type']),
                'level'     => (int)$v['level'] - 1,
                'name'      => $v['name'],
                'path'      => $path
            ];
        }
        $area = app()->make(MexicoAreaRepository::class);
        $area->insertAll($insert);
        return app('json')->success('false');
    }

    public static function sendFbEvent($eventName, $customData, $user,$server,$cookie = []) {
        $param = [];
        parse_str($user['facebook_pixel'],$param);
        // 1. 哈希用户数据
        $hashed_email = hash('sha256', strtolower(trim($user['email'])));
        $hashed_phone = hash('sha256', preg_replace('/[^0-9+]/', '', ($user['area_code'] ?? '') . ($user['phone'] ?? '')));
        $hashed_external_id = hash('sha256', (string) $user['uid']);

        // 2. 广告标识
        $fbp = $cookie['_fbp'] ?? null;
        $fbc = $param['fbclid'] ?? null;

        // 3. UTM 参数
        $utm_params = [
            'utm_source'   => $param['utm_source']   ?? null,
            'utm_medium'   => $param['utm_medium']   ?? null,
            'utm_campaign' => $param['utm_campaign'] ?? null,
            'utm_id'       => $param['utm_id']       ?? null,
            'utm_content'  => $param['utm_content']  ?? null,
            'utm_term'     => $param['utm_term']     ?? null,
        ];

        // 4. 构建完整事件
        $eventData = [
            'event_name' => $eventName,
            'event_time' => time(),
            'user_data' => [
                'em' => $hashed_email,
                'ph' => $hashed_phone,
                'external_id' => $hashed_external_id,
                'fbp' => $fbp,
                'fbc' => $fbc,
                'client_ip_address' => $server['HTTP_X_FORWARDED_FOR'] ?? null,
                'client_user_agent' => $server['HTTP_USER_AGENT'] ?? null,
            ],
            'custom_data' => $customData + $utm_params,
            'event_source_url' => 'https://' . ($server['HTTP_HOST'] ?? '') . ($server['REQUEST_URI'] ?? ''),
            'action_source' => 'website',
        ];

        return Common::sendPixel(env('PIXEL.PIXEL_ID'), env('PIXEL.TOKEN'), $eventData);
    }

    public function whatsappSend(){
        $post = $this->request->post();
        $tempId = $post['tempId'];
        $access_token = $post['token'];
        $tempName = $post['tempName'];
        $to = $post['to'];
        $lang = $post['lang'] ? $post['lang'] : 'en_US';
        $params = $post['params'] ?? []; // 假设你通过 params 数组传递变量值，例如 ['张三', '2025-01-15', '未完成']

        $url = "https://graph.facebook.com/v25.0/$tempId/messages";

        $data = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $tempName,
                'language' => ['code' => $lang]
            ]
        ];

        // ========== 新增：处理模板变量 ==========
        if (!empty($params)) {
            $components = [];

            // 构建 body 参数（按顺序对应 {{1}}, {{2}}, {{3}}）
            $bodyParams = [];
            foreach ($params as $value) {
                $bodyParams[] = ['type' => 'text', 'text' => $value];
            }

            $components[] = [
                'type' => 'body',
                'parameters' => $bodyParams
            ];

            $data['template']['components'] = $components;
        }
        // =======================================

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            $responseData = ['success' => false, 'error' => 'cURL error: ' . $curl_error];
            return app('json')->success(['data'=>$responseData,'code'=>201]);
        }

        if ($http_code == 200 || $http_code == 201) {
            $response = json_decode($response, true);
            $responseData = ['data'=>$response,'code'=>200];
        } else {
            $responseData = ['data'=>$response,'code'=>201];
        }

        return app('json')->success($responseData);
    }

    /**
     * 用户操作记录
     * @return mixed
     */
    public function recordVisit()
    {
        $params = $this->request->params(['logs']);
        $param = $params['logs'] ? $params['logs'] : [];
        $dat = json_encode($param);
        $fi = fopen("PayLog/recordParam.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$dat. "\r\n");
        fclose($fi);
        $server = $this->request->server();
        $userVisitRepository = app()->make(UserVisitRepository::class);
        $device = get_mobile_info($server['HTTP_USER_AGENT']);
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $user_agent = $server['HTTP_USER_AGENT'];
        $remote_addr = $server['HTTP_CF_CONNECTING_IP'];
        $session_id = Session::getId();
        $insertData = [];
        foreach ($param as $k=>$v){
            $insertData[] = [
                'uid'           => $v['uid'],
                'type'          => $v['type'],
                'type_id'       => $v['type_id'],
                'device'        => $device,
                'create_time'   => $v['create_time'],
                'ip'            => $ip,
                'user_agent'    => $user_agent,
                'remote_addr'   => $remote_addr,
                'session_id'    => $session_id,
                'event_name'    => $v['event_name'],
                'content'       => $v['page_url'],
                'page_url'      => $v['page_url'],
                'stay_duration' => $v['stay_duration'],
                'target_name'   => $v['target_name'],
                'request_method'=> $v['request_method'],
                'request_params'=> $v['request_params']
            ];
        }

        $res = $userVisitRepository->insertAll($insertData);
        $success = $res ? 'success' : 'false';
        $fi = fopen("PayLog/recordLog.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$success.', 写入数据量：'.count($insertData). "\r\n");
        fclose($fi);
        return app('json')->success(['success'=>'success']);
    }

    public function findOrder(){
        $param = $this->request->params(['keyword']);
        [$page, $limit] = $this->getPage();
        $keyword = $param['keyword'];
        $order = app()->make(StoreOrderRepository::class);
        $list = $order->findOrderList($keyword,$page, $limit);
        return app('json')->success(['data'=>$list,'code'=>200]);
    }

    public function whatsapp(){
        return app('json')->success(['data'=>systemConfig('whatsapp_phone'),'code'=>200]);
    }

    public static function sendContentUp($eventName, $customData, $user,$server,$cookie = []) {
        $param = [];
        parse_str($user['facebook_pixel'],$param);
        // 1. 哈希用户数据
        $hashed_email = hash('sha256', strtolower(trim($user['email'])));
        $hashed_phone = hash('sha256', preg_replace('/[^0-9+]/', '', ($user['area_code'] ?? '') . ($user['phone'] ?? '')));
        $hashed_external_id = hash('sha256', (string) $user['uid']);

        // 2. 广告标识
        $fbp = $cookie['_fbp'] ?? null;
        $fbc = $param['fbclid'] ?? null;

        // 3. UTM 参数
        $utm_params = [
            'utm_source'   => $param['utm_source']   ?? null,
            'utm_medium'   => $param['utm_medium']   ?? null,
            'utm_campaign' => $param['utm_campaign'] ?? null,
            'utm_id'       => $param['utm_id']       ?? null,
            'utm_content'  => $param['utm_content']  ?? null,
            'utm_term'     => $param['utm_term']     ?? null,
        ];

        // 4. 构建完整事件
        $eventData = [
            'event_name' => $eventName,
            'event_time' => time(),
            'user_data' => [
                'em' => $hashed_email,
                'ph' => $hashed_phone,
                'external_id' => $hashed_external_id,
                'fbp' => $fbp,
                'fbc' => $fbc,
                'client_ip_address' => $server['HTTP_X_FORWARDED_FOR'] ?? null,
                'client_user_agent' => $server['HTTP_USER_AGENT'] ?? null,
            ],
            'custom_data' => $customData + $utm_params,
            'event_source_url' => 'https://' . ($server['HTTP_HOST'] ?? '') . ($server['REQUEST_URI'] ?? ''),
            'action_source' => 'website',
        ];

        return Common::sendPixel(env('PIXEL.PIXEL_ID'), env('PIXEL.TOKEN'), $eventData);
    }


    public function fqHttpPost($url,$data){
        $data = http_build_query($data,null,'&',PHP_QUERY_RFC3986);
        $data = str_replace('%28','(',$data);
        $data = str_replace('%29',')',$data);
        $curl = curl_init();
        $a = '';
        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $data,

        ));
        $result = curl_exec($curl);
        if (curl_errno($curl)) {
            $a = curl_error($curl);//捕抓异常
        }
        curl_close($curl);
        return json_decode($result, true);

        $server = $this->request->server();
        //$data = http_build_query($data);
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl, CURLOPT_USERAGENT, $server['HTTP_USER_AGENT']);
        curl_setopt($curl, CURLOPT_REFERER, $server['HTTP_HOST']);
        curl_setopt($curl, CURLOPT_POST, 1);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
        curl_setopt($curl, CURLOPT_TIMEOUT, 300);
        curl_setopt($curl, CURLOPT_HEADER, 0);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        $result = curl_exec($curl);
        curl_close($curl);
        return json_decode($result, true);
    }

    public static function fqSendContentUp($eventName, $customData, $user,$server,$cookie = []) {
        $param = [];
        parse_str($user['facebook_pixel'],$param);
        // 1. 哈希用户数据
        $fbp = $cookie['_fbp'] ?? null;
        $fbc = $param['fbclid'] ?? null;

        // 2. 广告标识
        $hashed_email = hash('sha256', strtolower(trim($user['email'])));
        $hashed_phone = hash('sha256', preg_replace('/[^0-9+]/', '', ($user['area_code'] ?? '') . ($user['phone'] ?? '')));
        $hashed_external_id = hash('sha256', (string) $user['uid']);


        // 3. UTM 参数
        $utm_params = [
            'utm_source'   => $param['utm_source']   ?? null,
            'utm_medium'   => $param['utm_medium']   ?? null,
            'utm_campaign' => $param['utm_campaign'] ?? null,
            'utm_id'       => $param['utm_id']       ?? null,
            'utm_content'  => $param['utm_content']  ?? null,
            'utm_term'     => $param['utm_term']     ?? null,
        ];

        // 4. 构建完整事件
        $eventData = [
            'event_name' => $eventName,
            'event_time' => time(),
            'user_data' => [
                'em' => $hashed_email,
                'ph' => $hashed_phone,
                'external_id' => $hashed_external_id,
                'fbp' => $fbp,
                'fbc' => $fbc,
                'client_ip_address' => $server['HTTP_X_FORWARDED_FOR'] ?? null,
                'client_user_agent' => $server['HTTP_USER_AGENT'] ?? null,
            ],
            'custom_data' => $customData + $utm_params,
            'event_source_url' => 'https://' . ($server['HTTP_HOST'] ?? '') . ($server['REQUEST_URI'] ?? ''),
            'action_source' => 'website',
        ];

        return Common::sendPixel(env('PIXEL.PIXEL_ID'), env('PIXEL.TOKEN'), $eventData);
    }

    public function fqSpeCreate(){
        $stripeSecretKey = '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';
        $stripe = new StripeClient($stripeSecretKey);
        header('Content-Type: application/json');
        $orderId = $this->request->get('result');
        $storeGroupOrder = app()->make(StoreGroupOrderRepository::class);
        $group = $storeGroupOrder->getOne($orderId);
        $groupOrder = $storeGroupOrder->detail($group->uid, (int)$orderId, false, 0);
        if (!$groupOrder) return app('json')->fail(lang('The_order_does_not_exist_or_has_been_paid'));
        $groupOrderUpd = app()->make(StoreGroupOrderRepository::class)->getWhere(['group_order_sn' => $group->group_order_sn]);

        $type = 'Visa';
        if (!in_array($type, StoreOrderRepository::PAY_TYPE))
            return app('json')->fail(lang('Please_select_the_correct_method_of_payment'));

        try {
            $paymentIntent = $stripe->paymentIntents->create([
                'amount' => (float)$group->pay_price * 100,
                'currency' => 'mxn',
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
            ]);

            $output = [
                'clientSecret' => $paymentIntent->client_secret,
            ];
            $groupOrderUpd->client_secret = $paymentIntent->client_secret;
            $groupOrderUpd->save();
            $store_order = app()->make(StoreOrderRepository::class)->changePayType($groupOrder, array_search($type, StoreOrderRepository::PAY_TYPE),0);

            $msg = $output;
        } catch (\Error $e) {
            http_response_code(500);
            $msg = ['error' => $e->getMessage()];
        }
        return app('json')->jsresponse($msg);
    }
}
