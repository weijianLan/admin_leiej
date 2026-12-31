<?php

namespace app\controller\api;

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
        $lang = (string)get_multi_lang();
        return app('json')->success([
            'list' => $this->repository->getVisibleAlbums($lang),
        ]);
    }
}
