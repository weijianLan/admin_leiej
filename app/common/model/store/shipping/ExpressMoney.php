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
use app\common\model\store\MexicoArea;

class ExpressMoney extends BaseModel
{
    /**
     * @return string
     * @author Blue
     * @day  2023/8/10
     */
    public  static function tablePk():string
    {
        return 'id';
    }

    /**
     * @return string
     * @author Blue
     * @day  2023/8/10
     */
    public static function tableName():string
    {
        return 'express_money';
    }

    public function searchExpressIdAttr($query, $value)
    {
        $query->where('express_id',$value);
    }

    public function searchMexicoIdAttr($query, $value)
    {
        $query->where('mexico_id',$value);
    }

    public function searchWeightAttr($query, $value)
    {
        $query->where('weight',$value);
    }

    public function express()
    {
        return $this->hasOne(Express::class, 'id', 'express_id');
    }

    public function mexicoArea()
    {
        return $this->hasOne(MexicoArea::class, 'id', 'mexico_id');
    }

    public function getExpressMoney($expressId,$mexico_id,$weight){
        return ExpressMoney::where('express_id',$expressId)
            ->where('mexico_id',$mexico_id)
            ->where('weight',$weight)->value('money');
    }

    public function getExpressMoneyOne($expressId,$mexico_id,$weight){
        return ExpressMoney::where('express_id',$expressId)
            ->where('mexico_id',$mexico_id)
            ->where('weight',$weight)->find();
    }

    public function getExpressMoneyList($mexico_id,$weight){
        $list = ExpressMoney::where('mexico_id',$mexico_id)
            ->where('weight',$weight)->select()->toArray();
        $price = 99999;
        $cheap = [];
        foreach ($list as $k=>$v){
            if($k == 0 || $price > (float)$v['money']){
                $price = (float)$v['money'];
                $cheap = $v;
            }
        }
        return $cheap;
    }
}
