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

namespace app\common\dao\user;

use app\common\dao\BaseDao;
use app\common\model\user\FeedBackCategory as model;
use crmeb\traits\CategoresDao;

class FeedbackCateoryDao extends BaseDao
{

    use CategoresDao;

    /**
     * @return string
     * @author Qinii
     */
    protected function getModel(): string
    {
        return model::class;
    }

    /**
     * @return int
     * @author Qinii
     */
    public function getMaxLevel()
    {
        return 2;
    }

    /**
     * 获取所有分类
     * @param int $mer_id
     * @return mixed
     * @author Qinii
     */
    public function getAll($mer_id = 0,$status = null, $lang='chinese')
    {
        return  $this->getModel()::getDB()->where('mer_id', $mer_id)->field("feedback_category_id, pid, cate_name, path, pic, sort, is_show, level, mer_id, create_time")
            ->when(($status !== null),function($query)use($status, $lang){
                $query->where($this->getStatus(), $status);
            })->when(($lang != 'chinese'), function ($query) use ($lang){ // 兼容多语言
                $query->field("feedback_category_id, pid, cate_name_$lang as cate_name, path, pic, sort, is_show, level, mer_id,create_time");
            })->order('sort DESC, '.$this->getPk().' DESC')->select();
    }


}
