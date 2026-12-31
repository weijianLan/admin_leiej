<?php


namespace app\common\dao\user;


use app\common\dao\BaseDao;
use app\common\model\user\UserInquiry;
use app\common\model\user\UserInquiryLog;

class UserInquiryLogDao  extends BaseDao
{
    protected function getModel(): string
    {
        return UserInquiryLog::class;
    }

    public function search(array $where = [])
    {
        return UserInquiryLog::getDB()
            ->where('is_del',0)
            ->when(isset($where['mer_id']) && $where['mer_id'] !== '',function ($query) use ($where) {
                $query->where('mer_id', $where['mer_id']);
            })
            ->when(isset($where['inquiry_id']) && $where['inquiry_id'] !== '',function ($query) use ($where) {
                $query->where('inquiry_id', $where['inquiry_id']);
            });
    }

    public function exit($where)
    {
        return $this->search($where)->findOrEmpty();
    }

    public function del($id)
    {
        return UserInquiryLog::getDB()
            ->where('id',$id)
            ->update(['is_del'=>1]);
    }

}