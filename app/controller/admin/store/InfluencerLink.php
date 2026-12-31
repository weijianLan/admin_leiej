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

use app\common\repositories\store\shipping\InfluencerLinkRepository;
use app\common\repositories\store\shipping\InfluencerRepository;
use catcher\CatchResponse;
use FormBuilder\Exception\FormBuilderException;
use think\App;
use crmeb\basic\BaseController;
use app\common\repositories\store\shipping\InfluencerLinkRepository as repository;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

class InfluencerLink extends BaseController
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
     * @day  2026/7/23
     */
    public function lst()
    {
        [$page , $limit] = $this->getPage();
        $where = $this->request->params(['influencer_id','typet_id']);
        return app('json')->success($this->repository->search($where, $page, $limit));
    }

    public function detail($id)
    {
        return app('json')->success($this->repository->get($id));
    }

    /**
     * @return mixed
     * @author Blue
     * @day  2026/7/23
     */
    public function create()
    {
        $data = $this->request->params(['influencer_id','utm_source','link_type','type_id','commission_rate']);
        if(empty($data['influencer_id']))
            return app('json')->fail(lang('lack_influencer'));

        $influencer = app()->make(InfluencerRepository::class)->get($data['influencer_id']);
        $code = $this->createAffiliateCode();
        $data['link_code'] = $code;
        if(!$data['commission_rate']){
            $data['commission_rate'] = $influencer['commission_rate'];
            if(($influencer['promotion_amount2'] > 0) && ($influencer['promotion_amount2'] < $influencer['total_promotion_money']) && $influencer['commission_rate2']){
                $data['commission_rate'] = $influencer['commission_rate2'];
            }
            if(($influencer['promotion_amount3'] > 0) && ($influencer['promotion_amount3'] < $influencer['total_promotion_money']) && $influencer['commission_rate3']){
                $data['commission_rate'] = $influencer['commission_rate3'];
            }
        }
        if($data['link_type'] == 1){
            $data['ref_url'] = "https://www.leiej.com?influencer=".$code;
            $data['original_url'] = "https://www.leiej.com";
        }elseif ($data['link_type'] == 2){
            $data['ref_url'] = "https://www.leiej.com/goods_cate?sid={$data['type_id']}&influencer=".$code .'&'.'utm='.$data['utm_source'];
            $data['original_url'] = "https://www.leiej.com/goods_cate?sid={$data['type_id']}";
        }else{
            $data['ref_url'] = "https://www.leiej.com/goods_detail/{$data['type_id']}/".$code .'/' . $data['utm_source'];
            $data['original_url'] = "https://www.leiej.com/goods_detail/{$data['type_id']}";
        }
        $data['status'] = 1;
        $this->repository->create($data);
        return app('json')->success(lang('successfully_added'));
    }


    public function update($id)
    {
        $data = $this->request->params(['influencer_id','utm_source','link_type','type_id','commission_rate']);
        if(!$this->repository->fieldExists('influencer_link_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));
        if(empty($data['influencer_id']))
            return app('json')->fail(lang('lack_influencer'));
        $influencer = app()->make(InfluencerRepository::class)->get($data['influencer_id']);
        $link = $this->repository->get($id);
        $code = $link['link_code'];
        if(!$data['commission_rate']){
            $data['commission_rate'] = $influencer['commission_rate'];
            if(($influencer['promotion_amount2'] > 0) && ($influencer['promotion_amount2'] < $influencer['total_promotion_money']) && $influencer['commission_rate2']){
                $data['commission_rate'] = $influencer['commission_rate2'];
            }
            if(($influencer['promotion_amount3'] > 0) && ($influencer['promotion_amount3'] < $influencer['total_promotion_money']) && $influencer['commission_rate3']){
                $data['commission_rate'] = $influencer['commission_rate3'];
            }
        }
        if($data['link_type'] == 1){
            $data['ref_url'] = "https://www.leiej.com?influencer=".$code;
            $data['original_url'] = "https://www.leiej.com";
        }elseif ($data['link_type'] == 2){
            $data['ref_url'] = "https://www.leiej.com/goods_cate?sid={$data['type_id']}&influencer=".$code .'&'.'utm='.$data['utm_source'];
            $data['original_url'] = "https://www.leiej.com/goods_cate?sid={$data['type_id']}";
        }else{
            $data['ref_url'] = "https://www.leiej.com/goods_detail/{$data['type_id']}/".$code .'/' . $data['utm_source'];
            $data['original_url'] = "https://www.leiej.com/goods_detail/{$data['type_id']}";
        }
        $this->repository->update($id,$data);
        return app('json')->success(lang('Edit_success'));
    }

    /**
     * @return mixed
     * @throws FormBuilderException
     * @author Blue
     * @day  2026/7/29
     */
    public function createForm()
    {
        return app('json')->success(formToData($this->repository->form($this->request->merId())));
    }

    /**
     * @param $id
     * @return mixed
     * @throws FormBuilderException
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author Blue
     * @day  2026/7/29
     */
    public function updateForm($id)
    {
        if(!$this->repository->fieldExists('influencer_link_id',$id))
            return app('json')->fail('数据不存在');
        return app('json')->success(formToData($this->repository->updateForm($this->request->merId(),$id)));
    }

    /**
     * @param $id
     * @return mixed
     * @throws DbException
     * @author Blue
     * @day  2026/7/23
     */
    public function delete($id)
    {
        if(!$this->repository->fieldExists('influencer_link_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $this->repository->delete($id);
        return app('json')->success(lang('successfully_delete'));

    }


    /**
     * @Author:Blue
     * @Date: 2026/7/23
     * @param int $id
     * @return mixed
     * @throws DbException
     */
    public function switchStatus(int $id)
    {
        $status = $this->request->param('status', 1);
        if(!$this->repository->fieldExists('influencer_link_id',$id))
            return app('json')->fail(lang('Data_does_not_exist'));

        $this->repository->switchStatus($id, ['status' =>$status]);
        return app('json')->success(lang('modify_successfully'));
    }

    public function createAffiliateCode($length=6)
    {

        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $attempt = 0;
        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $attempt++;
            $exists = $this->repository->fieldExists('link_code',$code);
        } while ($exists && $attempt < 50);

        if ($exists) {
            throw new \Exception('生成推广码失败，请重试');
        }
        return $code;
    }

    public function codeGet($code)
    {
        return app('json')->success($this->repository->getWhere(['link_code'=>$code,['status'=>1]]));
    }

    public function linkKpi(){
        [$page , $limit] = $this->getPage();
        $where = $this->request->params(['influencer_id','data','keyword']);

        return app('json')->success($this->repository->v2Search($where, $page, $limit));
    }
}
