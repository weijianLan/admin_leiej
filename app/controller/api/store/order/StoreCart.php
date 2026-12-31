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

namespace app\controller\api\store\order;

use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\product\ProductAssistRepository;
use app\common\repositories\store\product\ProductAssistSetRepository;
use app\common\repositories\store\product\ProductAttrValueRepository;
use app\common\repositories\store\product\ProductGroupRepository;
use app\common\repositories\store\product\ProductPresellRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\store\StoreSeckillActiveRepository;
use app\common\repositories\user\UserRepository;
use app\controller\api\Common;
use MongoDB\BSON\MaxKey;
use think\App;
use crmeb\basic\BaseController;
use app\validate\api\StoreCartValidate as validate;
use app\common\repositories\store\order\StoreCartRepository as repository;
use think\exception\ValidateException;
use think\facade\Cache;

class StoreCart extends BaseController
{
    /**
     * @var repository
     */
    protected $repository;

    /**
     * StoreBrand constructor.
     * @param App $app
     * @param repository $repository
     */
    public function __construct(App $app, repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }


    /**
     * @Author:Qinii
     * @Date: 2020/5/28
     * @return mixed
     */
    public function lst()
    {
        [$page, $limit] = $this->getPage();
        return app('json')->success($this->repository->getList($this->request->uid()));
    }

    /**
     * @param validate $validate
     * @return mixed
     * @author Qinii
     */
    public function create(validate $validate)
    {
        $data = $this->checkParams($validate);
        $server = $this->request->server();
        $data['ip'] = $server['HTTP_X_FORWARDED_FOR'];
        $uid = $this->request->uid();
        if($data['influencer']){
            Cache::store('file')->set("influencer_ID_$uid", $data['influencer'], 1296000);
        }elseif(Cache::store('file')->has("influencer_ID_$uid")){
            $data['influencer'] = Cache::store('file')->get("influencer_ID_$uid");
        }
        if(!in_array($data['product_type'],[0,1,2,3,4])) return app('json')->fail(lang('Product_type_error'));
        switch ($data['product_type'])
        {
            case 0:  //普通商品
                $result = app()->make(ProductRepository::class)->cartCheck($data,$this->request->userInfo());

                [$source, $sourceId, $pid] = explode(':', $this->request->param('source', '0'), 3) + ['', '', ''];
                $data['source'] = (in_array($source, [0, 1]) && $pid == $data['product_id']) ? $source : 0;
                if ($data['source'] > 0) $data['source_id'] = intval($sourceId);

                break;
            case 1:  //秒杀商品
                $result = app()->make(ProductRepository::class)->cartSeckillCheck($data,$this->request->userInfo());
                break;
            case 2:  //预售商品
                $result = app()->make(ProductPresellRepository::class)->cartCheck($data,$this->request->userInfo());
                $data['source'] = $data['product_type'];
                $data['source_id'] = $data['product_id'];
                $data['product_id'] = $result['product']['product_id'];
                break;
            case 3: //助力商品
                $result = app()->make(ProductAssistSetRepository::class)->cartCheck($data,$this->request->userInfo());
                $data['source'] = $data['product_type'];
                $data['source_id'] = $data['product_id'];
                $data['product_id'] = $result['product']['product_id'];
                break;
            case 4: //拼团商品
                $result = app()->make(ProductGroupRepository::class)->cartCheck($data,$this->request->userInfo());
                $data['source'] = $data['product_type'];
                $data['source_id'] = $data['group_buying_id'];
                $data['product_id'] = $result['product']['product_id'];
                break;
        }
        unset($data['group_buying_id']);
        if ($result['cart']) {
            $cart = $result['cart'];
            if($data['order_class'] != $cart['order_class']) return app('json')->fail(lang('Different_purchase_types_cannot_be_added_to_the_cart'));
            //更新购物车
            $cart_id = $cart['cart_id'];
            $cart_num = ['cart_num' => ($cart['cart_num'] + $data['cart_num'])];
            $this->repository->update($cart_id,$cart_num);
            $data['uid'] = $this->request->uid();
        } else {
            //添加购物车
            $data['uid'] = $this->request->uid();
            $data['mer_id'] = $result['product']['mer_id'];
            $data['create_time'] = date("Y-m-d H:i:s");
            $cart = $this->repository->create($data);
        }

        $server = $this->request->server();
        $cookie = $this->request->cookie();
        $uid = $data['uid'];
        $userR = app()->make(UserRepository::class);
        $user = $userR->getByUser($uid);
        if($user['facebook_pixel']){
            $customData = [
                'currency'      => 'MXN',
                'value'         => $result['product']['price'],
                'content_type'  => 'product',
                'content_ids'   => [(string) $result['product']['product_id']],  // 推荐使用数组
                'contents'      => [
                    [
                        'id'         => (string) $result['product']['product_id'],
                        'quantity'   => 1,
                        'item_price' => $result['product']['price'],
                        'title'      => $result['product']['store_name_spanish'],
                    ]
                ],
                'num_items'     => 1,
            ];
            $res = Common::sendFbEvent('AddToCart', $customData, $user,$server,$cookie);
            $text = json_encode($res);
            $fi = fopen("PayLog/pixel_cart_log.txt",'a+');
            fwrite($fi,date("Y-m-d H:i:s").' : '.'UID:'.$uid.' : '.$text. "\r\n");
            fclose($fi);
        }

        return app('json')->success(['cart_id' => $cart['cart_id']]);
    }


    /**
     * @param $id
     * @return mixed
     * @throws \think\db\exception\DbException
     * @author Qinii
     */
    public function change($id)
    {
        $where = $this->request->params(['cart_num']);
        $order_class = $this->request->params(['order_class']);
        $product_attr_unique = $this->request->param('product_attr_unique');
        if (intval($where['cart_num']) < 0)
            return app('json')->fail(lang('The_quantity_must_be_greater_than_0'));
        if (!$cart = $this->repository->getOne($id, $this->request->uid()))
            return app('json')->fail(lang('Shopping_cart_information_does_not_exist'));
        if ($cart->product->once_count) {
            $cart_num = app()->make(ProductRepository::class)->productOnceCountCart($cart['product_id'], $this->request->uid());
            if (($cart_num - $cart['cart_num'] + $where['cart_num']) > $cart->product->once_count)
                return app('json')->fail(lang('Single_purchase_limit').' ' . $cart->product->once_count . ' '.lang('piece'));
        }
        if (!$res = app()->make(ProductAttrValueRepository::class)->getOptionByUnique($product_attr_unique ?? $cart['product_attr_unique']))
            return app('json')->fail('SKU'.lang('inexistence'));
        if ($res['stock'] < $where['cart_num'] && $order_class['order_class'] == 1)
            return app('json')->fail(lang('understock'));
        if($product_attr_unique){
            $where['product_attr_unique'] = $product_attr_unique;
        }
        $this->repository->update($id, $where);
        return app('json')->success(lang('modify_successfully'));
    }

    public function changeSku()
    {
        $cartId = (int)$this->request->param('cart_id');
        $unique = trim((string)$this->request->param('product_attr_unique', ''));
        if (!$cartId || $unique === '') return app('json')->fail(lang('parameter_error'));

        $cart = $this->repository->getOne($cartId, $this->request->uid());
        if (!$cart) return app('json')->fail(lang('Shopping_cart_information_does_not_exist'));

        $sku = app()->make(ProductAttrValueRepository::class)->getOptionByUnique($unique);
        if (!$sku || (int)$sku['product_id'] !== (int)$cart['product_id'])
            return app('json')->fail('SKU' . lang('inexistence'));

        $cartNum = (int)$cart['cart_num'];
        $minimumQuantity = max(1, (int)$sku['moq']);
        if ((int)$sku['stock'] < $cartNum)
            return app('json')->fail(lang('understock'));

        $this->repository->update($cartId, ['product_attr_unique' => $unique]);
        $updatedCart = $this->repository->getOne($cartId, $this->request->uid());
        if (!$updatedCart || $updatedCart['product_attr_unique'] !== $unique)
            return app('json')->fail(lang('modify_failed'));

        $price = (int)$cart['order_class'] === 1 ? $sku['price'] : $sku['i_price'];
        return app('json')->status('success', lang('modify_successfully'), [
            'cart_id' => $cartId,
            'product_attr_unique' => $unique,
            'cart_num' => $cartNum,
            'price' => get_exchange($price),
            'ot_price' => get_exchange($sku['ot_price']),
            'line_price' => get_exchange($price * $cartNum),
            'stock' => (int)$sku['stock'],
            'moq' => $minimumQuantity
        ]);
    }


    /**
     * @return mixed
     * @author Qinii
     */
    public function batchDelete()
    {
        $ids = $this->request->param('cart_id');
        if(!count($ids))return app('json')->fail(lang('parameter_error'));
        $this->repository->batchDelete($ids,$this->request->uid());
        return app('json')->success(lang('successfully_delete'));
    }


    /**
     * @return mixed
     * @author Qinii
     */
    public function cartCount()
    {
        return app('json')->success($this->repository->getCartCount($this->request->uid()));
    }

    /**
     * @param $data
     * @return mixed
     * @author Qinii
     * @day 2020-06-11
     */
    public function check($data)
    {
        $product = app()->make(ProductRepository::class)->get($data['product_id']);
        if(!$product)
           throw new ValidateException(lang('Goods_don_t_exist'));
        if( $data['cart_num'] < 0 )
            throw new ValidateException(lang('The_quantity_must_be_greater_than_0'));
        if(!$res= app()->make(ProductAttrValueRepository::class)->getOptionByUnique($data['product_attr_unique']))
            throw new ValidateException('SKU'.lang('inexistence'));
        if($res['product_id'] != $data['product_id'])
            throw new ValidateException(lang('inconsistency_of_data'));
        if($res['stock'] < $data['cart_num'])
            throw new ValidateException(lang('understock'));
        $data['is_new'] = 1;
        $data['uid'] = $this->request->uid();
        $data['mer_id'] = $product['mer_id'];
        return $data;
    }


    /**
     * @param validate $validate
     * @return mixed
     * @author Qinii
     * @day 2020-06-11
     */
    public function again(validate $validate)
    {
        $param = $this->request->param('data',[]);
        foreach ($param as $data){
            $validate->check($data);
            $item[] = $this->check($data);
        }

        foreach ($item as $it){
            $it__id = $this->repository->create($it);
            $ids[] = $it__id['cart_id'];
        }
        return app('json')->success(['cart_id' => $ids]);
    }

    public function v1Create(validate $validate)
    {
        $data = $this->checkParams($validate);
        $server = $this->request->server();
        $data['ip'] = $server['HTTP_X_FORWARDED_FOR'];
        if(!in_array($data['product_type'],[0,1,2,3,4])) return app('json')->fail(lang('Product_type_error'));
        switch ($data['product_type'])
        {
            case 0:  //普通商品
                $result = app()->make(ProductRepository::class)->cartCheck($data,$this->request->userInfo());

                [$source, $sourceId, $pid] = explode(':', $this->request->param('source', '0'), 3) + ['', '', ''];
                $data['source'] = (in_array($source, [0, 1]) && $pid == $data['product_id']) ? $source : 0;
                if ($data['source'] > 0) $data['source_id'] = intval($sourceId);

                break;
            case 1:  //秒杀商品
                $result = app()->make(ProductRepository::class)->cartSeckillCheck($data,$this->request->userInfo());
                break;
            case 2:  //预售商品
                $result = app()->make(ProductPresellRepository::class)->cartCheck($data,$this->request->userInfo());
                $data['source'] = $data['product_type'];
                $data['source_id'] = $data['product_id'];
                $data['product_id'] = $result['product']['product_id'];
                break;
            case 3: //助力商品
                $result = app()->make(ProductAssistSetRepository::class)->cartCheck($data,$this->request->userInfo());
                $data['source'] = $data['product_type'];
                $data['source_id'] = $data['product_id'];
                $data['product_id'] = $result['product']['product_id'];
                break;
            case 4: //拼团商品
                $result = app()->make(ProductGroupRepository::class)->cartCheck($data,$this->request->userInfo());
                $data['source'] = $data['product_type'];
                $data['source_id'] = $data['group_buying_id'];
                $data['product_id'] = $result['product']['product_id'];
                break;
        }
        unset($data['group_buying_id']);
        if ($result['cart']) {
            $cart = $result['cart'];
            if($data['order_class'] != $cart['order_class']) return app('json')->fail(lang('Different_purchase_types_cannot_be_added_to_the_cart'));
            //更新购物车
            $cart_id = $cart['cart_id'];
            $cart_num = ['cart_num' => ($cart['cart_num'] + $data['cart_num'])];
            $this->repository->update($cart_id,$cart_num);
            $data['uid'] = $this->request->uid();
        } else {
            //添加购物车
            $data['uid'] = $this->request->uid();
            $data['mer_id'] = $result['product']['mer_id'];
            $data['create_time'] = date("Y-m-d H:i:s");
            $cart = $this->repository->create($data);
        }

        $server = $this->request->server();
        $cookie = $this->request->cookie();
        $uid = $data['uid'];
        $userR = app()->make(UserRepository::class);
        $user = $userR->getByUser($uid);
        if($user['facebook_pixel']){
            $customData = [
                'currency'      => 'MXN',
                'value'         => $result['product']['price'],
                'content_type'  => 'product',
                'content_ids'   => [(string) $result['product']['product_id']],  // 推荐使用数组
                'contents'      => [
                    [
                        'id'         => (string) $result['product']['product_id'],
                        'quantity'   => 1,
                        'item_price' => $result['product']['price'],
                        'title'      => $result['product']['store_name_spanish'],
                    ]
                ],
                'num_items'     => 1,
            ];
            $res = Common::sendFbEvent('AddToCart', $customData, $user,$server,$cookie);
            $text = json_encode($res);
            $fi = fopen("PayLog/pixel_cart_log.txt",'a+');
            fwrite($fi,date("Y-m-d H:i:s").' : '.'UID:'.$uid.' : '.$text. "\r\n");
            fclose($fi);
        }

        return app('json')->success(['cart_id' => $cart['cart_id']]);
    }

    /**
     * @param validate $validate
     * @return array
     * @author Qinii
     * @day 2020-06-11
     */
    public function checkParams(validate $validate)
    {
        $data = $this->request->params(['product_id','product_attr_unique','cart_num','is_new','order_class','influencer',['product_type',0],['group_buying_id',0],['spread_id',0]]);
        $validate->check($data);
        if ($data['spread_id']) {
            if ($data['spread_id'] !== $this->request->userInfo()->uid){
                $user = app()->make(UserRepository::class)->get($data['spread_id']);
                if (!$user) $data['spread_id'] = 0;
            } else {
                $data['spread_id'] = 0;
            }
        }
        return $data;
    }
}
