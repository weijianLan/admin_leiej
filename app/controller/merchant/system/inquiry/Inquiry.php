<?php


namespace app\controller\merchant\system\inquiry;

use crmeb\basic\BaseController;
use app\common\repositories\user\UserInquiryRepository;
use think\App;

class Inquiry extends BaseController
{
    /**
     * @var UserInquiryRepository
     */
    protected $repository;

    public function __construct(App $app,UserInquiryRepository $repository)
    {
        $this->repository = $repository;
        parent::__construct($app);
    }

    /**
     * 商户询盘列表
     * @return mixed
     */
    public function merLst()
    {
        $where = $this->request->params(['keyword','type']);
        [$page,$limit] = $this->getPage();
        $where['mer_id'] = $this->request->merId();
        $where['c_id'] = $this->request->merchant()->category_id;
        //type 1未报价 2已报价
        $lst = $this->repository->lst($where,$page,$limit,$where['type']);
        return app('json')->success($lst);
    }


}
