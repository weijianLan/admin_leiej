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

namespace app\controller\admin\store;

use app\common\model\store\MexicoArea;
use catcher\CatchResponse;
use crmeb\jobs\ExpressSyncJob;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use think\App;
use crmeb\basic\BaseController;
use app\common\repositories\store\shipping\WarehouseRepository as repository;
use think\facade\Queue;

class Warehouse extends BaseController
{
    /**
     * @var repository
     */
    protected $repository;

    /**
     * ExpressMoney constructor.
     * @param App $app
     * @param repository $repository
     */
    public function __construct(App $app, repository $repository)
    {
        parent::__construct($app);
        $this->repository = $repository;
    }

    /**
     * @return mixed
     * @author Blue
     * @day  2023/8/11
     */
    public function lst()
    {
        [$page , $limit] = $this->getPage();
        $where = $this->request->params(['name']);
        return app('json')->success($this->repository->search($where, $page, $limit));
    }

    public function detail($id)
    {
        return app('json')->success($this->repository->get($id));
    }

    /**
     * @return mixed
     * @author Blue
     * @day  2023/8/11
     */
    public function create()
    {
        $data = $this->request->params(['name','post_code','mobile','phone','country_code','prov','city','area','address','sort']);
        if(empty($data['name']))
            return app('json')->fail('仓库名称不可为空');
        if(empty($data['post_code']))
            return app('json')->fail('邮编不能为空');
        if(empty($data['mobile']))
            return app('json')->fail('手机不能为空');
        if(empty($data['country_code']))
            $data['country_code'] = 'MEX';
        if(empty($data['prov']))
            return app('json')->fail('洲不能为空');
        if(empty($data['city']))
            return app('json')->fail('市不能为空');
        if(empty($data['area']))
            return app('json')->fail('区不能为空');
        if(empty($data['address']))
            return app('json')->fail('详细地址不能为空');
        if(empty($data['sort']))
            $data['sort'] = 0;
        if($data['sort'] == 1){
            $this->repository->sortUpd();
        }
        $this->repository->create($data);
        return app('json')->success('添加成功');
    }


    public function update($id)
    {
        $data = $this->request->params(['name','post_code','mobile','phone','country_code','prov','city','area','address','sort']);
        if(empty($data['name']))
            return app('json')->fail('仓库名称不可为空');
        if(empty($data['post_code']))
            return app('json')->fail('邮编不能为空');
        if(empty($data['mobile']))
            return app('json')->fail('手机不能为空');
        if(empty($data['country_code']))
            $data['country_code'] = 'MEX';
        if(empty($data['prov']))
            return app('json')->fail('洲不能为空');
        if(empty($data['city']))
            return app('json')->fail('市不能为空');
        if(empty($data['area']))
            return app('json')->fail('区不能为空');
        if(empty($data['address']))
            return app('json')->fail('详细地址不能为空');
        if(empty($data['sort']))
            $data['sort'] = 0;
        if($data['sort'] == 1){
            $this->repository->sortUpd();
        }
        $this->repository->update($id,$data);
        return app('json')->success('编辑成功');
    }

    /**
     * @param $id
     * @return mixed
     * @throws \think\db\exception\DbException
     * @author Blue
     * @day  2023/8/11
     */
    public function delete($id)
    {
        if(!$this->repository->fieldExists($id))
            return app('json')->fail('数据不存在');

        $this->repository->delete($id);
        return app('json')->success('删除成功');

    }

    /**
     * @return mixed
     * @throws \FormBuilder\Exception\FormBuilderException
     * @author Blue
     * @day  2023/8/11
     */
    public function createForm()
    {
        return app('json')->success(formToData($this->repository->form($this->request->merId())));
    }

    /**
     * @param $id
     * @return mixed
     * @throws \FormBuilder\Exception\FormBuilderException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @author Blue
     * @day  2023/8/11
     */
    public function updateForm($id)
    {
        if(!$this->repository->fieldExists($id))
            return app('json')->fail('数据不存在');
        return app('json')->success(formToData($this->repository->updateForm($this->request->merId(),$id)));
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/22
     * @param int $id
     * @return mixed
     */
    public function switchStatus($id)
    {
        $status = $this->request->param('is_show', 0) == 1 ? 1 : 0;
        if(!$this->repository->fieldExists($id))
            return app('json')->fail('数据不存在');

        $this->repository->switchStatus($id, ['is_show' =>$status]);
        return app('json')->success('修改成功');
    }


    public function partnerForm($id)
    {
        $merId = $this->request->merId();
        return app('json')->success(formToData($this->repository->partnerForm($id,$merId)));
    }

    public function importExpress(){
        $file = $this->request->file('file');

        if ($file->getSize() > 10 * 1024 * 1024) {
            return app('json')->fail('文件不能大于5M');
        }

        //限制上传表格类型
        //application/vnd.ms-excel  为xls文件类型
        if ($file->getOriginalExtension() != 'xlsx') {
            return app('json')->fail('文件必须为xslx');
        }
        $expressMoneyModel = app()->make(\app\common\model\store\shipping\ExpressMoney::class);
        $expressModel = app()->make(\app\common\model\store\shipping\Express::class);
        $AreaModel = app()->make(MexicoArea::class);
        if (is_uploaded_file($file->getPathname())) {
            // 有Xls和Xlsx格式两种
            $objReader = IOFactory::createReader('Xlsx');

            $filename = $file->getPathname();
            $objPHPExcel = $objReader->load($filename);  //$filename可以是上传的表格，或者是指定的表格
            $sheet = $objPHPExcel->getSheet(0);   //excel中的第一张sheet
            $highestRow = $sheet->getHighestRow();       // 取得总行数
            $upds = [];
            $insert = [];
            //循环读取excel表格，整合成数组。如果是不指定key的二维，就用$data[i][j]表示。
            for ($j = 4; $j <= $highestRow; $j++) {
                //物流
                $expressName = $objPHPExcel->getActiveSheet()->getCell("A" . $j)->getValue();
                $express = $expressModel->expressOne($expressName);
                //地区
                $cityName = $objPHPExcel->getActiveSheet()->getCell("B" . $j)->getValue();
                $city = $AreaModel->areaOne($cityName);
                $letters = range('A', 'Z');
                $time = 1;
                foreach ($letters as $letter) {
                    if($letter == 'A' || $letter == 'B') continue;
                    $money = $objPHPExcel->getActiveSheet()->getCell($letter . $j)->getValue();
                    $expressmoney = $expressMoneyModel->getExpressMoneyOne($express['id'],$city['id'],$time);
                    if($expressmoney){
                        $upds[] = [
                            'id' => $expressmoney['id'],
                            'money' => $money
                        ];
                    }else{
                        $insert[] = [
                            'express_id' => $express['id'],
                            'mexico_id' => $city['id'],
                            'weight' => $time,
                            'money' => $money,
                        ];
                    }
                    $time++;
                }

                foreach ($letters as $secondLetter) {
                    if($time > 30) break;
                    if('A' . $secondLetter =='AG') break;
                    $money = $objPHPExcel->getActiveSheet()->getCell('A' . $secondLetter . $j)->getValue();
                    $expressmoney = $expressMoneyModel->getExpressMoneyOne($express['id'],$city['id'],$time);
                    if($expressmoney){
                        $upds[] = [
                            'id' => $expressmoney['id'],
                            'money' => $money
                        ];
                    }else{
                        $insert[] = [
                            'express_id' => $express['id'],
                            'mexico_id' => $city['id'],
                            'weight' => $time,
                            'money' => $money,
                        ];
                    }
                    $time++;
                }
            }
            $upd = $expressMoneyModel->saveAll($upds);
            $ins = $expressMoneyModel->insertAll($insert);
            return app('json')->success('导入完成',['upd'=>$upd,'insert'=>$ins]);
        }
        return app('json')->fail('导入失败');
    }


    public function options()
    {
        return app('json')->success($this->repository->options());
    }
}
