<?php

namespace app\controller\merchant\store;

use app\common\repositories\store\StoreCustomSpecTemplateRepository;
use app\validate\merchant\StoreCustomSpecTemplateValidate;
use crmeb\basic\BaseController;
use think\App;

class StoreCustomSpecTemplate extends BaseController
{
    protected $repository;

    public function __construct(App $app, StoreCustomSpecTemplateRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    public function lst()
    {
        [$page, $limit] = $this->getPage();
        return app('json')->success(
            $this->repository->getList($this->request->merId(), $page, $limit)
        );
    }

    public function getlist()
    {
        return app('json')->success($this->repository->getAll($this->request->merId()));
    }

    public function create(StoreCustomSpecTemplateValidate $validate)
    {
        $data = $this->checkParams($validate);
        $data['mer_id'] = $this->request->merId();
        $this->repository->create($data);

        return app('json')->success(lang('successfully_added'));
    }

    public function update($id, StoreCustomSpecTemplateValidate $validate)
    {
        $merId = $this->request->merId();
        if (!$this->repository->getOwned($merId, (int)$id)) {
            return app('json')->fail(lang('Data_does_not_exist'));
        }

        $data = $this->checkParams($validate);
        $data['mer_id'] = $merId;
        $this->repository->updateOwned($merId, (int)$id, $data);

        return app('json')->success(lang('Edit_success'));
    }

    public function delete($id)
    {
        $deleted = $this->repository->deleteOwned($this->request->merId(), (int)$id);
        if (!$deleted) {
            return app('json')->fail(lang('Data_does_not_exist'));
        }

        return app('json')->success(lang('successfully_delete'));
    }

    protected function checkParams(StoreCustomSpecTemplateValidate $validate)
    {
        $fields = [
            'template_name',
            'other_param_value',
            'other_param',
            'other_param_english',
            'other_param_spanish',
            'other_param_or_value',
            'other_param_or',
            'other_param_or_english',
            'other_param_or_spanish',
        ];
        $data = $this->request->params($fields);
        foreach ($fields as $field) {
            $value = isset($data[$field]) ? (string)$data[$field] : '';
            $data[$field] = trim(str_replace(["\r\n", "\r"], "\n", $value));
        }
        $validate->check($data);

        return $data;
    }
}
