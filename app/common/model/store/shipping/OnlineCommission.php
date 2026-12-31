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
use app\common\model\store\product\Product;

class OnlineCommission extends BaseModel
{
    /**
     * @return string
     * @author Blue
     * @day  2023/8/10
     */
    public  static function tablePk():string
    {
        return 'commission_id';
    }

    /**
     * @return string
     * @author Blue
     * @day  2023/8/10
     */
    public static function tableName():string
    {
        return 'online_commission';
    }

    public function link()
    {
        return $this->hasOne(OnlineLink::class, 'link_id', 'link_id');
    }

    public function product()
    {
        return $this->hasOne(Product::class, 'product_id', 'product_id');
    }
}
