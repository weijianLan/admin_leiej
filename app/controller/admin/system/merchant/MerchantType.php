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


namespace app\controller\admin\system\merchant;


use app\common\repositories\system\merchant\MerchantTypeRepository;
use app\validate\admin\MerchantTypeValidate;
use crmeb\basic\BaseController;
use think\App;

class MerchantType extends BaseController
{
    protected $repository;

    public function __construct(App $app, MerchantTypeRepository $repository)
    {
        parent::__construct($app);

        $this->repository = $repository;
    }

    public function lst()
    {
        [$page, $limit] = $this->getPage();

        return app('json')->success($this->repository->getList($page, $limit));
    }

    public function options()
    {
        return app('json')->success($this->repository->getOptions());
    }

    public function create()
    {
        $this->repository->create($this->getValidParams());
        return app('json')->success('添加成功');
    }

    public function update($id)
    {
        if (!$this->repository->exists($id)) {
            return app('json')->fail('数据不存在');
        }
        $this->repository->update($id, $this->getValidParams());
        return app('json')->success('修改成功');
    }

    public function delete($id)
    {
        if (!$this->repository->exists($id)) {
            return app('json')->fail('数据不存在');
        }
        $this->repository->delete($id);
        return app('json')->success('删除成功');
    }

    protected function getValidParams()
    {
        $data = $this->request->params(['type_name', 'type_info']);
        $validate = app()->make(MerchantTypeValidate::class);
        $validate->check($data);
        return $data;
    }
}
