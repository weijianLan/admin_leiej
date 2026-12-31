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
namespace app\controller\api\store\product;

use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\store\StoreCategoryRepository;
use app\common\repositories\system\groupData\GroupDataRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use app\common\repositories\user\UserHistoryRepository;
use app\common\repositories\user\UserRepository;
use app\common\repositories\user\UserVisitRepository;
use app\controller\admin\store\StoreProductReply;
use app\controller\api\Common;
use crmeb\services\CopyCommand;
use think\App;
use crmeb\basic\BaseController;
use app\common\repositories\store\product\SpuRepository;
use think\facade\Cache;

class StoreSpu extends BaseController
{
    protected $userInfo;
    protected $repository;

    public function __construct(App $app, SpuRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
        $this->userInfo = $this->request->isLogin() ? $this->request->userInfo() : null;
    }

    /**
     * TODO 商品搜索列表
     * @return mixed
     * @author Qinii
     * @day 12/24/20
     */
    public function lst()
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params([
            'keyword', 'cate_id', 'cate_pid', 'order', 'price_on', 'price_off', 'brand_id', 'pid','mer_cate_id','product_type','action', 'common'
        ]);
        $where['is_gift_bag'] = 0;
        $where['product_type'] = 0;
        //$where['order'] = $where['order'] ? $where['order'] : 'star';
        $where['order'] = $where['order'] ? $where['order'] : 'rank';
        $data = $this->repository->getApiSearch($where, $page, $limit, $this->userInfo);
        if ($this->request->isLogin()) {
            $user = app()->make(UserRepository::class)->get($this->request->uid());
            $cate_id = isset($where['cate_pid']) ? $where['cate_pid'] : 0;
            if($user['facebook_pixel'] && $cate_id){
                $cate = app()->make(StoreCategoryRepository::class);
                $cateInfo = $cate->getOne($cate_id);
                $server = $this->request->server();
                $cookie = $this->request->cookie();
                $customData = [
                    'content_type'  => 'product_group',
                    'content_name'      => $cateInfo['cate_name_spanish'],
                ];
                $res = Common::sendFbEvent('PageView',$customData,$user,$server,$cookie);
                $text = json_encode($res);
                $fi = fopen("PayLog/pixel_view_log.txt",'a+');
                fwrite($fi,date("Y-m-d H:i:s").' : '.'UID:'.$this->request->uid().' : '.$text. "\r\n");
                fclose($fi);
            }
        }
        return app('json')->success($data);
    }

    /**
     * TODO 商户的商品搜索列表
     * @param $id
     * @return mixed
     * @author Qinii
     * @day 12/24/20
     */
    public function merProductLst($id)
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params([
            'keyword', 'cate_id','order', 'price_on', 'price_off', 'brand_id', 'pid','mer_cate_id',['product_type',0],'action','common'
        ]);
        if ($where['action']) unset($where['product_type']);
        $where['mer_id'] = $id;
        $where['is_gift_bag'] = 0;
        $where['order'] = $where['order'] ? $where['order'] : 'sort';
        $data = $this->repository->getApiSearch($where, $page, $limit, $this->userInfo);
        return app('json')->success($data);
    }

    /**
     * TODO 推荐列表
     * @return mixed
     * @author Qinii
     * @day 12/24/20
     */
    public function recommend()
    {
        /*
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['common']);
        $where['is_gift_bag'] = 0;
        //1:星级
        //2:用户收藏
        //3:创建时间
        switch (systemConfig('recommend_type')) {
            case '1':
                $where['order'] = 'star';
                break;
            case '2':
                $where['order'] = 'sales';
                if (!is_null( $this->userInfo)) {
                    $cateId= app()->make(UserHistoryRepository::class)->getRecommend($this->userInfo->uid);
                    if($cateId && count($cateId) > 5)
                        $where['cate_id'] = $cateId;
                }
                break;
            case '3':
                $where['order'] = 'create_time';
                break;
            default:
                $where['order'] = 'star';
                break;
        }
        $where['product_type'] = 0;
        $data = $this->repository->getApiSearch($where, $page, $limit, $this->userInfo);
        */

        $lang = get_multi_lang();
        $cache = Cache::store('file');
        if($cache->has('recommend_'.$lang)){
            return app('json')->success($cache->get('recommend_'.$lang));
        }
        [$page, $limit] = $this->getPage();
        $data = systemGroupData('pc_home_rec', 1, 20);
        //$count = app()->make(GroupDataRepository::class)->getGroupDataCount('pc_home_rec', 0);
        $storeSpu = app()->make(SpuRepository::class);
        $where = ['is_gift_bag' => 0, 'product_type' => 0, 'common' => 1];
        $list = [];
        $count = 0;
        foreach ($data as $k => $item) {
            $where['cate_pid'] = $item['cid'];
            $where['order'] = 'rank';
            $info = $storeSpu->getApiSearch($where, ($page -1), 5, null);
            $count += (int)$info['count'];
            $newlist = $info['list']->toArray();
//            $arr = [];
//            if (strcmp($lang,'chinese') != 0){
//                $title = $item["title_es"];
//            }else{
//                $title = $item["title"];
//            }
//            $arr[] = [
//                'product_type' => 3,
//                'activity_id' => $newlist[0]['activity_id'],
//                'image' => $item['left_image'],
//                'cate_id' => $item['cid'],
//                'group_data_id' => $item['group_data_id'],
//                'title' => $title,
//            ];
//            $newlist = array_merge($newlist,$arr);
            $list = array_merge($list,$newlist);
        }
        $reply = app()->make(StoreProductReply::class)->getRecommend();
        $res = compact('count','list','reply');

        $cache->set('recommend_'.$lang,$res,1800);
        return app('json')->success($res);
    }

    public function cartRecommend()
    {
        [$page, $limit] = $this->getPage();
        $data = systemGroupData('pc_home_rec', 1, 20);
        $storeSpu = app()->make(SpuRepository::class);
        $uid = $this->request->uid();
        $visit = app()->make(UserVisitRepository::class);
        $param = $this->request->params(['cate_ids','product_ids']);
        $userVisit = $visit->getLastProduct($uid);
        $where = ['is_gift_bag' => 0];
        $cate_id = explode(',',$param['cate_ids']);
        $where['product_ids'] = explode(',',$param['product_ids']);

        if($userVisit){
            $product_id = $userVisit['type_id'];
            $cate_pid = app()->make(ProductRepository::class)->getCatePid($product_id);
            $storeCategoryRepository = app()->make(StoreCategoryRepository::class);
            $cate = array_merge($storeCategoryRepository->findChildrenId((int)$cate_pid), [(int)$cate_pid]);
            //$where['cate_pid'] = $cate_pid;
            $cate_ids = array_merge($cate,$cate_id);
            $where['cate_id'] = $cate_ids;
            $info = $storeSpu->getApiSearch($where, $page, $limit, null);
            $count = (int)$info['count'];
            $list = $info['list'];
        }else{
            $list = [];
            $count = 0;
            foreach ($data as $k => $item) {
                $where['cate_pid'] = $item['cid'];
                $where['order'] = 'rank';
                $info = $storeSpu->getApiSearch($where, 0, 5, null);
                $count += (int)$info['count'];
                $newlist = $info['list']->toArray();
                $list = array_merge($list,$newlist);
            }
        }
        $res = compact('count','list');
        return app('json')->success($res);
    }

    /**
     * TODO 热门列表
     * @return mixed
     * @author Qinii
     * @day 12/24/20
     */
    public function hot($type)
    {
        [$page, $limit] = $this->getPage();
        $where = $this->request->params(['common','keyword']);
        $where['hot_type'] = $type;
        $where['is_gift_bag'] = 0;
//        $where['order'] = 'star';
        $where['order'] = 'rank';
        $where['product_type'] = 0;
        $data = $this->repository->getApiSearch($where, $page, $limit, null);
        return app('json')->success($data);
    }

    /**
     * TODO 礼包列表
     * @return mixed
     * @author Qinii
     * @day 12/24/20
     */
    public function bag()
    {
        [$page, $limit] = $this->getPage();
        $where['is_gift_bag'] = 1;
        $where['order'] = 'rank';
        $where['product_type'] = 0;
        $data = $this->repository->getApiSearch($where, $page, $limit,null);
        return app('json')->success($data);
    }

    /**
     * TODO 礼包推荐列表
     * @return mixed
     * @author Qinii
     * @day 12/24/20
     */
    public function bagRecommend()
    {
        [$page, $limit] = $this->getPage();
        $where['is_gift_bag'] = 1;
        $where['hot_type'] = 'best';
        $where['product_type'] = 0;
        $data = $this->repository->getApiSearch($where, $page, $limit,null);
        return app('json')->success($data);
    }

    /**
     * TODO 活动分类
     * @param $type
     * @return \think\response\Json
     * @author Qinii
     * @day 1/12/21
     */
    public function activeCategory($type)
    {
        $data = $this->repository->getActiveCaategory($type);
        return app('json')->success($data);
    }

    /**
     * TODO 根据标签获取数据
     * @return \think\response\Json
     * @author Qinii
     * @day 8/25/21
     */
    public function labelsLst()
    {
        [$page, $limit] = $this->getPage();
        $where['is_gift_bag'] = 0;
        $merId = $this->request->param('mer_id',0);
        if ($merId) {
            $where = ['mer_id' => $merId, 'mer_labels' => $this->request->param('labels')];
        } else {
            $where = ['sys_labels' => $this->request->param('labels')];
        }
        $data = $this->repository->getApiSearch($where, $page, $limit, null);

        return app('json')->success($data);
    }

    public function local($id)
    {
        [$page, $limit] = $this->getPage();
        $merchant = app()->make(MerchantRepository::class)->get($id);
        if (!in_array(1,$merchant['delivery_way'])) return app('json')->success(['count'  => 0, 'list' => []]);
        $where = [
            'mer_id' => $id,
            'delivery_way' => 1,
            'is_gift_bag' => 0,
        ];
        $data = $this->repository->getApiSearch($where, $page, $limit,  $this->userInfo);

        return app('json')->success($data);
    }

    /**
     * TODO 获取复制口令
     * @return \think\response\Json
     * @author Qinii
     * @day 9/2/21
     */
    public function copy()
    {
        $id = $this->request->param('id');
        $type = $this->request->param('product_type');
        $str = app()->make(CopyCommand::class)->create($id, $type, $this->userInfo);
        return app('json')->success(['str' => $str]);
    }

}
