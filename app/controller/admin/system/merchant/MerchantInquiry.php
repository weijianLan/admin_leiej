<?php


namespace app\controller\admin\system\merchant;

use app\common\repositories\user\UserInquiryLogRepository;
use app\common\repositories\user\UserInquiryRepository;
use app\validate\admin\GuaranteeValidate;
use crmeb\basic\BaseController;
use think\App;
class MerchantInquiry extends BaseController
{
    protected $repository;

    public function __construct(App $app, UserInquiryRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }


    /**
     * 平台询盘列表
     * @return mixed
     */
    public function lst()
    {
        $where = $this->request->params(['keyword','type']);
        [$page,$limit] = $this->getPage();
        //type 1未报价 2已报价
        $lst = $this->repository->lst($where,$page,$limit,$where['type']);
        return app('json')->success($lst);
    }

    /**
     * 询盘回复
     * @param $id
     * @param UserInquiryLogRepository $inquiryLogRepository
     * @return mixed
     */
    public function reply($id,UserInquiryLogRepository $inquiryLogRepository)
    {
        [$page, $limit] = $this->getPage();
        $where['inquiry_id'] = $id;
        $res = $inquiryLogRepository->reply($where,$page, $limit);
        return app('json')->success($res);
    }

    /**
     * 询盘删除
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