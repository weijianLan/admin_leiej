<?php


namespace app\common\repositories\user;


use app\common\dao\user\UserInquiryDao;
use app\common\model\user\UserInquiryImg;
use app\common\repositories\BaseRepository;
use FormBuilder\Factory\Elm;
use think\facade\Route;

class UserInquiryRepository extends BaseRepository
{
    protected $dao;

    public function __construct(UserInquiryDao $dao){
        $this->dao = $dao;
    }

    public function lst(array $where, $page, $limit,$type)
    {
        $query = $this->dao->search($where)->where('a.is_del',0);
        if ($type == 1){
            $query = $query->alias('a')
                ->field("a.*,c.category_name")
                ->leftJoin('user_inquiry_log b','a.id=b.inquiry_id')
                ->leftJoin('merchant_category c','a.c_id=c.merchant_category_id')
                ->where('b.id is null');
            $count = $query->count('a.id');

            $list = $query
                ->order('id','desc')
                ->page($page, $limit)
                ->select()
                ->each(function ($item){
                    $item->images = UserInquiryImg::where('inquiry_id',$item->id)->column('url');
                });
        }else{
            $query = $query->alias('a')
                ->when(isset($where['mer_id']) && $where['mer_id'] != '',function ($query) use ($where){
                    $query->where('b.mer_id',$where['mer_id'])->where('b.is_del',0);
                })
                ->field("a.*,b.mer_price,b.id as log_id,c.category_name")
                ->leftJoin('merchant_category c','a.c_id=c.merchant_category_id')
                ->rightJoin('user_inquiry_log b','a.id=b.inquiry_id');
            $count = $query->count('a.id');

            $list = $query
                ->order('id','desc')
                ->page($page, $limit)
                ->select()
                ->each(function ($item){
                    $item->images = UserInquiryImg::where('inquiry_id',$item->id)->column('url');
                });
        }
        return compact( 'count','list');
    }

    public function userLst($where,$page,$limit)
    {
        $query = $this->dao->search($where)->where('is_del',0);
        $count = $query->count('id');
        $list = $query->order('id','desc')
            ->page($page, $limit)
            ->select()
            ->each(function ($item){
                $item->images = UserInquiryImg::where('inquiry_id',$item->id)->column('url');
            });

        return compact( 'count','list');
    }

    public function exit($where)
    {
        $query = $this->dao->exit($where);
        return $query->isEmpty();
    }

    public function del($id)
    {
        return $this->dao->del($id);
    }
}
