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

namespace app\common\model\store\shipping;

use app\common\model\BaseModel;

class Warehouse extends BaseModel
{
    /**
     * @return string
     * @author Blue
     * @day  2023/11/18
     */
    public  static function tablePk():string
    {
        return 'id';
    }

    /**
     * @return string
     * @author Blue
     * @day  2023/11/18
     */
    public static function tableName():string
    {
        return 'warehouse';
    }

    /**
     * @param $query
     * @param $value
     * @author Blue
     * @day  2023/11/18
     */
    public function searchWeightAttr($query, $value)
    {
        $query->whereLike('name',$value);
    }

}
