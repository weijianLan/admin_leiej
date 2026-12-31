<?php


namespace app\controller\api\user;

use app\common\model\user\UserInquiryImg;
use app\common\repositories\user\UserInquiryImgRepository;
use app\common\repositories\user\UserInquiryLogRepository;
use app\common\repositories\user\UserInquiryRepository as repository;
use crmeb\basic\BaseController;
use think\App;
use app\validate\api\InquiryValidate;

class UserInquiry extends BaseController
{
    /**
     * @var repository
     */
    protected $repository;

    public function __construct(App $app, repository $repository)
    {
        parent::__construct($app);

        $this->repository = $repository;
    }

    public function create(InquiryValidate $validate)
    {
        $data = $this->request->params(['name','c_id','number','price','description','link_name','email','deadline','images']);
        $uid = $this->request->uid();
        $validate->check($data);
//        $exit = $this->repository->exit($data['name'],$uid);
//        if (!$exit){
//            return app('json')->fail('Do not resubmit');
//        }
        $data['u_id'] = $uid;
        $inquiry = $this->repository->create($data);
        $images = [];
        foreach ($data['images'] as $k=>$v){
            $images[$k] = [
                'inquiry_id' => $inquiry->id,
                'url' => $v
            ];
        }
        $inquiry->images()->saveAll($images);
        return app('json')->success('Submitted successfully');
    }

    /**
     * 用户询盘列表
     * @return mixed
     */
    public function lst()
    {
        [$page, $limit] = $this->getPage();
        $uid = $this->request->uid();
        $where['uid'] = $uid;
        $data = $this->repository->userLst($where,$page,$limit);
        return app('json')->success($data);
    }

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
            return app('json')->success(lang('successfully_delete'));
        else
            return app('json')->fail(lang('fail_to_delete'));
    }
}
