<?php


namespace app\controller\merchant\system\inquiry;

use crmeb\basic\BaseController;
use think\App;
use app\common\repositories\user\UserInquiryLogRepository;
class InquiryLog extends BaseController
{
    protected $repository;

    public function __construct(App $app,UserInquiryLogRepository $repository)
    {
        $this->repository = $repository;
        parent::__construct($app);
    }

    public function lst($id)
    {
        [$page,$limit] = $this->getPage();
        $where['mer_id'] = $this->request->merId();
        $where['inquire_id'] = $id;
        $res = $this->repository->lst($where,$page,$limit);
        return app('json')->success($res);
    }

    /**
     * 商户报价
     * @param $id
     * @return mixed
     */
    public function quotedPrice($id)
    {
        $data = $this->request->params(['mer_price','description']);
        if (empty($data['mer_price'])) return app('json')->fail('报价不能为空');
        //查询是否报价
        $data['inquiry_id'] = $id;
        $data['mer_id'] = $this->request->merId();
        $exit = $this->repository->exit($data);
        if (!$exit) return app('json')->fail('此单您已报价');

        $ret = $this->repository->merCreate($data);
        if ($ret)
            return app('json')->success('报价成功');
        else
            return app('json')->fail('报价失败');
    }

    /**
     * 报价删除
     * @param $id
     * @return mixed
     */
    public function del($id)
    {
        $res = $this->repository->del($id);
        if ($res)
            return app('json')->success('删除成功');
        else
            return app('json')->fail('删除失败');
    }
}