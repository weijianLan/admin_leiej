<?php


namespace app\common\dao\user;


use app\common\dao\BaseDao;
use app\common\model\user\UserInquiry;

class UserInquiryDao extends BaseDao
{
    protected function getModel(): string
    {
        return UserInquiry::class;
    }

    public function search(array $where = [])
    {
        return UserInquiry::getDB()
            ->when(isset($where['uid']) && $where['uid'] !== '',function ($query) use ($where) {
                $query->where('u_id', $where['uid']);
            })
            ->when(isset($where['date']) && $where['date'] !== '',function ($query) use ($where) {
                $query->where('create_time', $where['date']);
            })
            ->when(isset($where['keyword']) && $where['keyword'] !== '',function ($query) use ($where) {
                $query->whereLike('name', $where['keyword']);
            })
            ->when(isset($where['c_id']) && $where['c_id'] !== '',function ($query) use ($where) {
                $query->where('c_id', $where['c_id']);
            });
    }

    public function exit($where)
    {
        return $this->search($where)->findOrEmpty();
    }

    public function del($id)
    {
        return UserInquiry::getDB()
            ->where('id',$id)
            ->update(['is_del'=>1]);
    }
}
