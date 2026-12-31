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

namespace app\controller\admin\store;

use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\store\shipping\OnlineRepository;
use catcher\CatchResponse;
use think\App;
use crmeb\basic\BaseController;
use app\common\repositories\store\shipping\OnlineLinkRepository as repository;

class OnlineLink extends BaseController
{
    /**
     * @var repository
     */
    protected $repository;

    /**
     * ExpressMoney constructor.
     * @param App $app
     * @param repository $repository
     */
    public function __construct(App $app, repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    /**
     * @return mixed
     * @author Blue
     * @day  2023/8/11
     */
    public function lst()
    {
        [$page , $limit] = $this->getPage();
        $where = $this->request->params(['online_id','product_id']);
        return app('json')->success($this->repository->search($where, $page, $limit));
    }

    public function detail($id)
    {
        return app('json')->success($this->repository->get($id));
    }

    /**
     * @return mixed
     * @author Blue
     * @day  2023/8/11
     */
    public function create()
    {
        $data = $this->request->params(['online_id','product_id','commission_rate','resource_platform','link_type']);
        if(empty($data['online_id']))
            return app('json')->fail('网红不可为空');
        if(empty($data['commission_rate']))
            return app('json')->fail('请输入佣金比例');

        $data['url'] = '';
        $info = $this->repository->create($data);
        $id = $info->link_id;
        $platform = [
            1 => 'TikTok',
            2 => 'Facebook',
            3 => 'Twitter',
            4 => 'Pinterest',
            5 => 'Youtube',
            6 => 'Instagram',
        ];
        if($data['link_type'] == 1){
            $data['url'] = "https://www.leiej.com?influencer=".$id .'&'.$platform[$data['resource_platform']];
        }elseif ($data['link_type'] == 2){
            $data['url'] = "https://www.leiej.com/goods_cate?sid={$data['product_id']}&influencer=".$id .'&'.$platform[$data['resource_platform']];
        }else{
            $data['url'] = "https://www.leiej.com/goods_detail/{$data['product_id']}/".$id .'/'.$platform[$data['resource_platform']];
        }
        $this->repository->update($id,$data);
        return app('json')->success('添加成功');
    }


    public function update($id)
    {
        $data = $this->request->params(['online_id','product_id','commission_rate','resource_platform','link_type']);
        if(!$this->repository->fieldExists($id))
            return app('json')->fail('数据不存在');
        if(empty($data['online_id']))
            return app('json')->fail('网红不可为空');
        if(empty($data['commission_rate']))
            return app('json')->fail('请输入佣金比例');

        $platform = [
            1 => 'TikTok',
            2 => 'Facebook',
            3 => 'Twitter',
            4 => 'Pinterest',
            5 => 'Youtube',
            6 => 'Instagram',
        ];
        if($data['link_type'] == 1){
            $data['url'] = "https://www.leiej.com?influencer=".$id.'&'.$platform[$data['resource_platform']];
        }elseif ($data['link_type'] == 2){
            $data['url'] = "https://www.leiej.com/goods_cate?sid={$data['product_id']}&influencer=".$id.'&'.$platform[$data['resource_platform']];
        }else{
            $data['url'] = "https://www.leiej.com/goods_detail/{$data['product_id']}/".$id.'/'.$platform[$data['resource_platform']];
        }
        $this->repository->update($id,$data);
        return app('json')->success('编辑成功');
    }

    /**
     * @param $id
     * @return mixed
     * @throws \think\db\exception\DbException
     * @author Blue
     * @day  2023/8/11
     */
    public function delete($id)
    {
        if(!$this->repository->fieldExists($id))
            return app('json')->fail('数据不存在');

        $this->repository->delete($id);
        return app('json')->success('删除成功');

    }

    /**
     * @return mixed
     * @throws \FormBuilder\Exception\FormBuilderException
     * @author Blue
     * @day  2023/8/11
     */
    public function createForm()
    {
        return app('json')->success(formToData($this->repository->form($this->request->merId())));
    }

    /**
     * @param $id
     * @return mixed
     * @throws \FormBuilder\Exception\FormBuilderException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author Blue
     * @day  2023/8/11
     */
    public function updateForm($id)
    {
        if(!$this->repository->fieldExists($id))
            return app('json')->fail('数据不存在');
        return app('json')->success(formToData($this->repository->updateForm($this->request->merId(),$id)));
    }


    public function commission(){
        [$page , $limit] = $this->getPage();
        $where = $this->request->params(['online_id','keyword','date']);
        return app('json')->success($this->repository->commissionSearch($where, $page, $limit));
    }
}
