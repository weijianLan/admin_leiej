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

namespace app\common\repositories\store\shipping;

use app\common\repositories\BaseRepository;
use app\common\dao\store\shipping\ExpressMoneyDao as dao;
use app\common\repositories\store\MexicoAreaRepository;
use crmeb\services\CrmebServeServices;
use FormBuilder\Factory\Elm;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Route;

/**
 * Class ExpressRepository
 * @package app\common\repositories\store\shipping
 * @day 2020/6/13
 * @mixin dao
 */
class ExpressMoneyRepository extends BaseRepository
{

    /**
     * ExpressRepository constructor.
     * @param dao $dao
     */
    public function __construct(dao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param string $value
     * @param int|null $id
     * @return bool
     * @author Blue
     * @day  2023/8/10
     */
    public function expressIdExists(string $value,?int $id)
    {
        return $this->dao->merFieldExists('express_id',$value,null,$id);
    }

    /**
     * @param string $value
     * @param int|null $id
     * @return bool
     * @author Blue
     * @day  2023/8/10
     */
    public function mexicoIdExists(string $value,?int $id)
    {
        return $this->dao->merFieldExists('mexico_id',$value,null,$id);
    }

    /**
     * @param int $value
     * @return bool
     * @author Blue
     * @day  2023/8/10
     */
    public function fieldExists(int $value)
    {
        return $this->dao->merFieldExists($this->dao->getPk(),$value);
    }

    /**
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Blue
     * @day  2023/8/10
     */
    public function search(array $where,int $page, int $limit)
    {
        $query = $this->dao->search($where);
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->with([
                'express',
                'mexicoArea'
            ])
            ->field('*')->select();
        return compact('count', 'list');
    }

    /**
     * @param int $merId
     * @param int|null $id
     * @param array $formData
     * @return \FormBuilder\Form
     * @throws \FormBuilder\Exception\FormBuilderException
     * @author Blue
     * @day  2023/8/10
     */
    public function form(int $merId, ?int $id = null, array $formData = [])
    {
        $express = app()->make(ExpressRepository::class);
        $mexico = app()->make(MexicoAreaRepository::class);
        $form = Elm::createForm(is_null($id) ? Route::buildUrl('systemExpressMoneyCreate')->build() : Route::buildUrl('systemExpressMoneyUpdate', ['id' => $id])->build());
        $form->setRule([
            Elm::select('express_id', '快递公司')->options(function () use ($express) {
                return $express->allOptions();
            })->requiredNum()->col(12),
            Elm::select('mexico_id', '地区')->options(function () use ($mexico) {
                return $mexico->allOptions();
            })->requiredNum()->col(12),
            Elm::number('weight', '重量（kg）', 0),
            Elm::number('money', '价格', 0),
        ]);

        return $form->setTitle(is_null($id) ? '添加物流价格' : '编辑物流价格')->formData($formData);
    }

    /**
     * @param int|null $merId
     * @param $id
     * @return \FormBuilder\Form
     * @throws \FormBuilder\Exception\FormBuilderException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author Blue
     * @day  2023/8/10
     */
    public function updateForm(?int$merId,$id)
    {
        return $this->form($merId, $id, $this->dao->get($id, $merId)->toArray());
    }

    /**
     * @param $id
     * @param $data
     * @return int
     * @throws \think\db\exception\DbException
     * @author Blue
     * @day  2023/8/10
     */
    public function switchStatus($id,$data)
    {
        return $this->dao->update($id,$data);
    }

    public function options()
    {
        return $this->dao->selectWhere([], 'id,express_id,mexico_id,weight,money')->toArray();
    }


    /**
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author Blue
     * @day  2023/8/102
     *
     */
    public function syncExportAll()
    {
        $services = app()->make(CrmebServeServices::class);
        $result = $services->express()->express(1);
        $has = $this->dao->search([])->find();
        if (!is_null($has)) {
            $arr = [];
            foreach ($result['data'] as $datum) {
                $res = $this->dao->getWhere(['id' => $datum['id']]);
                if ($res) {
                    $res->express_id = $datum['express_id'];
                    $res->mexico_id = $datum['mexico_id'];
                    $res->weight = $datum['weight'];
                    $res->money = $datum['money'];
                    $res->save();
                } else {
                    $arr[] = [
                        'express_id' => $datum['express_id'],
                        'mexico_id' => $datum['mexico_id'],
                        'weight' => $datum['weight'],
                        'money' => $datum['money']
                    ];
                }
            }
        } else {
            $arr = $result['data'];
        }
        $this->dao->insertAll($arr);
    }
}
