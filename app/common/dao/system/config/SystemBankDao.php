<?php


namespace app\common\dao\system\config;


use app\common\dao\BaseDao;
use app\common\model\BaseModel;
use app\common\model\system\config\SystemBank;
use app\common\model\system\config\SystemUnits;

class SystemBankDao extends BaseDao
{
    /**
     * @return BaseModel
     * @author xaboy
     * @day 2020-03-30
     */
    protected function getModel(): string
    {
        return SystemBank::class;
    }


    public function search($where)
    {
        $query = SystemBank::getDB()
            ->when(isset($where['is_show']) && $where['is_show'] != '',function ($query) use($where){
                $query->where('is_show',$where['is_show']);
            })
            ->where('is_del',0)
        ;

        return $query;
    }

    /**
     * @param $field
     * @param $value
     * @param int|null $except
     * @return bool
     * @author xaboy
     * @day 2020-03-30
     */
    public function fieldExists($field, $value, ?int $except = null): bool
    {
        $query = ($this->getModel())::getDB()->where($field, $value);
        if (!is_null($except)) $query->where($this->getPk(), '<>', $except);
        return $query->where('is_del', 0)->count() > 0;
    }

}
