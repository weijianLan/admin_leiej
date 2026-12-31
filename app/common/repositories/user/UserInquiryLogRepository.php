<?php


namespace app\common\repositories\user;


use app\common\dao\user\UserInquiryLogDao;
use app\common\model\system\merchant\Merchant;
use app\common\model\user\UserInquiryLog;
use app\common\repositories\BaseRepository;

class UserInquiryLogRepository extends BaseRepository
{
    protected $dao;

    public function __construct(UserInquiryLogDao $dao){
        $this->dao = $dao;
    }


    public function merCreate($data)
    {
        return $this->dao->create($data);
    }

    public function exit($where)
    {
        $query = $this->dao->exit($where);
        return $query->isEmpty();
    }

    public function reply(array $where,$page,$limit)
    {
        $query = $this->dao->search($where);
        $count = $query->count($this->dao->getPk());
        $list = $query->field('id,mer_id,mer_price,create_time')
            ->order('id','desc')
            ->page($page,$limit)
            ->select()
            ->each(function ($item){
                $item->mer_name = Merchant::where('mer_id',$item->mer_id)->value('mer_name');
            });

        return compact('count','list');
    }

    public function del($id)
    {
        return $this->dao->del($id);
    }
}