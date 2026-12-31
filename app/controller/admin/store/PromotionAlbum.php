<?php

namespace app\controller\admin\store;

use app\common\repositories\store\PromotionAlbumRepository;
use crmeb\basic\BaseController;
use think\App;

class PromotionAlbum extends BaseController
{
    private $repository;

    public function __construct(App $app, PromotionAlbumRepository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    public function lst()
    {
        [$page, $limit] = $this->getPage();
        return app('json')->success($this->repository->getList($page, $limit));
    }

    public function create()
    {
        $data = $this->request->params(['title', 'title_english', 'title_spanish', ['sort', 0], ['status', 1]]);
        $this->repository->create($data);
        return app('json')->success('添加成功');
    }

    public function update($id)
    {
        $data = $this->request->params(['title', 'title_english', 'title_spanish', ['sort', 0], ['status', 1]]);
        $this->repository->update((int)$id, $data);
        return app('json')->success('修改成功');
    }

    public function delete($id)
    {
        $this->repository->delete((int)$id);
        return app('json')->success('删除成功');
    }

    public function products($id)
    {
        return app('json')->success($this->repository->getProducts((int)$id));
    }

    public function saveProducts($id)
    {
        $products = (array)$this->request->param('products', []);
        $this->repository->saveProducts((int)$id, $products);
        return app('json')->success('商品排序已保存');
    }

    public function searchProducts()
    {
        [$page, $limit] = $this->getPage();
        $keyword = trim((string)$this->request->param('keyword', ''));
        return app('json')->success($this->repository->searchProducts($keyword, $page, $limit));
    }
}
