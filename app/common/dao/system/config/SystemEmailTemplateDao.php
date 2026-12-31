<?php


namespace app\common\dao\system\config;
use app\common\dao\BaseDao;
use app\common\model\BaseModel;
use app\common\model\system\config\SystemEmailTemplate;

class SystemEmailTemplateDao extends BaseDao
{
    /**
     * @return BaseModel
     * @author blue
     * @day 2022-06-16
     */
    protected function getModel(): string
    {
        return SystemEmailTemplate::class;
    }

    public function search($where)
    {
        $query = SystemEmailTemplate::getDB()
            ->when(isset($where['status']) && $where['status'] != '',function ($query) use($where){
                $query->where('status',$where['status']);
            })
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
        return $query->count() > 0;
    }
}
