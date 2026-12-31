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

namespace app\common\repositories\community;

use app\common\dao\community\CommunityCategoryDao;
use app\common\repositories\BaseRepository;
use app\controller\api\community\CommunityTopic;
use FormBuilder\Factory\Elm;
use think\exception\ValidateException;
use think\facade\Route;

class CommunityCategoryRepository extends BaseRepository
{
    /**
     * @var CommunityCategoryDao
     */
    protected $dao;

    /**
     * CommunityCategoryRepository constructor.
     * @param CommunityCategoryDao $dao
     */
    public function __construct(CommunityCategoryDao $dao)
    {
        $this->dao = $dao;
    }

    public function form(?int $id)
    {
        $formData = [];
        if (!$id) {
            $form = Elm::createForm(Route::buildUrl('systemCommunityCategoryCreate')->build());
        } else {
            $formData = $this->dao->get($id)->toArray();
            $form = Elm::createForm(Route::buildUrl('systemCommunityCategoryUpdate', ['id' => $id])->build());
        }

        $form->setRule([
            Elm::input('cate_name', '分类名称')->required(),
            Elm::input('cate_name_english', '分类名_英文')->required(),
            Elm::input('cate_name_spanish', '分类名_西班牙语')->required(),
            Elm::switches('is_show', '是否显示', 1)->activeValue(1)->inactiveValue(0)->inactiveText('关闭')->activeText('开启'),
            Elm::number('sort', '排序'),
        ]);
        return $form->setTitle(is_null($id) ? '添加分类' : '编辑分类')->formData($formData);
    }

    public function delete(int $id)
    {
        $make = app()->make(CommunityTopicRepository::class);
        if ( $make->getWhereCount(['category_id' => $id]) ) throw new ValidateException('该分类下存在数据');
        $this->dao->delete($id);
    }

    public function getList(array $where, int $page, int $limit)
    {
        $query = $this->dao->getSearch($where)->order('sort DESC,category_id DESC');
        $count = $query->count();
        $list = $query->page($page, $limit)->select();

        return compact('count','list');
    }

    public function options()
    {
        $data =  $this->dao->getSearch(['is_show' => 1])->order('sort DESC,category_id DESC')
            ->field('category_id as value,cate_name as label')->select();
        if ($data) $res = $data->toArray();
        return $res;
    }


    public function getApiList()
    {
        $lang = in_array(input('lang'), ['english', 'spanish']) ? input('lang') : 'chinese';
        if($lang != 'chinese'){
            $field = "category_id,cate_name_$lang as cate_name";
        }else{
            $field = 'category_id,cate_name';
        }
        $res = $this->dao->getSearch(['is_show' => 1])->order('sort DESC')
            ->setOption('filed',[])->field($field)->with(['children'])->order('sort DESC,category_id DESC')->select();
        $list = [];
        if ($res) $list = $res->toArray();
        $hot = app()->make(CommunityTopicRepository::class)->getHotList();
        switch ($lang){
            case "english":
                $recom = "recommend";
                break;
            case "spanish":
                $recom = "recomiendas";
                break;
            default:
                $recom = "推荐";
                break;
        }
        $data[] = [
            'category_id' => 0,
            "cate_name" => $recom,
            "children"  => $hot['list']
        ];
        return array_merge($data,$list);
    }

    public function checkName($name, $id)
    {
        $this->dao->fieldExists();
        $this->dao->getSearch(['cate_name' => $name]);
        if ($id) {
            $this->dao->getSearch(['cate_name' => $name])->where('categ');
        }
    }
}

