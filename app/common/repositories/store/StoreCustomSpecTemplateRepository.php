<?php

namespace app\common\repositories\store;

use app\common\dao\store\StoreCustomSpecTemplateDao;
use app\common\repositories\BaseRepository;

class StoreCustomSpecTemplateRepository extends BaseRepository
{
    protected $dao;

    public function __construct(StoreCustomSpecTemplateDao $dao)
    {
        $this->dao = $dao;
    }
}
