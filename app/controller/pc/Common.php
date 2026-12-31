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


namespace app\controller\pc;


use app\common\dao\system\SystemVisitorLogDao;
use app\common\repositories\store\product\SpuRepository;
use app\common\repositories\store\StoreCategoryRepository;
use app\common\repositories\system\groupData\GroupDataRepository;
use app\controller\admin\store\StoreProductReply;
use crmeb\basic\BaseController;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

class Common extends BaseController
{
    public function home()
    {
        $config = [];
        foreach (['pc_home_tab', 'pc_home_banner'] as $key) {
            $config[$key] = systemGroupData($key);
        }
        $level = app()->make(StoreCategoryRepository::class)->getLevel2(0, get_multi_lang());
        $config['level'] = $level;
        return app('json')->success($config);
    }

    //
    public function homeRecommend()
    {
        [$page, $limit] = $this->getPage();
        $data = systemGroupData('pc_home_rec', $page, $limit);
        $count = app()->make(GroupDataRepository::class)->getGroupDataCount('pc_home_rec', 0);
        $storeSpu = app()->make(SpuRepository::class);
        $where = ['is_gift_bag' => 0, 'product_type' => 0, 'common' => 1];
        foreach ($data as $k => $item) {
            $where['cate_pid'] = $item['cid'];
            $storeCategoryRepository = app()->make(StoreCategoryRepository::class);
            $pathName = $storeCategoryRepository->getIdPathName((int)$where['cate_pid']);
            //$where['order'] = 'star';
            $where['order'] = 'rank';
            $data[$k]['path_name'] = $pathName;
            $data[$k]['list'] = $storeSpu->getApiSearch($where, 0, 5, null)['list'];
        }
        $reply = app()->make(StoreProductReply::class)->getRecommend();
        return app('json')->success(['count' => $count, 'list' => $data, 'reply'=>$reply]);
    }

    public function hotBanner($type)
    {
        if (!in_array($type, ['new', 'hot', 'best', 'good']))
            $data = [];
        else
            $data = systemGroupData('pc_' . $type . '_banner');
        return app('json')->success($data);
    }

    public function config()
    {
        $config = systemConfig(['site_logo', 'wechat_qrcode', 'site_name', 'site_url', 'wx_scan_login', 'sys_phone']);
        $config['copyright'] = systemGroupData('pc_copyright');
        $ip = $this->visitorLog();
        $config['ip'] = $ip;
        return app('json')->success($config);
    }

    //访客登记
    public function visitorLog(){
        $server = $this->request->server();
        $ip = $server['HTTP_X_FORWARDED_FOR'];
        $sys = $server['HTTP_USER_AGENT'];
        $visitor = app()->make(SystemVisitorLogDao::class);
        $in = $visitor->toDayIn($ip);
        if($in){
            return $ip;
        }
        $data = [
            'ip' => $ip,
            'browser' => $sys,
            'create_time' => date('Y-m-d H:i:s',time()-50400)
        ];
        return $visitor->add($data);
    }

    public function mer_config($merId)
    {
        $merId = (int)$merId;
        if (!$merId) return app('json')->fail('商户不存在');
        $config = [
            'top_banner' => merchantConfig($merId, 'mer_pc_top'),
            'banner' => merchantGroupData($merId, 'mer_pc_banner')
        ];
        return app('json')->success($config);
    }
}
